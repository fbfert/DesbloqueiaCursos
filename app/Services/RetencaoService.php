<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use PDO;

/**
 * Retenções informativas do professor PF (openspec/changes/financeiro-rpa-retencoes).
 * D1: tabela versionada por vigência. D2: INSS, cota patronal, IRRF com a redução da Lei
 * 15.270/2025 e ISS. D4: relatório mensal. Nada aqui altera o valor pago nem o rateio.
 */
class RetencaoService
{
    const AVISO = 'Valores informativos, calculados com a tabela cadastrada no sistema. Não alteram o valor pago. Confira com o contador antes de recolher.';

    // ------------------------------------------------------------------
    // Tabelas (D1)
    // ------------------------------------------------------------------

    public function listarTabelas()
    {
        $linhas = Database::connection()->query('SELECT * FROM fin_tabelas_retencao ORDER BY vigencia_inicio DESC')->fetchAll(PDO::FETCH_ASSOC);

        return array_map(array(__CLASS__, 'normalizarTabela'), $linhas);
    }

    public function vigente($competencia)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_tabelas_retencao WHERE vigencia_inicio <= :c ORDER BY vigencia_inicio DESC LIMIT 1');
        $stmt->execute(array('c' => substr((string) $competencia, 0, 7)));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? self::normalizarTabela($row) : null;
    }

    public function buscarTabela($vigencia)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_tabelas_retencao WHERE vigencia_inicio = :v LIMIT 1');
        $stmt->execute(array('v' => (string) $vigencia));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? self::normalizarTabela($row) : null;
    }

    private static function normalizarTabela(array $t)
    {
        $faixas = json_decode((string) $t['irrf_faixas'], true);
        $t['faixas'] = is_array($faixas) ? $faixas : array();
        foreach (array('inss_aliquota', 'inss_teto', 'inss_patronal_aliquota', 'irrf_deducao_dependente', 'irrf_desconto_simplificado',
            'reducao_isencao_ate', 'reducao_maxima', 'reducao_constante', 'reducao_fator', 'reducao_ate') as $c) {
            $t[$c] = (float) $t[$c];
        }

        return $t;
    }

    /**
     * Cria ou atualiza a vigência. $data: vigencia_inicio, inss_*, faixa_ate[], faixa_aliquota[],
     * faixa_deducao[], irrf_*, reducao_*, fonte.
     */
    public function salvarTabela(array $data, $actorUserId = null, $ip = null, $ua = null)
    {
        $erros = array();
        $vigencia = trim((string) (isset($data['vigencia_inicio']) ? $data['vigencia_inicio'] : ''));
        if (!FinanceiroGerencialService::competenciaValida($vigencia)) {
            $erros[] = 'Informe o mês de início da vigência (AAAA-MM).';
        }
        $num = function ($campo, $rotulo, $min = 0, $max = 1000000, $vazioEhZero = false) use ($data, &$erros) {
            $bruto = isset($data[$campo]) ? trim((string) $data[$campo]) : '';
            if ($bruto === '' && $vazioEhZero) {
                return 0.0;
            }
            $v = FinanceiroGerencialService::parseValor($bruto);
            if ($v === null || $v < $min || $v > $max) {
                $erros[] = 'Valor inválido em "' . $rotulo . '".';
                return 0.0;
            }

            return $v;
        };
        $payload = array(
            'inss_aliquota' => $num('inss_aliquota', 'Alíquota do INSS', 0, 100),
            'inss_teto' => $num('inss_teto', 'Teto do INSS'),
            'inss_patronal_aliquota' => $num('inss_patronal_aliquota', 'Cota patronal', 0, 100),
            'irrf_deducao_dependente' => $num('irrf_deducao_dependente', 'Dedução por dependente'),
            'irrf_desconto_simplificado' => $num('irrf_desconto_simplificado', 'Desconto simplificado', 0, 1000000, true),
            'reducao_isencao_ate' => $num('reducao_isencao_ate', 'Redução total até', 0, 1000000, true),
            'reducao_maxima' => $num('reducao_maxima', 'Redução máxima', 0, 1000000, true),
            'reducao_constante' => $num('reducao_constante', 'Constante da redução', 0, 1000000, true),
            'reducao_ate' => $num('reducao_ate', 'Redução parcial até', 0, 1000000, true),
        );
        $fator = str_replace(',', '.', trim((string) (isset($data['reducao_fator']) ? $data['reducao_fator'] : '0')));
        if (!is_numeric($fator) || (float) $fator < 0 || (float) $fator > 1) {
            $erros[] = 'Valor inválido em "Fator da redução" (use um número entre 0 e 1, como 0,133145).';
        }
        $payload['reducao_fator'] = (float) $fator;

        $faixas = array();
        $ates = isset($data['faixa_ate']) && is_array($data['faixa_ate']) ? array_values($data['faixa_ate']) : array();
        $aliqs = isset($data['faixa_aliquota']) && is_array($data['faixa_aliquota']) ? array_values($data['faixa_aliquota']) : array();
        $deds = isset($data['faixa_deducao']) && is_array($data['faixa_deducao']) ? array_values($data['faixa_deducao']) : array();
        $anterior = 0.0;
        foreach ($aliqs as $i => $aliq) {
            if (trim((string) $aliq) === '') {
                continue;
            }
            $a = FinanceiroGerencialService::parseValor($aliq);
            $ate = isset($ates[$i]) && trim((string) $ates[$i]) !== '' ? FinanceiroGerencialService::parseValor($ates[$i]) : null;
            $d = isset($deds[$i]) && trim((string) $deds[$i]) !== '' ? FinanceiroGerencialService::parseValor($deds[$i]) : 0.0;
            if ($a === null || $a < 0 || $a > 100 || $d === null || $d < 0 || (isset($ates[$i]) && trim((string) $ates[$i]) !== '' && $ate === null)) {
                $erros[] = 'Faixa ' . ($i + 1) . ' do IRRF com valor inválido.';
                continue;
            }
            if ($ate !== null && $ate <= $anterior) {
                $erros[] = 'As faixas do IRRF precisam estar em ordem crescente.';
            }
            $faixas[] = array('ate' => $ate, 'aliquota' => $a, 'deducao' => $d);
            if ($ate === null) {
                break;
            }
            $anterior = $ate;
        }
        if (!$faixas || end($faixas)['ate'] !== null) {
            $erros[] = 'A última faixa do IRRF precisa ficar sem limite ("acima de").';
        }
        if ($erros) {
            return array('ok' => false, 'errors' => array_values(array_unique($erros)));
        }

        $payload['irrf_faixas'] = json_encode($faixas);
        $payload['fonte'] = mb_substr(trim((string) (isset($data['fonte']) ? $data['fonte'] : '')), 0, 255) ?: null;
        $payload['atualizado_por_usuario_id'] = $actorUserId ? (int) $actorUserId : null;
        $payload['vigencia_inicio'] = $vigencia;
        $antes = $this->buscarTabela($vigencia);
        $cols = array_keys($payload);
        $sets = array();
        foreach ($cols as $c) {
            if ($c !== 'vigencia_inicio') {
                $sets[] = $c . ' = VALUES(' . $c . ')';
            }
        }
        Database::connection()->prepare(
            'INSERT INTO fin_tabelas_retencao (' . implode(', ', $cols) . ', created_at, updated_at) VALUES (:' . implode(', :', $cols) . ', NOW(), NOW())
             ON DUPLICATE KEY UPDATE ' . implode(', ', $sets) . ', updated_at = NOW()'
        )->execute($payload);
        (new AuditService())->record($antes ? 'financeiro.retencao.tabela_atualizada' : 'financeiro.retencao.tabela_criada', 'fin_tabela_retencao', null, array('vigencia' => $vigencia, 'antes' => $antes, 'depois' => $payload), $actorUserId, $ip, $ua);

        return array('ok' => true);
    }

    // ------------------------------------------------------------------
    // Cálculo (D2)
    // ------------------------------------------------------------------

    /**
     * @return array aplicavel, motivo?, bruto, inss, inss_patronal, base_irrf, metodo_deducao,
     *               irrf_tabela, reducao, irrf, iss, liquido, passos[], tabela
     */
    public function calcular($bruto, ?array $fiscal, $competencia, ?array $tabela = null)
    {
        $bruto = round(max(0, (float) $bruto), 2);
        $base = array('aplicavel' => false, 'bruto' => $bruto, 'inss' => 0.0, 'inss_patronal' => 0.0, 'base_irrf' => 0.0, 'metodo_deducao' => null,
            'irrf_tabela' => 0.0, 'reducao' => 0.0, 'irrf' => 0.0, 'iss' => 0.0, 'liquido' => $bruto, 'passos' => array(), 'tabela' => null);
        if (!$fiscal) {
            $base['motivo'] = 'Professor sem perfil fiscal: cadastre-o em Perfis fiscais para calcular as retenções.';
            return $base;
        }
        if ($fiscal['tipo_pessoa'] === 'pj') {
            $base['motivo'] = 'Prestador pessoa jurídica: as retenções de PJ (IRRF, PIS/COFINS/CSLL) não são calculadas aqui e ficam com o contador.';
            return $base;
        }
        $tabela = $tabela ?: $this->vigente($competencia);
        if (!$tabela) {
            $base['motivo'] = 'Não há tabela de retenção vigente para ' . $competencia . '. Cadastre-a em Retenções > Tabelas.';
            return $base;
        }

        $brl = function ($v) { return 'R$ ' . number_format($v, 2, ',', '.'); };
        $pct = function ($v) { return rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') . '%'; };
        $passos = array();

        // INSS do contribuinte individual.
        if (!empty($fiscal['inss_teto_outra_fonte'])) {
            $inss = 0.0;
            $passos[] = 'INSS: R$ 0,00 — o professor já contribui pelo teto em outra fonte.';
        } else {
            $baseInss = min($bruto, $tabela['inss_teto']);
            $inss = round($baseInss * $tabela['inss_aliquota'] / 100, 2);
            $passos[] = 'INSS: ' . $pct($tabela['inss_aliquota']) . ' de ' . $brl($baseInss) . ($bruto > $tabela['inss_teto'] ? ' (limitado ao teto de ' . $brl($tabela['inss_teto']) . ')' : '') . ' = ' . $brl($inss) . '.';
        }
        $patronal = round($bruto * $tabela['inss_patronal_aliquota'] / 100, 2);
        $passos[] = 'Cota patronal (custo da empresa, não desconta do professor): ' . $pct($tabela['inss_patronal_aliquota']) . ' de ' . $brl($bruto) . ' = ' . $brl($patronal) . '. No Simples Nacional (anexos I a III) em geral não se aplica.';

        // IRRF.
        $dependentes = isset($fiscal['dependentes_irrf']) ? (int) $fiscal['dependentes_irrf'] : 0;
        $legais = round($inss + $dependentes * $tabela['irrf_deducao_dependente'], 2);
        $simplificado = $tabela['irrf_desconto_simplificado'];
        if ($simplificado > $legais) {
            $deducao = $simplificado;
            $metodo = 'simplificado';
            $passos[] = 'Base do IRRF: ' . $brl($bruto) . ' − desconto simplificado de ' . $brl($simplificado) . ' (maior que INSS + dependentes, ' . $brl($legais) . ').';
        } else {
            $deducao = $legais;
            $metodo = 'legal';
            $passos[] = 'Base do IRRF: ' . $brl($bruto) . ' − INSS ' . $brl($inss) . ($dependentes > 0 ? ' − ' . $dependentes . ' dependente(s) × ' . $brl($tabela['irrf_deducao_dependente']) : '') . '.';
        }
        $baseIrrf = round(max(0, $bruto - $deducao), 2);
        $imposto = 0.0;
        foreach ($tabela['faixas'] as $f) {
            if ($f['ate'] === null || $baseIrrf <= (float) $f['ate']) {
                $imposto = round(max(0, $baseIrrf * (float) $f['aliquota'] / 100 - (float) $f['deducao']), 2);
                $passos[] = 'Tabela progressiva: base ' . $brl($baseIrrf) . ' × ' . $pct((float) $f['aliquota']) . ((float) $f['deducao'] > 0 ? ' − ' . $brl((float) $f['deducao']) : '') . ' = ' . $brl($imposto) . '.';
                break;
            }
        }
        $reducao = 0.0;
        if ($imposto > 0 && $tabela['reducao_isencao_ate'] > 0) {
            if ($bruto <= $tabela['reducao_isencao_ate']) {
                $reducao = min($imposto, $tabela['reducao_maxima']);
                $passos[] = 'Redução (Lei 15.270/2025): rendimento até ' . $brl($tabela['reducao_isencao_ate']) . ', redução de ' . $brl($reducao) . '.';
            } elseif ($bruto <= $tabela['reducao_ate']) {
                $reducao = round(min($imposto, max(0, $tabela['reducao_constante'] - $tabela['reducao_fator'] * $bruto)), 2);
                $passos[] = 'Redução (Lei 15.270/2025): ' . number_format($tabela['reducao_constante'], 2, ',', '.') . ' − ' . str_replace('.', ',', (string) $tabela['reducao_fator']) . ' × ' . number_format($bruto, 2, ',', '.') . ' = ' . $brl($reducao) . '.';
            }
        }
        $irrf = round(max(0, $imposto - $reducao), 2);
        $passos[] = 'IRRF: ' . $brl($irrf) . '.';

        // ISS.
        $issAliq = isset($fiscal['iss_aliquota']) ? (float) $fiscal['iss_aliquota'] : 0.0;
        $iss = round($bruto * $issAliq / 100, 2);
        if ($issAliq > 0) {
            $passos[] = 'ISS: ' . $pct($issAliq) . ' de ' . $brl($bruto) . ' = ' . $brl($iss) . '.';
        }

        $liquido = round($bruto - $inss - $irrf - $iss, 2);
        $passos[] = 'Líquido estimado: ' . $brl($bruto) . ' − ' . $brl($inss + $irrf + $iss) . ' = ' . $brl($liquido) . '.';

        return array(
            'aplicavel' => true, 'bruto' => $bruto, 'inss' => $inss, 'inss_patronal' => $patronal, 'base_irrf' => $baseIrrf,
            'metodo_deducao' => $metodo, 'dependentes' => $dependentes, 'irrf_tabela' => $imposto, 'reducao' => $reducao, 'irrf' => $irrf,
            'iss' => $iss, 'liquido' => $liquido, 'passos' => $passos,
            'tabela' => array('vigencia_inicio' => $tabela['vigencia_inicio'], 'fonte' => isset($tabela['fonte']) ? $tabela['fonte'] : null),
        );
    }

    // ------------------------------------------------------------------
    // Relatório (D4)
    // ------------------------------------------------------------------

    public function relatorio($competencia)
    {
        if (!FinanceiroGerencialService::competenciaValida($competencia)) {
            $competencia = date('Y-m', strtotime('first day of last month'));
        }
        $stmt = Database::connection()->prepare(
            'SELECT rp.usuario_id, u.nome AS usuario_nome, SUM(rp.valor_bruto) AS bruto, SUM(rp.valor_retenido) AS retido, SUM(rp.valor_liquido) AS liquido_pago,
                    COUNT(*) AS repasses
             FROM repasses_professores rp
             INNER JOIN apuracoes_mensais ap ON ap.id = rp.apuracao_id
             INNER JOIN usuarios u ON u.id = rp.usuario_id
             WHERE rp.deleted_at IS NULL AND rp.status <> "cancelado" AND ap.competencia = :c AND ap.deleted_at IS NULL
             GROUP BY rp.usuario_id, u.nome ORDER BY u.nome'
        );
        $stmt->execute(array('c' => $competencia));
        $fiscalModel = new \App\Models\ProfessorFiscal();
        $tabela = $this->vigente($competencia);
        $linhas = array();
        $totais = array('bruto' => 0.0, 'inss' => 0.0, 'inss_patronal' => 0.0, 'irrf' => 0.0, 'iss' => 0.0, 'liquido' => 0.0, 'retido' => 0.0, 'liquido_pago' => 0.0);
        $semPerfil = 0;
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $fiscal = $fiscalModel->findByUsuarioId((int) $r['usuario_id']);
            $calc = $this->calcular((float) $r['bruto'], $fiscal, $competencia, $tabela);
            if (!$fiscal) {
                $semPerfil++;
            }
            $linha = array(
                'usuario_id' => (int) $r['usuario_id'],
                'nome' => $fiscal && !empty($fiscal['razao_social']) ? $fiscal['razao_social'] : $r['usuario_nome'],
                'tipo_pessoa' => $fiscal ? $fiscal['tipo_pessoa'] : null,
                'cpf' => $fiscal ? (string) $fiscal['cpf'] : '',
                'nit_pis' => $fiscal && isset($fiscal['nit_pis']) ? (string) $fiscal['nit_pis'] : '',
                'repasses' => (int) $r['repasses'],
                'retido' => round((float) $r['retido'], 2),
                'liquido_pago' => round((float) $r['liquido_pago'], 2),
                'calculo' => $calc,
            );
            $linhas[] = $linha;
            $totais['bruto'] += $calc['bruto'];
            $totais['retido'] += $linha['retido'];
            $totais['liquido_pago'] += $linha['liquido_pago'];
            foreach (array('inss', 'inss_patronal', 'irrf', 'iss') as $k) {
                $totais[$k] += $calc[$k];
            }
            $totais['liquido'] += $calc['aplicavel'] ? $calc['liquido'] : 0;
        }

        return array(
            'competencia' => $competencia,
            'tabela' => $tabela,
            'linhas' => $linhas,
            'totais' => array_map(function ($v) { return round($v, 2); }, $totais),
            'sem_perfil' => $semPerfil,
        );
    }

    public function relatorioCsv(array $r)
    {
        $linhas = array("\xEF\xBB\xBF" . FinanceiroGerencialService::csvRow(array('Retenções informativas — competência ' . $r['competencia'])));
        $linhas[] = FinanceiroGerencialService::csvRow(array('Professor', 'Tipo', 'CPF', 'NIT/PIS', 'Bruto', 'INSS (11%)', 'Cota patronal', 'Base do IRRF', 'IRRF', 'ISS', 'Líquido estimado', 'Retido no pagamento', 'Líquido pago', 'Observação'));
        $n = function ($v) { return number_format((float) $v, 2, ',', ''); };
        foreach ($r['linhas'] as $l) {
            $c = $l['calculo'];
            $linhas[] = FinanceiroGerencialService::csvRow(array(
                $l['nome'], $l['tipo_pessoa'] === 'pj' ? 'PJ' : ($l['tipo_pessoa'] === 'pf' ? 'PF' : '—'), $l['cpf'], $l['nit_pis'],
                $n($c['bruto']), $n($c['inss']), $n($c['inss_patronal']), $n($c['base_irrf']), $n($c['irrf']), $n($c['iss']),
                $c['aplicavel'] ? $n($c['liquido']) : '', $n($l['retido']), $n($l['liquido_pago']), $c['aplicavel'] ? '' : $c['motivo'],
            ));
        }
        $t = $r['totais'];
        $linhas[] = FinanceiroGerencialService::csvRow(array('Total', '', '', '', $n($t['bruto']), $n($t['inss']), $n($t['inss_patronal']), '', $n($t['irrf']), $n($t['iss']), $n($t['liquido']), $n($t['retido']), $n($t['liquido_pago']), ''));
        $linhas[] = FinanceiroGerencialService::csvRow(array(self::AVISO));

        return $linhas;
    }

    /** Regera os espelhos de RPA dos repasses do mês (D3). */
    public function regerarEspelhosDaCompetencia($competencia, $actorUserId = null, $ip = null, $ua = null)
    {
        if (!FinanceiroGerencialService::competenciaValida($competencia)) {
            return array('ok' => false, 'errors' => array('Informe o mês no formato AAAA-MM.'));
        }
        $stmt = Database::connection()->prepare(
            'SELECT rp.id FROM repasses_professores rp INNER JOIN apuracoes_mensais ap ON ap.id = rp.apuracao_id
             WHERE rp.deleted_at IS NULL AND rp.status <> "cancelado" AND ap.competencia = :c AND ap.deleted_at IS NULL'
        );
        $stmt->execute(array('c' => $competencia));
        $repasse = new RepasseProfessorService();
        $n = 0;
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
            if ($repasse->gerarEspelhoRpa((int) $id, null, array(), $actorUserId, $ip, $ua)) {
                $n++;
            }
        }
        Logger::info('financeiro.rpa.regerados', array('competencia' => $competencia, 'quantidade' => $n, 'usuario_id' => $actorUserId));

        return array('ok' => true, 'quantidade' => $n);
    }
}
