<?php

/**
 * Orçamento mensal por categoria (openspec/changes/financeiro-orcamento).
 *
 * O QUE ESTE TESTE PROTEGE (cenários da spec)
 *   - salvar o ano (12 meses), vazio remove, valor inválido não grava nada;
 *   - acompanhamento: estourado a 120%, atenção a partir de 80%, subcategoria soma no pai;
 *   - aviso de estouro ao lançar (realizado + previsto), sem bloquear;
 *   - contagem de estourados para o painel.
 *
 * Banco: migrations até a 090. Transação revertida; ano 2036, sem dados reais.
 *   docker exec desbloqueia-app-1 php tests/Unit/financeiro_orcamento.php
 */

require_once __DIR__ . '/_bootstrap.php';

use App\Services\FinanceiroGerencialService;
use App\Services\OrcamentoService;

$pdo = testes_conectar_banco();
try {
    $pdo->query('SELECT id FROM fin_orcamentos LIMIT 1');
} catch (Throwable $e) {
    echo "SKIP: precisa da migration 090.\n";
    exit(0);
}

$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});
$_SESSION = array();
$pdo->exec('DELETE FROM fin_orcamentos WHERE competencia LIKE "2036-%"');

$fin = new FinanceiroGerencialService();
$orc = new OrcamentoService();
$conta = $fin->salvarConta(array('nome' => 'Orç teste', 'tipo' => 'banco', 'saldo_inicial' => '0'))['id'];
$pai = $fin->salvarCategoria(array('nome' => 'Marketing teste', 'tipo' => 'despesa', 'grupo_dre' => 'despesas_operacionais', 'ativa' => '1'));
$paiId = $pai['id'];
$filhoId = $fin->salvarCategoria(array('nome' => 'Anúncios teste', 'tipo' => 'despesa', 'grupo_dre' => 'despesas_operacionais', 'parent_id' => $paiId, 'ativa' => '1'))['id'];
$outraId = $fin->salvarCategoria(array('nome' => 'Ferramentas teste', 'tipo' => 'despesa', 'grupo_dre' => 'despesas_operacionais', 'ativa' => '1'))['id'];

$lanca = function ($categoria, $valor, $situacao = 'realizado') use ($fin, $conta) {
    $r = $fin->salvarLancamento(array('tipo' => 'despesa', 'situacao' => $situacao, 'valor' => $valor, 'categoria_id' => $categoria, 'conta_id' => $conta, 'data_caixa' => '2036-03-10', 'competencia' => '2036-03'));
    if (empty($r['ok'])) {
        throw new RuntimeException(implode(' ', $r['errors']));
    }
};
$linha = function ($competencia, $id) use ($orc) {
    foreach ($orc->acompanhamento($competencia)['linhas'] as $l) {
        if ($l['id'] === $id) {
            return $l;
        }
    }

    return null;
};

describe('Salvar o ano');

it('repete o valor nos 12 meses (Scenario: Repetir o valor no ano)', function () use ($orc, $pdo, $paiId) {
    expect($orc->salvarAno(2036, array($paiId => array_fill(1, 12, '500,00')))['ok'])->toBeTrue();
    expect((int) $pdo->query('SELECT COUNT(*) FROM fin_orcamentos WHERE categoria_id = ' . $paiId . ' AND competencia LIKE "2036-%" AND valor = 500')->fetchColumn())->toBe(12);
});

it('valor vazio remove o mês', function () use ($orc, $pdo, $paiId) {
    expect($orc->salvarAno(2036, array($paiId => array(12 => '')))['ok'])->toBeTrue();
    expect((int) $pdo->query('SELECT COUNT(*) FROM fin_orcamentos WHERE categoria_id = ' . $paiId . ' AND competencia LIKE "2036-%"')->fetchColumn())->toBe(11);
});

it('valor inválido não grava nada (Scenario: Valor inválido)', function () use ($orc, $pdo, $outraId, $paiId) {
    $r = $orc->salvarAno(2036, array($outraId => array(1 => '200'), $paiId => array(1 => '-5')));
    expect($r['ok'])->toBe(false);
    expect($r['errors'][0])->toContain('Marketing teste');
    expect((int) $pdo->query('SELECT COUNT(*) FROM fin_orcamentos WHERE categoria_id = ' . $outraId)->fetchColumn())->toBe(0);
});

it('grade traz as categorias com os 12 meses', function () use ($orc, $paiId) {
    $g = $orc->grade(2036);
    $achou = null;
    foreach ($g['linhas'] as $l) {
        if ($l['id'] === $paiId) {
            $achou = $l;
        }
    }
    expect($achou['meses'][1])->toBe(500.0);
    expect($achou['meses'][12])->toBe(null);
    expect($achou['total'])->toBe(5500.0);
});

describe('Acompanhamento');

it('estourado a 120% (Scenario: Categoria estourada)', function () use ($orc, $lanca, $linha, $paiId) {
    $orc->salvarAno(2036, array($paiId => array(3 => '1.000,00')));
    $lanca($paiId, '1.200,00');
    $l = $linha('2036-03', $paiId);
    expect($l['situacao'])->toBe('estourado');
    expect($l['percentual'])->toBe(120.0);
    expect($orc->estouradosNoMes('2036-03'))->toBe(1);
});

it('subcategoria soma no pai (Scenario: Subcategoria soma no pai)', function () use ($lanca, $linha, $paiId, $filhoId) {
    $lanca($filhoId, '300,00');
    expect($linha('2036-03', $paiId)['realizado'])->toBe(1500.0);
});

it('atenção a partir de 80% e previsto como comprometido', function () use ($orc, $lanca, $linha, $outraId) {
    $orc->salvarAno(2036, array($outraId => array(3 => '100')));
    $lanca($outraId, '80,00');
    $l = $linha('2036-03', $outraId);
    expect($l['situacao'])->toBe('atencao');
    $lanca($outraId, '50,00', 'previsto');
    $l = $linha('2036-03', $outraId);
    expect($l['previsto'])->toBe(50.0);
    expect($l['pode_estourar'])->toBeTrue();
});

it('avisa ao lançar sem bloquear (Scenario: Aviso ao lançar)', function () use ($orc, $outraId, $paiId, $filhoId) {
    $aviso = $orc->avisoDeEstouro($outraId, '2036-03');
    expect($aviso)->toContain('Ferramentas teste');
    expect($aviso)->toContain('R$ 130,00 de R$ 100,00');
    expect($orc->avisoDeEstouro($filhoId, '2036-03'))->toContain('Marketing teste');
    expect($orc->avisoDeEstouro($outraId, '2036-04'))->toBe('');
});

it('receita usa meta', function () {
    expect(OrcamentoService::avaliar('receita', 1000, 1000, 0)['situacao'])->toBe('meta_atingida');
    expect(OrcamentoService::avaliar('receita', 1000, 999, 0)['situacao'])->toBe('abaixo_meta');
    expect(OrcamentoService::avaliar('despesa', 1000, 790, 0)['situacao'])->toBe('dentro');
});

exit(testes_resumo());
