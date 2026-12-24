<?php

namespace App\Services;

use App\Models\FinRelatorio;

/**
 * Relatórios gerenciais (openspec/changes/financeiro-relatorios): DRE, fluxo de caixa previsto x
 * realizado, resultado por curso/turma e por centro de custo, série do gráfico do painel.
 * Só realizado entra em resultado; o previsto (contas em aberto) só entra no fluxo de caixa.
 */
class RelatorioFinanceiroService
{
    const MAX_MESES = 12;

    /** Ordem da DRE: grupos e, depois de alguns deles, um subtotal. */
    const ESTRUTURA_DRE = array(
        array('grupo', 'receita_bruta', 'Receita bruta'),
        array('grupo', 'deducoes', '(−) Deduções da receita'),
        array('subtotal', 'receita_liquida', 'Receita líquida'),
        array('grupo', 'custos_diretos', '(−) Custos diretos'),
        array('subtotal', 'lucro_bruto', 'Lucro bruto'),
        array('grupo', 'despesas_operacionais', '(−) Despesas operacionais'),
        array('subtotal', 'resultado_operacional', 'Resultado operacional'),
        array('grupo', 'resultado_financeiro', '(±) Resultado financeiro'),
        array('subtotal', 'antes_impostos', 'Resultado antes dos impostos'),
        array('grupo', 'impostos_lucro', '(−) Impostos sobre o lucro'),
        array('subtotal', 'resultado_liquido', 'Resultado líquido'),
    );

    private $model;

    public function __construct()
    {
        $this->model = new FinRelatorio();
    }

    /**
     * Normaliza o período (AAAA-MM). Inverte se vier trocado e limita a 12 meses, contando do fim.
     * @return array{inicio: string, fim: string, meses: string[], ajustado: bool}
     */
    public function periodo($inicio, $fim, $padraoInicio, $padraoFim)
    {
        $inicio = FinanceiroGerencialService::competenciaValida($inicio) ? $inicio : $padraoInicio;
        $fim = FinanceiroGerencialService::competenciaValida($fim) ? $fim : $padraoFim;
        if ($inicio > $fim) {
            list($inicio, $fim) = array($fim, $inicio);
        }
        $meses = self::meses($inicio, $fim);
        $ajustado = false;
        if (count($meses) > self::MAX_MESES) {
            $meses = array_slice($meses, -self::MAX_MESES);
            $inicio = $meses[0];
            $ajustado = true;
        }

        return array('inicio' => $inicio, 'fim' => $fim, 'meses' => $meses, 'ajustado' => $ajustado);
    }

    public static function meses($inicio, $fim)
    {
        $meses = array();
        for ($m = $inicio; $m <= $fim && count($meses) < 240; $m = date('Y-m', strtotime($m . '-01 +1 month'))) {
            $meses[] = $m;
        }

        return $meses;
    }

    public static function rotuloMes($mes)
    {
        $nomes = array('01' => 'jan', '02' => 'fev', '03' => 'mar', '04' => 'abr', '05' => 'mai', '06' => 'jun',
            '07' => 'jul', '08' => 'ago', '09' => 'set', '10' => 'out', '11' => 'nov', '12' => 'dez');

        return $nomes[substr($mes, 5, 2)] . '/' . substr($mes, 2, 2);
    }

    // ------------------------------------------------------------------
    // DRE (D2)
    // ------------------------------------------------------------------

