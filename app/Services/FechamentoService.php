<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use PDO;

/**
 * Fechamento de período e pacote do contador (openspec/changes/financeiro-fechamento).
 * D2: lançamento realizado de mês fechado (competência ou mês da data de caixa) não muda.
 * D4: baixa/repasse de mês fechado vão para o mês do pagamento.
 * D6: pacote ZIP com CSVs, DRE e anexos.
 */
class FechamentoService
{
    /** @var array<string, bool>|null cache por request */
    private static $fechadas = null;

    public static function limparCache()
    {
        self::$fechadas = null;
    }

    private static function fechadas()
    {
        if (self::$fechadas === null) {
            self::$fechadas = array();
            try {
                foreach (Database::connection()->query('SELECT competencia FROM fin_periodos_fechados')->fetchAll(PDO::FETCH_COLUMN) as $c) {
                    self::$fechadas[$c] = true;
                }
            } catch (\PDOException $e) {
                // Tabela ainda não existe (migration 091 não aplicada): nada fechado.
                self::$fechadas = array();
            }
        }

        return self::$fechadas;
    }

    public static function estaFechada($competencia)
    {
        $f = self::fechadas();

        return $competencia !== null && $competencia !== '' && isset($f[substr((string) $competencia, 0, 7)]);
    }

    /** Mês fechado que a linha toca (competência ou data de caixa), ou null. Só realizados contam. */
    public static function mesFechadoDaLinha(array $linha)
    {
        $status = isset($linha['status']) && $linha['status'] !== null ? $linha['status'] : 'realizado';
        if ($status !== 'realizado') {
            return null;
        }
        foreach (array(
            isset($linha['competencia']) ? (string) $linha['competencia'] : '',
            isset($linha['data_caixa']) ? substr((string) $linha['data_caixa'], 0, 7) : '',
        ) as $mes) {
            if ($mes !== '' && self::estaFechada($mes)) {
                return $mes;
            }
        }

        return null;
    }

    /** @throws PeriodoFechadoException */
    public static function exigirAberto(array $linha)
    {
        $mes = self::mesFechadoDaLinha($linha);
        if ($mes !== null) {
            throw PeriodoFechadoException::para($mes);
        }
    }

    /** Competência preferida se aberta; senão o mês da data de caixa (D4). */
    public static function competenciaDestino($preferida, $dataCaixa)
    {
        return self::estaFechada($preferida) ? substr((string) $dataCaixa, 0, 7) : $preferida;
    }

    // ------------------------------------------------------------------

    public function fechar($competencia, $observacao = '', $actorUserId = null, $ipAddress = null, $userAgent = null)
    {
        if (!FinanceiroGerencialService::competenciaValida($competencia)) {
            return array('ok' => false, 'errors' => array('Informe o mês no formato AAAA-MM.'));
        }
        if ($competencia > date('Y-m')) {
            return array('ok' => false, 'errors' => array('Só é possível fechar o mês atual ou meses anteriores.'));
        }
        if (self::estaFechada($competencia)) {
            return array('ok' => true);
        }
        Database::connection()->prepare(
            'INSERT INTO fin_periodos_fechados (competencia, fechado_por_usuario_id, fechado_em, observacao) VALUES (:c, :u, NOW(), :o)'
        )->execute(array('c' => $competencia, 'u' => $actorUserId ? (int) $actorUserId : null, 'o' => mb_substr(trim((string) $observacao), 0, 255) ?: null));
        self::limparCache();
        (new AuditService())->record('financeiro.periodo.fechado', 'fin_periodo', null, array('competencia' => $competencia, 'observacao' => $observacao), $actorUserId, $ipAddress, $userAgent);
        Logger::info('financeiro.periodo.fechado', array('competencia' => $competencia, 'usuario_id' => $actorUserId));

        return array('ok' => true);
    }

    public function reabrir($competencia, $justificativa, $actorUserId = null, $ipAddress = null, $userAgent = null)
    {
        $justificativa = trim((string) $justificativa);
        if (mb_strlen($justificativa) < 5) {
            return array('ok' => false, 'errors' => array('Informe a justificativa da reabertura (pelo menos 5 caracteres).'));
        }
        if (!self::estaFechada($competencia)) {
            return array('ok' => false, 'errors' => array('Este mês não está fechado.'));
        }
        Database::connection()->prepare('DELETE FROM fin_periodos_fechados WHERE competencia = :c')->execute(array('c' => $competencia));
        self::limparCache();
        (new AuditService())->record('financeiro.periodo.reaberto', 'fin_periodo', null, array('competencia' => $competencia, 'justificativa' => $justificativa), $actorUserId, $ipAddress, $userAgent);
        Logger::warning('financeiro.periodo.reaberto', array('competencia' => $competencia, 'usuario_id' => $actorUserId));

        return array('ok' => true);
    }

