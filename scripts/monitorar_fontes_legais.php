<?php
/**
 * Alerta de mudança nas normas que embasam um curso de concursos.
 *
 * Uso:
 *   php scripts/monitorar_fontes_legais.php --manifesto=resources/templates/concursos/lgpd/monitor.json
 *       [--email=endereco@dominio] [--aceitar] [--silencioso]
 *
 * O que faz, para cada fonte do manifesto:
 *  - "lei": baixa o texto compilado do Planalto, tira o texto revogado (<strike>), separa por artigo e compara,
 *    artigo a artigo, com o arquivo de fonte guardado (o mesmo que os agentes usaram para escrever o curso).
 *    Artigo novo, alterado ou removido entra no relatório, com as aulas do curso que citam aquele artigo.
 *  - "lista_anpd": lê a página de regulamentações da ANPD e compara com a última leitura guardada
 *    (resolução nova ou mudança de status, como "Vigente" → "Revogada").
 * Grava o relatório em storage/logs/monitor-fontes-<nome>-AAAA-MM-DD.md. Com --email, manda o relatório quando houver
 * mudança ou erro. --aceitar grava a leitura atual da lista da ANPD como nova base (as leis só "aceitam" quando o
 * arquivo de fonte é atualizado, porque é ele que o curso usa).
 *
 * Saída: 0 sem mudança, 2 com mudança, 1 com erro de download/leitura.
 */
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('PUBLIC_PATH', BASE_PATH);
require BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register(BASE_PATH);
\App\Core\Env::load(BASE_PATH . '/.env');

$opts = getopt('', ['manifesto:', 'email:', 'aceitar', 'silencioso']);
$manifestoArq = (string) ($opts['manifesto'] ?? '');
if ($manifestoArq === '') {
    fwrite(STDERR, "Informe --manifesto=caminho/monitor.json\n");
    exit(1);
}
if ($manifestoArq[0] !== '/') {
    $manifestoArq = BASE_PATH . '/' . $manifestoArq;
}
$manifesto = json_decode((string) @file_get_contents($manifestoArq), true);
if (!is_array($manifesto) || empty($manifesto['fontes'])) {
    fwrite(STDERR, "Manifesto inválido: $manifestoArq\n");
    exit(1);
}
$pastaFontes = dirname($manifestoArq) . '/' . ($manifesto['pasta_fontes'] ?? 'fontes');
$pastaEstado = BASE_PATH . '/storage/app/monitor-fontes/' . preg_replace('/[^a-z0-9_-]/i', '_', (string) ($manifesto['nome'] ?? 'curso'));
if (!is_dir($pastaEstado) && !mkdir($pastaEstado, 0775, true) && !is_dir($pastaEstado)) {
    fwrite(STDERR, "Não foi possível criar $pastaEstado\n");
    exit(1);
}

function baixar(string $url): string
{
    // O Planalto derruba conexões https/HTTP2 de clientes automáticos; http + HTTP/1.1 funciona.
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 90,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (X11; Linux x86_64) monitor-fontes-legais',
    ]);
    $corpo = curl_exec($ch);
    $codigo = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $erro = curl_error($ch);
    curl_close($ch);
    if ($corpo === false || $codigo !== 200 || strlen((string) $corpo) < 2000) {
        throw new RuntimeException("download falhou ($codigo $erro): $url");
    }
    $corpo = (string) $corpo;
    if (!mb_check_encoding($corpo, 'UTF-8')) {
        $corpo = mb_convert_encoding($corpo, 'UTF-8', 'Windows-1252');
    }
    return $corpo;
}

/** Tira elementos tachados que o Planalto não marca com <strike>: <s>, <del> e style="text-decoration: line-through". */
function removerTachado(string $html): string
{
    if (!preg_match('#<(s|del)\b|line-through#i', $html)) {
        return $html;
    }
    $dom = new DOMDocument();
    $prev = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_COMPACT);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    $xp = new DOMXPath($dom);
    $nos = $xp->query("//s | //del | //*[contains(translate(@style, 'LINETHROUGH ', 'linethrough'), 'line-through')]");
    foreach (iterator_to_array($nos) as $no) {
        if ($no->parentNode) {
            $no->parentNode->replaceChild($dom->createTextNode(' '), $no);
        }
    }
    return (string) $dom->saveHTML();
}

function htmlParaTexto(string $html): string
{
    $html = preg_replace('#<(script|style)\b.*?</\1>#is', ' ', $html);
    $html = preg_replace('#<strike\b.*?</strike>#is', ' ', $html); // texto revogado
    $html = removerTachado($html); // texto revogado marcado com <s>, <del> ou CSS line-through (ex.: LC 123)
    $html = preg_replace('#<(br|/p|/div|/h\d|/tr|/li)\b[^>]*>#i', "\n", $html);
    $txt = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $txt = str_replace("\u{00A0}", ' ', $txt);
    $txt = preg_replace('/[ \t]+/u', ' ', $txt);
    return trim(preg_replace('/\s*\n\s*/u', "\n", $txt));
}