    public function dre($inicio, $fim)
    {
        $p = $this->periodo($inicio, $fim, date('Y-01'), date('Y-m'));
        $meses = $p['meses'];
        $zeros = array_fill_keys($meses, 0.0);

        $grupos = array();
        foreach (FinanceiroGerencialService::GRUPOS_DRE as $chave => $rotulo) {
            $grupos[$chave] = array('valores' => $zeros, 'total' => 0.0, 'categorias' => array());
        }

        foreach ($this->model->dre($p['inicio'], $p['fim']) as $row) {
            $grupo = isset($grupos[$row['grupo_dre']]) ? $row['grupo_dre'] : 'despesas_operacionais';
            $valor = ($row['tipo'] === 'receita' ? 1 : -1) * (float) $row['total'];
            $id = (int) $row['categoria_id'];
            if (!isset($grupos[$grupo]['categorias'][$id])) {
                $grupos[$grupo]['categorias'][$id] = array(
                    'nome' => $row['pai_nome'] ? $row['pai_nome'] . ' › ' . $row['categoria_nome'] : $row['categoria_nome'],
                    'codigo_contabil' => $row['codigo_contabil'],
                    'valores' => $zeros,
                    'total' => 0.0,
                );
            }
            $grupos[$grupo]['categorias'][$id]['valores'][$row['competencia']] += $valor;
            $grupos[$grupo]['categorias'][$id]['total'] += $valor;
            $grupos[$grupo]['valores'][$row['competencia']] += $valor;
            $grupos[$grupo]['total'] += $valor;
        }

        $acumulado = $zeros;
        $acumuladoTotal = 0.0;
        $linhas = array();
        $subtotais = array();
        foreach (self::ESTRUTURA_DRE as $item) {
            list($tipo, $chave, $rotulo) = $item;
            if ($tipo === 'grupo') {
                $g = $grupos[$chave];
                foreach ($meses as $m) {
                    $acumulado[$m] += $g['valores'][$m];
                }
                $acumuladoTotal += $g['total'];
                $categorias = array_values($g['categorias']);
                usort($categorias, function ($a, $b) { return abs($b['total']) <=> abs($a['total']); });
                $linhas[] = array('tipo' => 'grupo', 'chave' => $chave, 'rotulo' => $rotulo,
                    'valores' => self::arredondar($g['valores']), 'total' => round($g['total'], 2),
                    'categorias' => array_map(function ($c) {
                        $c['valores'] = RelatorioFinanceiroService::arredondar($c['valores']);
                        $c['total'] = round($c['total'], 2);

                        return $c;
                    }, $categorias));
            } else {
                $subtotais[$chave] = array('valores' => self::arredondar($acumulado), 'total' => round($acumuladoTotal, 2));
                $linhas[] = array('tipo' => 'subtotal', 'chave' => $chave, 'rotulo' => $rotulo) + $subtotais[$chave];
            }
        }

        $margem = array();
        foreach ($meses as $m) {
            $bruta = $grupos['receita_bruta']['valores'][$m];
            $margem[$m] = $bruta > 0 ? round($subtotais['resultado_liquido']['valores'][$m] / $bruta * 100, 1) : null;
        }
        $brutaTotal = $grupos['receita_bruta']['total'];

        return array(
            'periodo' => $p,
            'meses' => $meses,
            'linhas' => $linhas,
            'subtotais' => $subtotais,
            'margem' => $margem,
            'margem_total' => $brutaTotal > 0 ? round($subtotais['resultado_liquido']['total'] / $brutaTotal * 100, 1) : null,
        );
    }

    /** Linhas do CSV da DRE (";", UTF-8 com BOM). */
    public function dreCsv(array $dre)
    {
        $meses = $dre['meses'];
        $num = function ($v) { return number_format((float) $v, 2, ',', ''); };
        yield "\xEF\xBB\xBF" . FinanceiroGerencialService::csvRow(array('DRE gerencial — competências ' . $dre['periodo']['inicio'] . ' a ' . $dre['periodo']['fim']));
        yield FinanceiroGerencialService::csvRow(array_merge(array('Linha', 'Código contábil'), array_map(array(__CLASS__, 'rotuloMes'), $meses), array('Total')));
        foreach ($dre['linhas'] as $l) {
            yield FinanceiroGerencialService::csvRow(array_merge(array(mb_strtoupper($l['rotulo'], 'UTF-8'), ''), array_map($num, array_values($l['valores'])), array($num($l['total']))));
            if ($l['tipo'] === 'grupo') {
                foreach ($l['categorias'] as $c) {
                    yield FinanceiroGerencialService::csvRow(array_merge(array('   ' . $c['nome'], (string) $c['codigo_contabil']), array_map($num, array_values($c['valores'])), array($num($c['total']))));
                }
            }
        }
        $pct = function ($v) { return $v === null ? '' : number_format($v, 1, ',', '') . '%'; };
        yield FinanceiroGerencialService::csvRow(array_merge(array('Margem líquida', ''), array_map($pct, array_values($dre['margem'])), array($pct($dre['margem_total']))));
    }

