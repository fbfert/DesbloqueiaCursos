<?php

/**
 * Relatórios gerenciais (openspec/changes/financeiro-relatorios).
 *
 * O QUE ESTE TESTE PROTEGE (cenários da spec)
 *   - DRE: grupos pelo grupo_dre, sinais e subtotais; previsto e transferência fora;
 *   - fluxo de caixa: vencida em aberto cai no mês atual; saldo final = inicial do mês seguinte;
 *   - resultado por curso (com "Sem curso") fecha com o resultado líquido da DRE;
 *   - período limitado a 12 meses; CSV da DRE; série de 6 meses do gráfico.
 *
 * Banco: migrations até a 087. Roda em transação revertida. Usa a competência 2036-03, sem dados reais.
 *   docker exec desbloqueia-app-1 php tests/Unit/financeiro_relatorios.php
 */

require_once __DIR__ . '/_bootstrap.php';

use App\Services\FinanceiroGerencialService;
use App\Services\RelatorioFinanceiroService;

$pdo = testes_conectar_banco();
try {
    $pdo->query('SELECT recorrencia_id FROM fin_lancamentos LIMIT 1');
    $cursoId = (int) $pdo->query('SELECT id FROM cursos_eventos ORDER BY id LIMIT 1')->fetchColumn();
    if ($cursoId <= 0) {
        throw new RuntimeException('sem curso');
    }
} catch (Throwable $e) {
    echo "SKIP: precisa da migration 087 e de um curso/evento.\n";
    exit(0);
}

$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});
$_SESSION = array();

$fin = new FinanceiroGerencialService();
$rel = new RelatorioFinanceiroService();
$contaA = $fin->salvarConta(array('nome' => 'Rel A', 'tipo' => 'banco', 'saldo_inicial' => '0'))['id'];
$contaB = $fin->salvarConta(array('nome' => 'Rel B', 'tipo' => 'banco', 'saldo_inicial' => '0'))['id'];

$cat = function ($chave) use ($pdo) {
    return (int) $pdo->query("SELECT id FROM fin_categorias WHERE chave_sistema = '" . $chave . "'")->fetchColumn();
};
$operacional = (int) $pdo->query("SELECT id FROM fin_categorias WHERE grupo_dre = 'despesas_operacionais' AND chave_sistema IS NULL ORDER BY id LIMIT 1")->fetchColumn();

$lanca = function (array $d) use ($fin, $contaA) {
    $r = $fin->salvarLancamento(array_merge(array('conta_id' => $contaA, 'data_caixa' => '2036-03-10', 'competencia' => '2036-03'), $d));
    if (empty($r['ok'])) {
        throw new RuntimeException(implode(' ', $r['errors']));
    }

    return $r['id'];
};
$lanca(array('tipo' => 'receita', 'valor' => '1.000,00', 'categoria_id' => $cat('venda_cursos'), 'curso_evento_id' => $cursoId));
$lanca(array('tipo' => 'despesa', 'valor' => '100,00', 'categoria_id' => $cat('estornos'), 'curso_evento_id' => $cursoId));
$lanca(array('tipo' => 'despesa', 'valor' => '30,00', 'categoria_id' => $cat('taxas_meio'), 'curso_evento_id' => $cursoId));
$lanca(array('tipo' => 'despesa', 'valor' => '200,00', 'categoria_id' => $operacional));
$lanca(array('tipo' => 'despesa', 'valor' => '10,00', 'categoria_id' => $cat('juros_pagos')));
$lanca(array('tipo' => 'transferencia', 'valor' => '500,00', 'conta_destino_id' => $contaB));
$lanca(array('situacao' => 'previsto', 'tipo' => 'despesa', 'valor' => '999,00', 'categoria_id' => $operacional));

describe('DRE');

$dre = $rel->dre('2036-03', '2036-03');

it('monta os subtotais (Scenario: Subtotais)', function () use ($dre) {
    $s = $dre['subtotais'];
    expect($s['receita_liquida']['total'])->toBe(900.0);
    expect($s['lucro_bruto']['total'])->toBe(870.0);
    expect($s['resultado_operacional']['total'])->toBe(670.0);
    expect($s['antes_impostos']['total'])->toBe(660.0);
    expect($s['resultado_liquido']['total'])->toBe(660.0);
    expect($dre['margem_total'])->toBe(66.0);
});

