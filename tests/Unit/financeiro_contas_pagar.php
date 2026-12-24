<?php

/**
 * Contas a pagar e a receber (openspec/changes/financeiro-contas-pagar-receber).
 *
 * O QUE ESTE TESTE PROTEGE (cenários da spec)
 *   - previsto fora do saldo e da exportação; parcelas que fecham o total com vencimento no fim do mês;
 *   - baixa parcial com juros (lançamento separado na categoria do sistema), quitação com desconto,
 *     valor acima do aberto recusado, desfazer baixa (lixeira + valor volta);
 *   - baixa protegida na tela de lançamentos; obrigação com baixa não muda valor nem é excluída;
 *   - recorrência sem duplicidade, edição atualiza o futuro, desativação cancela;
 *   - alerta de vencidas.
 *
 * Banco: migrations até a 087. Roda em transação revertida.
 *   docker exec desbloqueia-app-1 php tests/Unit/financeiro_contas_pagar.php
 */

require_once __DIR__ . '/_bootstrap.php';

use App\Services\ContasPagarReceberService;
use App\Services\FinanceiroGerencialService;

$pdo = testes_conectar_banco();
try {
    $pdo->query('SELECT recorrencia_id FROM fin_lancamentos LIMIT 1');
    $pdo->query('SELECT 1 FROM fin_recorrencias LIMIT 1');
} catch (Throwable $e) {
    echo "SKIP: precisa da migration 087.\n";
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
$cp = new ContasPagarReceberService();

$contaId = $fin->salvarConta(array('nome' => 'Conta CP', 'tipo' => 'banco', 'saldo_inicial' => '1.000,00'))['id'];
$aluguel = (int) $pdo->query("SELECT id FROM fin_categorias WHERE tipo = 'despesa' AND chave_sistema IS NULL AND parent_id IS NOT NULL ORDER BY id LIMIT 1")->fetchColumn();
$jurosCat = (int) $pdo->query("SELECT id FROM fin_categorias WHERE chave_sistema = 'juros_pagos'")->fetchColumn();
$receitaCat = (int) $pdo->query("SELECT id FROM fin_categorias WHERE tipo = 'receita' AND chave_sistema IS NULL ORDER BY id LIMIT 1")->fetchColumn();

function cp_saldo(FinanceiroGerencialService $fin, $contaId)
{
    foreach ($fin->listarContas(false) as $c) {
        if ((int) $c['id'] === (int) $contaId) {
            return round((float) $c['saldo_atual'], 2);
        }
    }

    return null;
}

function cp_previsto(FinanceiroGerencialService $fin, array $extra)
{
    global $contaId, $aluguel;

    return $fin->salvarLancamento(array_merge(array(
        'situacao' => 'previsto', 'tipo' => 'despesa', 'valor' => '500,00', 'data_caixa' => date('Y-m-d', strtotime('+10 days')),
        'conta_id' => $contaId, 'categoria_id' => $aluguel, 'descricao' => 'Conta teste',
    ), $extra));
}

describe('Previsto');

it('não mexe no saldo e aparece em aberto (Scenario: Previsto fora do saldo)', function () use ($fin, $cp, $contaId) {
    $r = cp_previsto($fin, array('valor' => '300,00', 'descricao' => 'Fora do saldo'));
    expect($r['ok'])->toBeTrue();
    expect(cp_saldo($fin, $contaId))->toBe(1000.0);
    $l = $fin->buscarLancamento($r['id']);
    expect($l['status'])->toBe('previsto');
    expect((float) $l['valor_original'])->toBe(300.0);
    $p = $cp->painelAgenda(array('tipo' => 'despesa', 'busca' => 'Fora do saldo'));
    expect(count($p['itens']))->toBe(1);
    $painel = $fin->painelLancamentos(array('conta_id' => $contaId, 'data_inicio' => date('Y-m-01'), 'data_fim' => date('Y-m-t', strtotime('+1 month'))));
    expect($painel['totais']['quantidade'])->toBe(0);
});

it('recusa transferência prevista', function () use ($fin, $contaId) {
    $r = $fin->salvarLancamento(array('situacao' => 'previsto', 'tipo' => 'transferencia', 'valor' => '10', 'data_caixa' => date('Y-m-d'), 'conta_id' => $contaId, 'conta_destino_id' => 1));
    expect($r['ok'])->toBeFalse();
    expect(implode(' ', $r['errors']))->toContain('não pode ficar prevista');
});

it('divide em 3 parcelas com vencimento no fim do mês (Scenario: Três parcelas)', function () use ($fin, $pdo) {
    $r = cp_previsto($fin, array('valor' => '100,00', 'data_caixa' => '2031-01-31', 'parcelas' => 3, 'descricao' => 'Notebook'));
    expect($r['ok'])->toBeTrue();
    expect(count($r['ids']))->toBe(3);
    $st = $pdo->prepare('SELECT valor, data_caixa, parcela_numero, parcela_total, competencia, descricao FROM fin_lancamentos WHERE id IN (' . implode(',', $r['ids']) . ') ORDER BY parcela_numero');
    $st->execute();
    $rows = $st->fetchAll();
    expect(array_map(function ($x) { return $x['valor']; }, $rows))->toBe(array('33.33', '33.33', '33.34'));
    expect(array_map(function ($x) { return $x['data_caixa']; }, $rows))->toBe(array('2031-01-31', '2031-02-28', '2031-03-31'));
    expect($rows[2]['competencia'])->toBe('2031-01');
    expect($rows[1]['descricao'])->toBe('Notebook (parcela 2/3)');
});

it('limita a 60 parcelas', function () use ($fin) {
    expect(cp_previsto($fin, array('parcelas' => 61))['ok'])->toBeFalse();
});

describe('Baixa');

$p500 = cp_previsto($fin, array('valor' => '500,00', 'descricao' => 'Gráfica'));

it('baixa parcial com juros (Scenario: Baixa parcial com juros)', function () use ($fin, $cp, $p500, $contaId, $aluguel, $jurosCat, $pdo) {
    $r = $cp->baixar($p500['id'], array('data_pagamento' => date('Y-m-d'), 'conta_id' => $contaId, 'valor' => '200,00', 'juros' => '5,00'));
    expect($r['ok'])->toBeTrue();
    $baixa = $fin->buscarLancamento($r['baixa_id']);
    expect($baixa['status'])->toBe('realizado');
    expect((float) $baixa['valor'])->toBe(200.0);
    expect((int) $baixa['categoria_id'])->toBe($aluguel);
    expect($baixa['origem'])->toBe('baixa');
    $st = $pdo->prepare('SELECT valor, categoria_id FROM fin_lancamentos WHERE origem_tipo = "baixa_juros" AND origem_id = :id AND deleted_at IS NULL');
    $st->execute(array('id' => $r['baixa_id']));
    $j = $st->fetch();
    expect((float) $j['valor'])->toBe(5.0);
    expect((int) $j['categoria_id'])->toBe($jurosCat);
    $p = $fin->buscarLancamento($p500['id']);
    expect($p['status'])->toBe('previsto');
    expect((float) $p['valor'])->toBe(300.0);
    expect(cp_saldo($fin, $contaId))->toBe(795.0);
});

it('recusa valor acima do aberto (Scenario: Valor acima do aberto)', function () use ($cp, $p500, $contaId) {
    $r = $cp->baixar($p500['id'], array('data_pagamento' => date('Y-m-d'), 'conta_id' => $contaId, 'valor' => '300,01'));
    expect($r['ok'])->toBeFalse();
    expect($r['errors'][0])->toContain('maior que o valor em aberto');
});

it('obrigação com baixa não muda de valor nem é excluída', function () use ($fin, $p500, $contaId, $aluguel) {
    $r = $fin->salvarLancamento(array('id' => $p500['id'], 'tipo' => 'despesa', 'valor' => '250,00', 'data_caixa' => date('Y-m-d', strtotime('+20 days')), 'conta_id' => $contaId, 'categoria_id' => $aluguel));
    expect($r['ok'])->toBeFalse();
    $ok = $fin->salvarLancamento(array('id' => $p500['id'], 'tipo' => 'despesa', 'valor' => '300,00', 'data_caixa' => date('Y-m-d', strtotime('+20 days')), 'conta_id' => $contaId, 'categoria_id' => $aluguel, 'descricao' => 'Gráfica (renegociada)'));
    expect($ok['ok'])->toBeTrue();
    expect($fin->excluirLancamento($p500['id'], 'x')['ok'])->toBeFalse();
});

it('baixa não pode ser editada nem excluída pela tela de lançamentos', function () use ($fin, $p500, $pdo) {
    $baixaId = (int) $pdo->query('SELECT id FROM fin_lancamentos WHERE origem_tipo = "baixa" AND origem_id = ' . (int) $p500['id'])->fetchColumn();
    $r = $fin->excluirLancamento($baixaId, 'x');
    expect($r['ok'])->toBeFalse();
    expect($r['message'])->toContain('Desfazer baixa');
});

$p300 = cp_previsto($fin, array('valor' => '300,00', 'descricao' => 'Contador'));

it('quita com desconto (Scenario: Quitação com desconto)', function () use ($fin, $cp, $p300, $contaId) {
    $r = $cp->baixar($p300['id'], array('data_pagamento' => date('Y-m-d'), 'conta_id' => $contaId, 'valor' => '300,00', 'desconto' => '30,00'));
    expect($r['ok'])->toBeTrue();
    expect((float) $fin->buscarLancamento($r['baixa_id'])['valor'])->toBe(270.0);
    expect($fin->buscarLancamento($p300['id'])['status'])->toBe('quitado');
    expect($cp->baixar($p300['id'], array('data_pagamento' => date('Y-m-d'), 'conta_id' => $contaId, 'valor' => '1'))['ok'])->toBeFalse();
});

it('desfaz a baixa: lixeira e valor de volta (Scenario: Desfazer baixa)', function () use ($fin, $cp, $p500, $contaId, $pdo) {
    $baixaId = (int) $pdo->query('SELECT id FROM fin_lancamentos WHERE origem_tipo = "baixa" AND deleted_at IS NULL AND origem_id = ' . (int) $p500['id'])->fetchColumn();
    expect($cp->desfazerBaixa($baixaId, '')['ok'])->toBeFalse();
    $r = $cp->desfazerBaixa($baixaId, 'paguei a conta errada');
    expect($r['ok'])->toBeTrue();
    $p = $fin->buscarLancamento($p500['id']);
    expect((float) $p['valor'])->toBe(500.0);
    expect($p['status'])->toBe('previsto');
    $n = (int) $pdo->query("SELECT COUNT(*) FROM lixeira WHERE entidade_tipo = 'fin_lancamento' AND justificativa = 'paguei a conta errada'")->fetchColumn();
    expect($n)->toBe(2);
    expect(cp_saldo($fin, $contaId))->toBe(730.0);
});

it('cancela o que está em aberto com justificativa', function () use ($fin, $cp, $p500) {
    expect($cp->cancelar($p500['id'], '')['ok'])->toBeFalse();
    expect($cp->cancelar($p500['id'], 'serviço não prestado')['ok'])->toBeTrue();
    expect($fin->buscarLancamento($p500['id'])['status'])->toBe('cancelado');
});

describe('Recorrência');

$rec = $cp->salvarRecorrencia(array(
    'tipo' => 'despesa', 'descricao' => 'Aluguel da sala', 'valor' => '1.200,00', 'conta_id' => $contaId,
    'categoria_id' => $aluguel, 'dia_vencimento' => 10, 'inicio' => date('Y-m'), 'ativa' => 1,
));

it('gera três meses sem duplicar (Scenario: Geração sem duplicidade)', function () use ($cp, $rec, $pdo) {
    expect($rec['ok'])->toBeTrue();
    $cp->painelAgenda(array());
    $cp->painelAgenda(array());
    $rows = $pdo->query('SELECT competencia, valor, data_caixa, status FROM fin_lancamentos WHERE recorrencia_id = ' . (int) $rec['id'] . ' ORDER BY competencia')->fetchAll();
    expect(count($rows))->toBe(3);
    expect($rows[0]['competencia'])->toBe(date('Y-m'));
    expect($rows[0]['data_caixa'])->toBe(date('Y-m') . '-10');
    expect($rows[2]['status'])->toBe('previsto');
});

it('edição atualiza o futuro em aberto e preserva o baixado (Scenario: Edição atualiza o futuro)', function () use ($cp, $rec, $contaId, $aluguel, $pdo) {
    $ids = $pdo->query('SELECT id FROM fin_lancamentos WHERE recorrencia_id = ' . (int) $rec['id'] . ' ORDER BY competencia')->fetchAll(PDO::FETCH_COLUMN);
    $baixa = $cp->baixar($ids[2], array('data_pagamento' => date('Y-m-d'), 'conta_id' => $contaId, 'valor' => '1.200,00'));
    expect($baixa['ok'])->toBeTrue();

    $r = $cp->salvarRecorrencia(array('id' => $rec['id'], 'tipo' => 'despesa', 'descricao' => 'Aluguel da sala', 'valor' => '1.300,00', 'conta_id' => $contaId,
        'categoria_id' => $aluguel, 'dia_vencimento' => 10, 'inicio' => date('Y-m'), 'ativa' => 1));
    expect($r['ok'])->toBeTrue();
    $mes2 = $pdo->query('SELECT valor FROM fin_lancamentos WHERE id = ' . (int) $ids[1])->fetchColumn();
    expect($mes2)->toBe('1300.00');
    $quitada = $pdo->query('SELECT valor_original, status FROM fin_lancamentos WHERE id = ' . (int) $ids[2])->fetch();
    expect($quitada['valor_original'])->toBe('1200.00');
    expect($quitada['status'])->toBe('quitado');
    expect($cp->excluirRecorrencia($rec['id'], 'x')['ok'])->toBeFalse();
});

it('desativar cancela as futuras em aberto', function () use ($cp, $rec, $contaId, $aluguel, $pdo) {
    $r = $cp->salvarRecorrencia(array('id' => $rec['id'], 'tipo' => 'despesa', 'descricao' => 'Aluguel da sala', 'valor' => '1.300,00', 'conta_id' => $contaId,
        'categoria_id' => $aluguel, 'dia_vencimento' => 10, 'inicio' => date('Y-m'), 'ativa' => 0));
    expect($r['ok'])->toBeTrue();
    $abertas = (int) $pdo->query('SELECT COUNT(*) FROM fin_lancamentos WHERE status = "previsto" AND data_caixa >= CURDATE() AND recorrencia_id = ' . (int) $rec['id'])->fetchColumn();
    expect($abertas)->toBe(0);
    $cp->gerarRecorrencias();
    expect((int) $pdo->query('SELECT COUNT(*) FROM fin_lancamentos WHERE recorrencia_id = ' . (int) $rec['id'])->fetchColumn())->toBe(3);
});

it('recusa categoria de tipo diferente', function () use ($cp, $contaId, $receitaCat) {
    $r = $cp->salvarRecorrencia(array('tipo' => 'despesa', 'descricao' => 'X', 'valor' => '10', 'conta_id' => $contaId, 'categoria_id' => $receitaCat, 'dia_vencimento' => 5, 'inicio' => date('Y-m'), 'ativa' => 1));
    expect($r['ok'])->toBeFalse();
});

describe('Alerta');

it('mostra a conta vencida ontem (Scenario: Conta vencida no painel)', function () use ($fin, $cp) {
    $antes = $cp->alertas();
    cp_previsto($fin, array('valor' => '77,00', 'data_caixa' => date('Y-m-d', strtotime('-1 day')), 'descricao' => 'Vencida'));
    $depois = $cp->alertas();
    expect($depois['despesa']['vencidas']['quantidade'] - $antes['despesa']['vencidas']['quantidade'])->toBe(1);
    expect(round($depois['despesa']['vencidas']['total'] - $antes['despesa']['vencidas']['total'], 2))->toBe(77.0);
});

it('CSV do contador ignora previstos', function () use ($fin) {
    $csv = implode('', iterator_to_array($fin->exportarContador('caixa', date('Y-m', strtotime('-1 day')))['linhas'], false));
    expect(strpos($csv, ';Vencida;') === false && strpos($csv, 'Vencida') === false)->toBeTrue();
});

exit(testes_resumo());