    // ------------------------------------------------------------------
    // Fluxo de caixa (D3)
    // ------------------------------------------------------------------

    public function fluxoCaixa($inicio, $fim)
    {
        $p = $this->periodo(
            $inicio,
            $fim,
            date('Y-m', strtotime(date('Y-m-01') . ' -3 months')),
            date('Y-m', strtotime(date('Y-m-01') . ' +3 months'))
        );
        $meses = $p['meses'];
        $mesAtual = date('Y-m');
        $dataInicio = $p['inicio'] . '-01';
        $dataFim = date('Y-m-t', strtotime($p['fim'] . '-01'));

        $base = array('entradas_realizadas' => 0.0, 'saidas_realizadas' => 0.0, 'entradas_previstas' => 0.0, 'saidas_previstas' => 0.0);
        $porMes = array_fill_keys($meses, $base);

        foreach ($this->model->realizadoPorMes($dataInicio, $dataFim) as $r) {
            if (isset($porMes[$r['mes']])) {
                $porMes[$r['mes']][$r['tipo'] === 'receita' ? 'entradas_realizadas' : 'saidas_realizadas'] += (float) $r['total'];
            }
        }

        // Em aberto: vencidas (e previstas antes do período) entram no mês atual ou no primeiro mês.
        foreach ($this->model->previstoPorMes($dataFim) as $r) {
            $mes = max($r['mes'], $mesAtual, $p['inicio']);
            if (isset($porMes[$mes])) {
                $porMes[$mes][$r['tipo'] === 'receita' ? 'entradas_previstas' : 'saidas_previstas'] += (float) $r['total'];
            }
        }

        $saldo = $this->model->saldoAntes($dataInicio);
        $linhas = array();
        foreach ($meses as $m) {
            $v = $porMes[$m];
            $final = $saldo + $v['entradas_realizadas'] - $v['saidas_realizadas'] + $v['entradas_previstas'] - $v['saidas_previstas'];
            $linhas[] = array(
                'mes' => $m,
                'situacao' => $m < $mesAtual ? 'passado' : ($m === $mesAtual ? 'atual' : 'futuro'),
                'saldo_inicial' => round($saldo, 2),
                'entradas_realizadas' => round($v['entradas_realizadas'], 2),
                'saidas_realizadas' => round($v['saidas_realizadas'], 2),
                'entradas_previstas' => round($v['entradas_previstas'], 2),
                'saidas_previstas' => round($v['saidas_previstas'], 2),
                'saldo_final' => round($final, 2),
            );
            $saldo = $final;
        }

        return array('periodo' => $p, 'linhas' => $linhas, 'mes_atual' => $mesAtual);
    }

    // ------------------------------------------------------------------
    // Por curso e por centro de custo (D4)
    // ------------------------------------------------------------------

