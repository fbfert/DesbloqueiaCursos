<?php

namespace App\Support;

/**
 * Leitor de Markdown mínimo, para os capítulos do manual do admin.
 *
 * Aceita só o subconjunto que os capítulos usam: títulos #, ## e ###,
 * parágrafos, listas "- " e "1. ", tabelas com "|", negrito, itálico, código
 * curto, links e avisos ("> **Atenção:** ..."). Não há HTML cru: todo texto é
 * escapado antes da formatação, e link só sai para caminho interno ("/..."),
 * âncora ("#...") ou https. O que não for reconhecido vira parágrafo.
 *
 * converter() devolve:
 *   titulo  texto do primeiro "# " (que não entra no html);
 *   html    o corpo;
 *   sumario lista de array(nivel, id, texto) dos títulos ## e ###;
 *   texto   o conteúdo em texto puro, para busca.
 */
class MarkdownSimples
{
    /** @var array<string,int> ids já usados no documento */
    private $ids = array();

    public function converter($markdown)
    {
        $this->ids = array();
        $linhas = preg_split('/\r\n|\r|\n/', (string) $markdown);
        $html = array();
        $sumario = array();
        $titulo = '';
        $textoPuro = array();

        $paragrafo = array();
        $lista = null; // array('tipo' => 'ul'|'ol', 'itens' => array())
        $tabela = array();
        $aviso = array();

        $fecharParagrafo = function () use (&$paragrafo, &$html) {
            if (!empty($paragrafo)) {
                $html[] = '<p>' . $this->inline(implode(' ', $paragrafo)) . '</p>';
                $paragrafo = array();
            }
        };
        $fecharLista = function () use (&$lista, &$html) {
            if ($lista !== null) {
                $itens = array();
                foreach ($lista['itens'] as $item) {
                    $itens[] = '<li>' . $this->inline($item) . '</li>';
                }
                $html[] = '<' . $lista['tipo'] . '>' . implode('', $itens) . '</' . $lista['tipo'] . '>';
                $lista = null;
            }
        };
        $fecharTabela = function () use (&$tabela, &$html) {
            if (!empty($tabela)) {
                $html[] = $this->tabela($tabela);
                $tabela = array();
            }
        };
        $fecharAviso = function () use (&$aviso, &$html) {
            if (!empty($aviso)) {
                $html[] = $this->aviso(implode(' ', $aviso));
                $aviso = array();
            }
        };
        $fecharTudo = function () use ($fecharParagrafo, $fecharLista, $fecharTabela, $fecharAviso) {
            $fecharParagrafo();
            $fecharLista();
            $fecharTabela();
            $fecharAviso();
        };

        foreach ($linhas as $linhaOriginal) {
            $linha = rtrim($linhaOriginal);
            $aparada = trim($linha);

            if ($aparada === '') {
                $fecharTudo();
                continue;
            }

            if (preg_match('/^(#{1,3})\s+(.+)$/', $aparada, $m)) {
                $fecharTudo();
                $nivel = strlen($m[1]);
                $textoTitulo = trim($m[2]);
                $textoPuro[] = $textoTitulo;
                if ($nivel === 1) {
                    if ($titulo === '') {
                        $titulo = $textoTitulo;
                    }
                    continue;
                }
                $id = $this->idUnico($textoTitulo);
                $sumario[] = array('nivel' => $nivel, 'id' => $id, 'texto' => $textoTitulo);
                $html[] = '<h' . $nivel . ' id="' . $id . '">' . $this->inline($textoTitulo) . '</h' . $nivel . '>';
                continue;
            }

            if (strpos($aparada, '>') === 0) {
                $fecharParagrafo();
                $fecharLista();
                $fecharTabela();
                $conteudo = trim(substr($aparada, 1));
                $textoPuro[] = $conteudo;
                $aviso[] = $conteudo;
                continue;
            }
            $fecharAviso();

            if (strpos($aparada, '|') === 0) {
                $fecharParagrafo();
                $fecharLista();
                $tabela[] = $aparada;
                $textoPuro[] = str_replace('|', ' ', $aparada);
                continue;
            }
            $fecharTabela();

            $tipo = null;
            if (preg_match('/^[-*]\s+(.+)$/', $aparada, $m)) {
                $tipo = 'ul';
            } elseif (preg_match('/^\d+[.)]\s+(.+)$/', $aparada, $m)) {
                $tipo = 'ol';
            }
            if ($tipo !== null) {
                $fecharParagrafo();
                $item = $m[1];
                if ($lista !== null && $lista['tipo'] !== $tipo) {
                    $fecharLista();
                }
                if ($lista === null) {
                    $lista = array('tipo' => $tipo, 'itens' => array());
                }
                $lista['itens'][] = $item;
                $textoPuro[] = $item;
                continue;
            }

            // Linha que continua o item de lista anterior (indentada).
            if ($lista !== null && preg_match('/^\s{2,}\S/', $linha)) {
                $ultimo = count($lista['itens']) - 1;
                $lista['itens'][$ultimo] .= ' ' . $aparada;
                $textoPuro[] = $aparada;
                continue;
            }
            $fecharLista();

            $paragrafo[] = $aparada;
            $textoPuro[] = $aparada;
        }
        $fecharTudo();

        $texto = $this->textoPuro(implode(' ', $textoPuro));

        return array(
            'titulo' => $titulo,
            'html' => implode("\n", $html),
            'sumario' => $sumario,
            'texto' => $texto,
        );
    }