    /** Últimos $n meses (do atual para trás) com situação e resumo. */
    public function listarMeses($n = 12)
    {
        $pdo = Database::connection();
        $fim = date('Y-m');
        $inicio = date('Y-m', strtotime(date('Y-m-01') . ' -' . ((int) $n - 1) . ' months'));
        $info = array();
        foreach ($pdo->query('SELECT f.*, u.nome AS fechado_por_nome FROM fin_periodos_fechados f LEFT JOIN usuarios u ON u.id = f.fechado_por_usuario_id')->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $info[$r['competencia']] = $r;
        }
        $stmt = $pdo->prepare(
            'SELECT competencia, COUNT(*) AS quantidade,
                    SUM(CASE WHEN tipo = "receita" THEN valor WHEN tipo = "despesa" THEN -valor ELSE 0 END) AS resultado,
                    SUM(CASE WHEN anexo_caminho IS NOT NULL AND anexo_caminho <> "" THEN 1 ELSE 0 END) AS anexos
             FROM fin_lancamentos WHERE deleted_at IS NULL AND status = "realizado" AND competencia BETWEEN :i AND :f
             GROUP BY competencia'
        );
        $stmt->execute(array('i' => $inicio, 'f' => $fim));
        $resumo = array();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $resumo[$r['competencia']] = $r;
        }
        $auto = new LancamentoAutomaticoService();
        $meses = array();
        foreach (array_reverse(RelatorioFinanceiroService::meses($inicio, $fim)) as $m) {
            $fechado = isset($info[$m]);
            $meses[] = array(
                'competencia' => $m,
                'fechado' => $fechado,
                'fechado_em' => $fechado ? $info[$m]['fechado_em'] : null,
                'fechado_por' => $fechado ? $info[$m]['fechado_por_nome'] : null,
                'observacao' => $fechado ? $info[$m]['observacao'] : null,
                'quantidade' => isset($resumo[$m]) ? (int) $resumo[$m]['quantidade'] : 0,
                'resultado' => isset($resumo[$m]) ? round((float) $resumo[$m]['resultado'], 2) : 0.0,
                'anexos' => isset($resumo[$m]) ? (int) $resumo[$m]['anexos'] : 0,
                'sem_lancamento' => $fechado ? 0 : $auto->contarNaoSincronizadosNaCompetencia($m . '-01', date('Y-m-t', strtotime($m . '-01'))),
            );
        }

        return $meses;
    }

    // ------------------------------------------------------------------
    // Pacote do contador (D6)
    // ------------------------------------------------------------------

    /**
     * Monta o ZIP em storage/tmp. @return array{ok: bool, caminho?: string, nome?: string, errors?: array}
     */
    public function gerarPacote($competencia)
    {
        if (!FinanceiroGerencialService::competenciaValida($competencia)) {
            return array('ok' => false, 'errors' => array('Informe o mês no formato AAAA-MM.'));
        }
        if (!class_exists('ZipArchive')) {
            return array('ok' => false, 'errors' => array('O servidor não tem a extensão zip do PHP: não é possível montar o pacote. Use a exportação em CSV.'));
        }
        $storage = require BASE_PATH . '/config/storage.php';
        $dir = isset($storage['tmp']) ? $storage['tmp'] : sys_get_temp_dir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $caminho = rtrim($dir, '/\\') . '/contador-' . $competencia . '-' . bin2hex(random_bytes(6)) . '.zip';
        $zip = new \ZipArchive();
        if ($zip->open($caminho, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return array('ok' => false, 'errors' => array('Não foi possível criar o arquivo do pacote.'));
        }

        $fin = new FinanceiroGerencialService();
        foreach (array('competencia', 'caixa') as $por) {
            $exp = $fin->exportarContador($por, $competencia);
            $zip->addFromString('lancamentos-' . $por . '-' . $competencia . '.csv', implode('', iterator_to_array($exp['linhas'], false)));
        }
        $rel = new RelatorioFinanceiroService();
        $zip->addFromString('dre-' . $competencia . '.csv', implode('', iterator_to_array($rel->dreCsv($rel->dre($competencia, $competencia)), false)));

        $storageService = new FileStorageService();
        $indice = array("\xEF\xBB\xBF" . FinanceiroGerencialService::csvRow(array('Arquivo', 'ID do lançamento', 'Data de caixa', 'Tipo', 'Valor', 'Categoria', 'Descrição', 'Observação')));
        $stmt = Database::connection()->prepare(
            'SELECT l.id, l.data_caixa, l.tipo, l.valor, l.status, l.descricao, l.anexo_caminho, l.anexo_nome_original, c.nome AS categoria_nome
             FROM fin_lancamentos l LEFT JOIN fin_categorias c ON c.id = l.categoria_id
             WHERE l.deleted_at IS NULL AND l.competencia = :c AND l.anexo_caminho IS NOT NULL AND l.anexo_caminho <> ""
             ORDER BY l.data_caixa, l.id'
        );
        $stmt->execute(array('c' => $competencia));
        $anexos = 0;
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $l) {
            $nome = self::nomeSeguro($l['anexo_nome_original'] ?: basename($l['anexo_caminho']));
            $arquivo = 'anexos/' . (int) $l['id'] . '-' . $nome;
            $origem = $storageService->privatePath($l['anexo_caminho']);
            $obs = '';
            if (is_file($origem)) {
                $zip->addFile($origem, $arquivo);
                $anexos++;
            } else {
                $obs = 'arquivo não encontrado';
                $arquivo = '';
            }
            $indice[] = FinanceiroGerencialService::csvRow(array(
                $arquivo, $l['id'], date('d/m/Y', strtotime($l['data_caixa'])), FinanceiroGerencialService::TIPOS_LANCAMENTO[$l['tipo']],
                number_format((float) $l['valor'], 2, ',', ''), (string) $l['categoria_nome'], (string) $l['descricao'],
                trim($obs . ($l['status'] !== 'realizado' ? ($obs ? '; ' : '') . 'situação: ' . $l['status'] : '')),
            ));
        }
        $zip->addFromString('anexos/indice.csv', implode('', $indice));
        $zip->close();

        return array('ok' => true, 'caminho' => $caminho, 'nome' => 'contador-' . $competencia . '.zip', 'anexos' => $anexos);
    }

    private static function nomeSeguro($nome)
    {
        $nome = preg_replace('/[^A-Za-z0-9._-]+/', '_', (string) $nome);
        $nome = trim($nome, '._');

        return $nome !== '' ? mb_substr($nome, 0, 120) : 'anexo';
    }
}