    public function resultadoPorCurso($inicio, $fim)
    {
        $p = $this->periodo($inicio, $fim, date('Y-01'), date('Y-m'));
        $cursos = array();
        foreach ($this->model->porCurso($p['inicio'], $p['fim']) as $r) {
            $cid = (int) $r['curso_evento_id'];
            if (!isset($cursos[$cid])) {
                $cursos[$cid] = array('id' => $cid, 'nome' => $cid ? ($r['curso_nome'] ?: 'Curso #' . $cid) : 'Sem curso (despesas e receitas gerais)', 'receitas' => 0.0, 'despesas' => 0.0, 'turmas' => array());
            }
            $tid = (int) $r['turma_id'];
            if (!isset($cursos[$cid]['turmas'][$tid])) {
                $cursos[$cid]['turmas'][$tid] = array('nome' => $tid ? ($r['turma_nome'] ?: 'Turma #' . $tid) : 'Sem turma', 'receitas' => 0.0, 'despesas' => 0.0);
            }
            $campo = $r['tipo'] === 'receita' ? 'receitas' : 'despesas';
            $cursos[$cid][$campo] += (float) $r['total'];
            $cursos[$cid]['turmas'][$tid][$campo] += (float) $r['total'];
        }

        $lista = array();
        $totais = array('receitas' => 0.0, 'despesas' => 0.0);
        foreach ($cursos as $c) {
            $c = self::comResultado($c);
            $c['turmas'] = array_values(array_map(array(__CLASS__, 'comResultado'), $c['turmas']));
            $totais['receitas'] += $c['receitas'];
            $totais['despesas'] += $c['despesas'];
            $lista[] = $c;
        }
        usort($lista, function ($a, $b) {
            if (($a['id'] === 0) !== ($b['id'] === 0)) {
                return $a['id'] === 0 ? 1 : -1;
            }

            return $b['resultado'] <=> $a['resultado'];
        });

        return array('periodo' => $p, 'cursos' => $lista, 'totais' => self::comResultado($totais));
    }

    public function resultadoPorCentro($inicio, $fim)
    {
        $p = $this->periodo($inicio, $fim, date('Y-01'), date('Y-m'));
        $centros = array();
        foreach ($this->model->porCentro($p['inicio'], $p['fim']) as $r) {
            $id = (int) $r['centro_custo_id'];
            if (!isset($centros[$id])) {
                $centros[$id] = array('id' => $id, 'nome' => $id ? $r['centro_nome'] : 'Sem centro de custo', 'receitas' => 0.0, 'despesas' => 0.0);
            }
            $centros[$id][$r['tipo'] === 'receita' ? 'receitas' : 'despesas'] += (float) $r['total'];
        }
        $lista = array_values(array_map(array(__CLASS__, 'comResultado'), $centros));
        usort($lista, function ($a, $b) {
            if (($a['id'] === 0) !== ($b['id'] === 0)) {
                return $a['id'] === 0 ? 1 : -1;
            }

            return $b['despesas'] <=> $a['despesas'];
        });
        $totais = array('receitas' => array_sum(array_column($lista, 'receitas')), 'despesas' => array_sum(array_column($lista, 'despesas')));

        return array('periodo' => $p, 'centros' => $lista, 'totais' => self::comResultado($totais));
    }

    // ------------------------------------------------------------------
    // Gráfico do painel (D5)
    // ------------------------------------------------------------------

    /** Receitas e despesas realizadas por competência nos últimos $n meses (inclui o atual). */
    public function serieResultado($n = 6)
    {
        $fim = date('Y-m');
        $inicio = date('Y-m', strtotime(date('Y-m-01') . ' -' . ((int) $n - 1) . ' months'));
        $serie = array();
        foreach (self::meses($inicio, $fim) as $m) {
            $serie[$m] = array('mes' => $m, 'rotulo' => self::rotuloMes($m), 'receitas' => 0.0, 'despesas' => 0.0);
        }
        foreach ($this->model->dre($inicio, $fim) as $r) {
            $serie[$r['competencia']][$r['tipo'] === 'receita' ? 'receitas' : 'despesas'] += (float) $r['total'];
        }

        return array_values(array_map(array(__CLASS__, 'comResultado'), $serie));
    }

    // ------------------------------------------------------------------

    public static function comResultado(array $x)
    {
        $x['receitas'] = round($x['receitas'], 2);
        $x['despesas'] = round($x['despesas'], 2);
        $x['resultado'] = round($x['receitas'] - $x['despesas'], 2);
        $x['margem'] = $x['receitas'] > 0 ? round($x['resultado'] / $x['receitas'] * 100, 1) : null;

        return $x;
    }

    public static function arredondar(array $valores)
    {
        return array_map(function ($v) { return round($v, 2); }, $valores);
    }
}