    /** Formatação dentro da linha, sobre texto já escapado. */
    public function inline($texto)
    {
        $texto = htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');

        // Código curto primeiro, guardado para a formatação não mexer nele.
        $codigos = array();
        $texto = preg_replace_callback('/`([^`]+)`/', function ($m) use (&$codigos) {
            $codigos[] = '<code>' . $m[1] . '</code>';
            return "\x01" . (count($codigos) - 1) . "\x01";
        }, $texto);

        $texto = preg_replace_callback('/\[([^\]]+)\]\(((?:[^()\s]|\([^()\s]*\))+)\)/', function ($m) {
            $url = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
            if (!self::urlPermitida($url)) {
                return $m[1];
            }
            $externo = strpos($url, 'https://') === 0;

            return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"'
                . ($externo ? ' target="_blank" rel="noopener noreferrer"' : '')
                . '>' . $m[1] . '</a>';
        }, $texto);

        $texto = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $texto);
        $texto = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/u', '<em>$1</em>', $texto);

        return preg_replace_callback("/\x01(\d+)\x01/", function ($m) use ($codigos) {
            return $codigos[(int) $m[1]];
        }, $texto);
    }

    public static function urlPermitida($url)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return false;
        }
        if ($url[0] === '#') {
            return true;
        }
        if ($url[0] === '/' && (strlen($url) === 1 || $url[1] !== '/')) {
            return strpos($url, '\\') === false;
        }

        return strpos($url, 'https://') === 0;
    }

    /** Converte um texto em id de âncora: minúsculas, sem acento, hífens. */
    public static function slug($texto)
    {
        $texto = mb_strtolower(strip_tags((string) $texto), 'UTF-8');
        $texto = strtr($texto, array(
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n',
        ));
        $texto = preg_replace('/[^a-z0-9]+/', '-', $texto);
        $texto = trim($texto, '-');

        return $texto !== '' ? $texto : 'secao';
    }

    private function idUnico($texto)
    {
        $base = self::slug(preg_replace('/[*`]/', '', $texto));
        if (!isset($this->ids[$base])) {
            $this->ids[$base] = 1;
            return $base;
        }
        $this->ids[$base]++;

        return $base . '-' . $this->ids[$base];
    }

    private function tabela(array $linhas)
    {
        $celulas = function ($linha) {
            $linha = trim($linha);
            $linha = preg_replace('/^\||\|$/', '', $linha);

            return array_map('trim', explode('|', $linha));
        };

        $cabecalho = $celulas($linhas[0]);
        $inicio = 1;
        if (isset($linhas[1]) && preg_match('/^\|?\s*:?-{2,}/', trim($linhas[1]))) {
            $inicio = 2;
        } else {
            // Sem linha separadora: tudo é corpo.
            $inicio = 0;
            $cabecalho = array();
        }

        $html = '<div class="manual-tabela"><table>';
        if (!empty($cabecalho)) {
            $html .= '<thead><tr>';
            foreach ($cabecalho as $c) {
                $html .= '<th>' . $this->inline($c) . '</th>';
            }
            $html .= '</tr></thead>';
        }
        $html .= '<tbody>';
        for ($i = $inicio; $i < count($linhas); $i++) {
            $html .= '<tr>';
            foreach ($celulas($linhas[$i]) as $c) {
                $html .= '<td>' . $this->inline($c) . '</td>';
            }
            $html .= '</tr>';
        }

        return $html . '</tbody></table></div>';
    }

    private function aviso($texto)
    {
        $tipo = 'nota';
        if (preg_match('/^\*\*(Atenção|Importante|Dica|Nota)\s*:?\s*\*\*/u', $texto, $m)) {
            $mapa = array('Atenção' => 'atencao', 'Importante' => 'importante', 'Dica' => 'dica', 'Nota' => 'nota');
            $tipo = $mapa[$m[1]];
        }

        return '<aside class="manual-aviso manual-aviso--' . $tipo . '">' . $this->inline($texto) . '</aside>';
    }

    private function textoPuro($texto)
    {
        $texto = preg_replace('/\[([^\]]+)\]\([^)]*\)/', '$1', $texto);
        $texto = str_replace(array('**', '`', '|'), array('', '', ' '), $texto);
        $texto = preg_replace('/(?<!\w)\*|\*(?!\w)/', '', $texto);

        return trim(preg_replace('/\s+/u', ' ', $texto));
    }
}