/** Separa o texto em artigos: ['5' => '...', '55-A' => '...']. Repetição do mesmo número (vetos partidos) é anexada. */
function artigos(string $txt): array
{
    $txt = preg_replace('/\s+/u', ' ', $txt);
    $partes = preg_split('/(?=\bArt\. ?\d+(?:-[A-Z])?(?:º|°)?\.? )/u', $txt);
    $out = [];
    foreach ($partes as $p) {
        if (!preg_match('/^Art\. ?(\d+(?:-[A-Z])?)/u', $p, $m)) {
            continue;
        }
        $out[$m[1]] = isset($out[$m[1]]) ? $out[$m[1]] . ' ' . $p : $p;
    }
    return $out;
}

/** Chave de comparação: só letras e números, sem caixa, sem notas de link do Planalto. */
function chave(string $t): string
{
    $t = preg_replace('/\b(Vigência|Promulgação partes vetadas|Vide [^)]*)\b/u', ' ', $t);
    $t = mb_strtolower($t, 'UTF-8');
    return preg_replace('/[^\p{L}\p{N}]+/u', '', $t);
}

/** Itens do curso que citam "art. N" (aproximação por texto, para orientar a revisão). */
function aulasQueCitam(PDO $pdo, int $cursoId, string $artigo): array
{
    static $cache = [];
    if (!isset($cache[$cursoId])) {
        $st = $pdo->prepare("SELECT i.id, i.titulo, h.conteudo FROM conteudo_itens i JOIN conteudo_htmls h ON h.item_id = i.id
            WHERE i.curso_evento_id = ? AND i.deleted_at IS NULL");
        $st->execute([$cursoId]);
        $cache[$cursoId] = $st->fetchAll(PDO::FETCH_ASSOC);
    }
    $num = preg_quote($artigo, '/');
    $re = '/\barts?\.\s*(?:[\d\-A-Zº°]+(?:,|\s+e|\s+a)\s*)*' . $num . '(?:º|°)?(?![\d-])/iu';
    $achou = [];
    foreach ($cache[$cursoId] as $it) {
        $txt = html_entity_decode(strip_tags($it['conteudo']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match($re, $txt)) {
            $achou[] = $it['id'];
        }
    }
    return $achou;
}

$pdo = \App\Core\Database::connection();
$cursoId = (int) ($manifesto['curso_id'] ?? 0);
$data = date('Y-m-d');
$linhas = ['# Monitor de fontes legais — ' . ($manifesto['nome'] ?? '') . " — $data", ''];
$mudou = false;
$erros = 0;

foreach ($manifesto['fontes'] as $f) {
    $rotulo = (string) $f['rotulo'];
    try {
        if ($f['tipo'] === 'lei') {
            $guardado = (string) @file_get_contents($pastaFontes . '/' . $f['arquivo']);
            if ($guardado === '') {
                throw new RuntimeException('arquivo de fonte ausente: ' . $f['arquivo']);
            }
            $atual = artigos(htmlParaTexto(baixar((string) $f['url'])));
            $base = artigos($guardado);
            // norma curta (ex.: decreto de 4 artigos): exige ao menos 80% dos artigos guardados, e no mínimo 1
            if (count($atual) < max(1, min(5, count($base)), (int) ceil(count($base) * 0.8))) {
                throw new RuntimeException('a página baixada tem só ' . count($atual) . ' artigos (esperado ~' . count($base) . '); layout mudou?');
            }
            $novos = array_diff_key($atual, $base);
            $sumiram = array_diff_key($base, $atual);
            $alterados = [];
            foreach (array_intersect_key($atual, $base) as $n => $t) {
                if (chave($t) !== chave($base[$n])) {
                    $alterados[] = $n;
                }
            }
            if (!$novos && !$sumiram && !$alterados) {
                $linhas[] = "- **$rotulo**: sem mudança (" . count($atual) . ' artigos conferidos).';
                continue;
            }
            $mudou = true;
            $linhas[] = "## $rotulo — MUDOU";
            $linhas[] = 'Fonte: ' . $f['url'];
            foreach (['Artigos novos' => array_keys($novos), 'Artigos alterados' => $alterados, 'Artigos que sumiram' => array_keys($sumiram)] as $tit => $lista) {
                if (!$lista) {
                    continue;
                }
                $linhas[] = "**$tit:**";
                foreach ($lista as $n) {
                    $aulas = $cursoId ? aulasQueCitam($pdo, $cursoId, (string) $n) : [];
                    $trecho = mb_substr($atual[$n] ?? $base[$n], 0, 220);
                    $linhas[] = "- art. $n — aulas que citam: " . ($aulas ? implode(', ', $aulas) : 'nenhuma') . "\n  > {$trecho}…";
                }
            }
            $linhas[] = 'Depois de revisar o curso, atualize o arquivo de fonte `' . $f['arquivo'] . '` para encerrar o alerta.';
            $linhas[] = '';
        } elseif ($f['tipo'] === 'lista_anpd') {
            $txt = preg_replace('/\s+/u', ' ', htmlParaTexto(baixar((string) $f['url'])));
            // Cada resolução começa em "Resolução [CD/ANPD] nº N, de D de M de A"; o status é o trecho a partir do
            // último "Vigente"/"Revogada" do bloco (ex.: "Vigente com as alterações da RETIFICAÇÃO DE 18/08/2025").
            $txt = preg_split('/ (?:Portarias|Decretos|Instruções Normativas) /u', $txt)[0] ?? $txt;
            $partes = preg_split('/(?=Resolução(?: CD\/ANPD)? nº \d+, de \d+ de \w+ de \d{4})/u', $txt);
            $agora = [];
            foreach ($partes as $bloco) {
                if (!preg_match('/^Resolução(?: CD\/ANPD)? nº (\d+), de (\d+ de \w+ de \d{4}) (.*)$/us', trim($bloco), $r)) {
                    continue;
                }
                $corpo = $r[3];
                $pos = max((int) mb_strrpos($corpo, 'Vigente'), (int) mb_strrpos($corpo, 'Revogad'), (int) mb_strrpos($corpo, 'Sem efeito'));
                $status = $pos > 0 ? trim(mb_substr($corpo, $pos)) : '(status não encontrado)';
                $ementa = $pos > 0 ? trim(mb_substr($corpo, 0, $pos)) : $corpo;
                if (!isset($agora[$r[1]])) {
                    $agora[$r[1]] = ['data' => $r[2], 'ementa' => mb_substr($ementa, 0, 240), 'status' => mb_substr($status, 0, 200)];
                }
            }
            if (count($agora) < 5) {
                throw new RuntimeException('a lista da ANPD veio com ' . count($agora) . ' resoluções; layout mudou?');
            }
            $arqEstado = $pastaEstado . '/lista-anpd.json';
            $antes = is_file($arqEstado) ? (array) json_decode((string) file_get_contents($arqEstado), true) : [];
            if (!$antes) {
                // primeira execução: a base são as resoluções que o curso já usa; o resto entra como novidade
                foreach ((array) ($f['ja_usadas'] ?? []) as $n) {
                    if (isset($agora[(string) $n])) {
                        $antes[(string) $n] = $agora[(string) $n];
                    }
                }
                foreach ((array) ($f['ignorar'] ?? []) as $n) {
                    if (isset($agora[(string) $n])) {
                        $antes[(string) $n] = $agora[(string) $n];
                    }
                }
            }
            $difs = [];
            foreach ($agora as $n => $r) {
                if (!isset($antes[$n])) {
                    $difs[] = "- **nova**: Resolução nº $n, de {$r['data']} ({$r['status']}) — {$r['ementa']}";
                } elseif ($antes[$n]['status'] !== $r['status']) {
                    $difs[] = "- **status mudou**: Resolução nº $n: {$antes[$n]['status']} → {$r['status']} — {$r['ementa']}";
                }
            }
            if ($difs) {
                $mudou = true;
                $linhas[] = "## $rotulo — MUDOU";
                $linhas[] = 'Fonte: ' . $f['url'];
                array_push($linhas, ...$difs);
                $linhas[] = 'Avalie se alguma afeta o curso; depois rode com --aceitar para tomar esta leitura como base.';
                $linhas[] = '';
            } else {
                $linhas[] = "- **$rotulo**: sem resolução nova nem mudança de status (" . count($agora) . ' resoluções na página).';
            }
            if (isset($opts['aceitar']) || !is_file($arqEstado)) {
                file_put_contents($arqEstado, json_encode(isset($opts['aceitar']) ? $agora : $antes, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            }
        }
    } catch (Throwable $t) {
        $erros++;
        $linhas[] = "- **$rotulo**: ERRO — " . $t->getMessage();
    }
}

$relatorio = implode("\n", $linhas) . "\n";
$arqRel = BASE_PATH . '/storage/logs/monitor-fontes-' . preg_replace('/[^a-z0-9_-]/i', '_', (string) ($manifesto['nome'] ?? 'curso')) . "-$data.md";
file_put_contents($arqRel, $relatorio);
if (!isset($opts['silencioso'])) {
    echo $relatorio;
}
echo "Relatório: $arqRel\n";

if (!empty($opts['email']) && ($mudou || $erros)) {
    $assunto = ($mudou ? 'Mudança nas fontes legais' : 'Erro no monitor de fontes legais') . ' — ' . ($manifesto['nome'] ?? '');
    $html = '<pre style="white-space:pre-wrap;font-family:inherit">' . htmlspecialchars($relatorio, ENT_QUOTES, 'UTF-8') . '</pre>';
    $r = (new \App\Services\EmailService())->sendCustomHtml('monitor_fontes_legais', 'monitor_fontes_legais', (string) $opts['email'],
        'Equipe pedagógica', $assunto, $html, [], 'curso', $cursoId ?: null);
    echo 'E-mail: ' . (!empty($r['ok']) ? 'enviado' : 'falhou — ' . ($r['message'] ?? '')) . "\n";
}
exit($erros ? 1 : ($mudou ? 2 : 0));