it('deixa previsto e transferência fora (Scenario: Previsto fora da DRE)', function () use ($dre) {
    foreach ($dre['linhas'] as $l) {
        if ($l['chave'] === 'despesas_operacionais') {
            expect($l['total'])->toBe(-200.0);
        }
    }
});

it('abre o grupo por categoria', function () use ($dre) {
    foreach ($dre['linhas'] as $l) {
        if ($l['chave'] === 'receita_bruta') {
            expect(count($l['categorias']))->toBe(1);
            expect($l['categorias'][0]['valores']['2036-03'])->toBe(1000.0);
        }
    }
});

it('limita o período a 12 meses e gera o CSV', function () use ($rel) {
    $d = $rel->dre('2035-01', '2036-03');
    expect(count($d['meses']))->toBe(12);
    expect($d['periodo']['ajustado'])->toBeTrue();
    $csv = implode('', iterator_to_array($rel->dreCsv($rel->dre('2036-03', '2036-03')), false));
    expect(substr($csv, 0, 3))->toBe("\xEF\xBB\xBF");
    expect($csv)->toContain('RESULTADO LÍQUIDO;;660,00;660,00');
    expect($csv)->toContain('Margem líquida;;66,0%');
});

describe('Resultado por curso e centro');

it('total por curso fecha com a DRE (Scenario: Total fecha com a DRE)', function () use ($rel, $dre, $cursoId) {
    $r = $rel->resultadoPorCurso('2036-03', '2036-03');
    expect($r['totais']['resultado'])->toBe($dre['subtotais']['resultado_liquido']['total']);
    $curso = null;
    $sem = null;
    foreach ($r['cursos'] as $c) {
        if ($c['id'] === $cursoId) {
            $curso = $c;
        }
        if ($c['id'] === 0) {
            $sem = $c;
        }
    }
    expect($curso['resultado'])->toBe(870.0);
    expect($sem['despesas'])->toBe(210.0);
    expect(end($r['cursos'])['id'])->toBe(0);
});

it('centro de custo também fecha', function () use ($rel) {
    expect($rel->resultadoPorCentro('2036-03', '2036-03')['totais']['resultado'])->toBe(660.0);
});

describe('Fluxo de caixa');

it('vencida em aberto entra no mês atual (Scenario: Conta vencida no mês atual)', function () use ($fin, $rel, $contaA, $operacional) {
    $mesPassado = date('Y-m', strtotime(date('Y-m-01') . ' -1 month'));
    $antes = $rel->fluxoCaixa($mesPassado, date('Y-m'));
    $fin->salvarLancamento(array('situacao' => 'previsto', 'tipo' => 'despesa', 'valor' => '123,45', 'data_caixa' => $mesPassado . '-15', 'conta_id' => $contaA, 'categoria_id' => $operacional));
    $depois = $rel->fluxoCaixa($mesPassado, date('Y-m'));
    expect(round($depois['linhas'][1]['saidas_previstas'] - $antes['linhas'][1]['saidas_previstas'], 2))->toBe(123.45);
    expect($depois['linhas'][0]['saidas_previstas'])->toBe(0.0);
});

it('encadeia os saldos (Scenario: Encadeamento dos saldos)', function () use ($rel) {
    $f = $rel->fluxoCaixa('2036-01', '2036-05');
    expect(count($f['linhas']))->toBe(5);
    for ($i = 1; $i < 5; $i++) {
        expect($f['linhas'][$i]['saldo_inicial'])->toBe($f['linhas'][$i - 1]['saldo_final']);
    }
    $marco = $f['linhas'][2];
    expect($marco['entradas_realizadas'])->toBe(1000.0);
    expect($marco['saidas_realizadas'])->toBe(340.0);
});

describe('Gráfico');

it('série tem 6 meses terminando no atual', function () use ($rel) {
    $s = $rel->serieResultado(6);
    expect(count($s))->toBe(6);
    expect($s[5]['mes'])->toBe(date('Y-m'));
    expect(array_key_exists('resultado', $s[0]))->toBeTrue();
});

exit(testes_resumo());
