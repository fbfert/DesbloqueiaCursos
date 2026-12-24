<?php

/**
 * Lançamentos manuais e protegidos (openspec/changes/financeiro-gerencial-base).
 *
 * O QUE ESTE TESTE PROTEGE
 *   - despesa registrada aparece na lista e diminui o saldo da conta;
 *   - categoria de tipo incompatível é recusada com explicação;
 *   - transferência move saldo entre contas sem mudar o resultado;
 *   - saldo = saldo inicial + receitas − despesas (cenário "Saldo calculado");
 *   - exclusão exige justificativa e passa pela lixeira;
 *   - lançamento automático não muda valor/data/conta nem é excluído, só reclassifica;
 *   - filtro por curso e totais por competência e por categoria.
 *
 * Banco: migrations até a 085. Roda em transação revertida.
 *   docker exec desbloqueia-app-1 php tests/Unit/financeiro_lancamentos.php
 */

require_once __DIR__ . '/_bootstrap.php';

use App\Services\FinanceiroGerencialService;

$pdo = testes_conectar_banco();
try {
    $pdo->query('SELECT 1 FROM fin_lancamentos LIMIT 1');
    $cursoId = (int) $pdo->query('SELECT id FROM cursos_eventos ORDER BY id LIMIT 1')->fetchColumn();
    if ($cursoId <= 0) {
        throw new RuntimeException('sem curso');
    }
} catch (Throwable $e) {
    echo "SKIP: precisa da migration 085 e de ao menos um curso/evento no banco.\n";
    exit(0);
}

$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});
$_SESSION = array();

$svc = new FinanceiroGerencialService();

function lanc_saldo(FinanceiroGerencialService $svc, $contaId)
{
    foreach ($svc->listarContas() as $c) {
        if ((int) $c['id'] === (int) $contaId) {
            return $c['saldo_atual'];
        }
    }

    return null;
}

function lanc_cat(PDO $pdo, $where)
{
    return (int) $pdo->query('SELECT id FROM fin_categorias WHERE ' . $where . ' LIMIT 1')->fetchColumn();
}

$banco = $svc->salvarConta(array('nome' => 'Banco Teste', 'tipo' => 'banco', 'saldo_inicial' => '1000'))['id'];
$gateway = $svc->salvarConta(array('nome' => 'Gateway Teste', 'tipo' => 'gateway', 'saldo_inicial' => '0'))['id'];
$hospedagem = lanc_cat($pdo, "nome = 'Hospedagem e software'");
$outrasReceitas = lanc_cat($pdo, "nome = 'Outras receitas'");
$pedagogico = (int) $pdo->query("SELECT id FROM fin_centros_custo WHERE nome = 'Pedagógico'")->fetchColumn();

describe('Saldo e despesa');

it('saldo calculado: 1.000 + 500 − 200 = 1.300', function () use ($svc, $banco, $outrasReceitas, $hospedagem) {
    expect($svc->salvarLancamento(array('tipo' => 'receita', 'data_caixa' => '2031-10-02', 'valor' => '500,00', 'conta_id' => $banco, 'categoria_id' => $outrasReceitas), null, 1)['ok'])->toBeTrue();
    expect($svc->salvarLancamento(array('tipo' => 'despesa', 'data_caixa' => '2031-10-03', 'valor' => '200,00', 'conta_id' => $banco, 'categoria_id' => $hospedagem), null, 1)['ok'])->toBeTrue();
    expect(lanc_saldo($svc, $banco))->toBe(1300.0);
});

it('despesa de R$ 89,90 aparece na lista e diminui o saldo', function () use ($svc, $banco, $hospedagem) {
    $r = $svc->salvarLancamento(array('tipo' => 'despesa', 'data_caixa' => '2031-10-05', 'valor' => '89,90', 'conta_id' => $banco, 'categoria_id' => $hospedagem, 'descricao' => 'Servidor'), null, 1);
    expect($r['ok'])->toBeTrue();
    expect(lanc_saldo($svc, $banco))->toBe(1210.1);
    $painel = $svc->painelLancamentos(array('data_inicio' => '2031-10-01', 'data_fim' => '2031-10-31', 'conta_id' => $banco));
    $ids = array_map(function ($l) { return (int) $l['id']; }, $painel['lancamentos']);
    expect(in_array((int) $r['id'], $ids, true))->toBeTrue();
});

it('a competência padrão é o mês da data de caixa', function () use ($svc, $pdo, $banco, $hospedagem) {
    $r = $svc->salvarLancamento(array('tipo' => 'despesa', 'data_caixa' => '2031-09-30', 'valor' => '1', 'conta_id' => $banco, 'categoria_id' => $hospedagem));
    expect($svc->buscarLancamento($r['id'])['competencia'])->toBe('2031-09');
});

describe('Validações');

it('despesa numa categoria de receita é recusada com o motivo', function () use ($svc, $banco, $outrasReceitas) {
    $r = $svc->salvarLancamento(array('tipo' => 'despesa', 'data_caixa' => '2031-10-05', 'valor' => '10', 'conta_id' => $banco, 'categoria_id' => $outrasReceitas));
    expect($r['ok'])->toBeFalse();
    expect($r['errors'][0])->toContain('é de receita');
});

it('valor zero, data inválida e competência inválida são recusados', function () use ($svc, $banco, $hospedagem) {
    $r = $svc->salvarLancamento(array('tipo' => 'despesa', 'data_caixa' => '2031-02-30', 'competencia' => '2031-13', 'valor' => '0', 'conta_id' => $banco, 'categoria_id' => $hospedagem));
    expect($r['ok'])->toBeFalse();
    expect(count($r['errors']))->toBe(3);
});

describe('Transferência');

it('R$ 2.000,00 do gateway para o banco move saldo e não muda o resultado', function () use ($svc, $banco, $gateway) {
    $antes = $svc->painelLancamentos(array('data_inicio' => '2031-10-01', 'data_fim' => '2031-10-31'))['totais'];
    $saldoBanco = lanc_saldo($svc, $banco);
    $saldoGateway = lanc_saldo($svc, $gateway);
    $r = $svc->salvarLancamento(array('tipo' => 'transferencia', 'data_caixa' => '2031-10-10', 'valor' => '2.000,00', 'conta_id' => $gateway, 'conta_destino_id' => $banco, 'categoria_id' => 99999));
    expect($r['ok'])->toBeTrue();
    expect($svc->buscarLancamento($r['id'])['categoria_id'])->toBeNull();
    expect(lanc_saldo($svc, $banco))->toBe(round($saldoBanco + 2000, 2));
    expect(lanc_saldo($svc, $gateway))->toBe(round($saldoGateway - 2000, 2));
    $depois = $svc->painelLancamentos(array('data_inicio' => '2031-10-01', 'data_fim' => '2031-10-31'))['totais'];
    expect($depois['resultado'])->toBe($antes['resultado']);
});

it('transferência para a mesma conta é recusada', function () use ($svc, $banco) {
    $r = $svc->salvarLancamento(array('tipo' => 'transferencia', 'data_caixa' => '2031-10-10', 'valor' => '1', 'conta_id' => $banco, 'conta_destino_id' => $banco));
    expect($r['ok'])->toBeFalse();
});

describe('Edição e exclusão de lançamento manual');

it('edição gera auditoria; exclusão sem justificativa é recusada; com justificativa vai para a lixeira', function () use ($svc, $pdo, $banco, $hospedagem) {
    $id = $svc->salvarLancamento(array('tipo' => 'despesa', 'data_caixa' => '2031-10-06', 'valor' => '50', 'conta_id' => $banco, 'categoria_id' => $hospedagem), null, 1)['id'];
    expect($svc->salvarLancamento(array('id' => $id, 'tipo' => 'despesa', 'data_caixa' => '2031-10-06', 'valor' => '55', 'conta_id' => $banco, 'categoria_id' => $hospedagem), null, 1)['ok'])->toBeTrue();
    expect((float) $svc->buscarLancamento($id)['valor'])->toBe(55.0);
    expect((int) $pdo->query("SELECT COUNT(*) FROM auditoria_logs WHERE acao = 'financeiro.lancamento.atualizado' AND entidade_id = $id")->fetchColumn())->toBe(1);

    expect($svc->excluirLancamento($id, '  ')['ok'])->toBeFalse();
    expect($svc->buscarLancamento($id) !== null)->toBeTrue();
    expect($svc->excluirLancamento($id, 'lançado em duplicidade', 1)['ok'])->toBeTrue();
    expect($svc->buscarLancamento($id))->toBeNull();
    expect((int) $pdo->query("SELECT COUNT(*) FROM lixeira WHERE entidade_tipo = 'fin_lancamento' AND entidade_id = $id")->fetchColumn())->toBe(1);
});

describe('Lançamento automático protegido');

$automatico = null;
it('não muda o valor de uma receita de venda', function () use ($svc, $pdo, $banco, &$automatico) {
    $cat = (int) $pdo->query("SELECT id FROM fin_categorias WHERE chave_sistema = 'venda_cursos'")->fetchColumn();
    $pdo->prepare("INSERT INTO fin_lancamentos (tipo, data_caixa, competencia, valor, conta_id, categoria_id, origem, chave_idempotencia, created_at)
                   VALUES ('receita', '2031-10-07', '2031-10', 300, :c, :cat, 'venda', 'teste:auto:1', NOW())")->execute(array('c' => $banco, 'cat' => $cat));
    $automatico = (int) $pdo->lastInsertId();
    $r = $svc->salvarLancamento(array('id' => $automatico, 'valor' => '250', 'categoria_id' => $cat));
    expect($r['ok'])->toBeFalse();
    expect((float) $svc->buscarLancamento($automatico)['valor'])->toBe(300.0);
});

it('permite trocar categoria e centro de custo, com auditoria', function () use ($svc, $pdo, &$automatico, $pedagogico) {
    $eventos = (int) $pdo->query("SELECT id FROM fin_categorias WHERE chave_sistema = 'venda_eventos'")->fetchColumn();
    $r = $svc->salvarLancamento(array('id' => $automatico, 'valor' => '300,00', 'categoria_id' => $eventos, 'centro_custo_id' => $pedagogico));
    expect($r['ok'])->toBeTrue();
    $l = $svc->buscarLancamento($automatico);
    expect((int) $l['categoria_id'])->toBe($eventos);
    expect((int) $l['centro_custo_id'])->toBe($pedagogico);
    expect((int) $pdo->query("SELECT COUNT(*) FROM auditoria_logs WHERE acao = 'financeiro.lancamento.reclassificado' AND entidade_id = $automatico")->fetchColumn())->toBe(1);
});

it('não reclassifica para categoria de despesa', function () use ($svc, &$automatico, $hospedagem) {
    expect($svc->salvarLancamento(array('id' => $automatico, 'categoria_id' => $hospedagem))['ok'])->toBeFalse();
});

it('não pode ser excluído', function () use ($svc, &$automatico) {
    expect($svc->excluirLancamento($automatico, 'teste')['ok'])->toBeFalse();
});

describe('Filtros e totais');

it('despesa do centro Pedagógico ligada ao curso aparece no filtro do curso', function () use ($svc, $banco, $hospedagem, $pedagogico, $cursoId) {
    $id = $svc->salvarLancamento(array('tipo' => 'despesa', 'data_caixa' => '2031-10-08', 'valor' => '40', 'conta_id' => $banco, 'categoria_id' => $hospedagem, 'centro_custo_id' => $pedagogico, 'curso_evento_id' => $cursoId))['id'];
    $painel = $svc->painelLancamentos(array('data_inicio' => '2031-10-01', 'data_fim' => '2031-10-31', 'curso_evento_id' => $cursoId));
    $ids = array_map(function ($l) { return (int) $l['id']; }, $painel['lancamentos']);
    expect($ids)->toBe(array($id));
});

it('competência mostra receitas, despesas, resultado e soma por categoria', function () use ($svc) {
    $painel = $svc->painelLancamentos(array('periodo_por' => 'competencia', 'competencia_inicio' => '2031-10', 'conta_id' => 0));
    $t = $painel['totais'];
    expect($t['receitas'])->toBe(800.0);
    expect($t['despesas'])->toBe(329.9);
    expect($t['resultado'])->toBe(470.1);
    $soma = 0;
    foreach ($painel['por_categoria'] as $c) {
        $soma += ($c['tipo'] === 'receita' ? 1 : -1) * (float) $c['total'];
    }
    expect(round($soma, 2))->toBe(470.1);
});

it('filtro por categoria de primeiro nível inclui as subcategorias', function () use ($svc, $pdo) {
    $tecnologia = (int) $pdo->query("SELECT id FROM fin_categorias WHERE nome = 'Tecnologia' AND parent_id IS NULL")->fetchColumn();
    $painel = $svc->painelLancamentos(array('periodo_por' => 'competencia', 'competencia_inicio' => '2031-10', 'categoria_id' => $tecnologia));
    expect($painel['totais']['despesas'])->toBe(329.9);
});

describe('Exportação para o contador');

it('CSV da competência traz BOM, ";", código contábil e resumo', function () use ($svc, $pdo, $hospedagem) {
    $pdo->exec("UPDATE fin_categorias SET codigo_contabil = '4.2.03.001' WHERE id = $hospedagem");
    $r = $svc->exportarContador('competencia', '2031-10');
    expect($r['ok'])->toBeTrue();
    $csv = implode('', iterator_to_array($r['linhas'], false));
    expect(substr($csv, 0, 3))->toBe("\xEF\xBB\xBF");
    expect($csv)->toContain('4.2.03.001');
    expect($csv)->toContain('-89,90');
    expect($csv)->toContain('Resumo por categoria');
    expect($csv)->toContain('Resultado;;;;470,10');
    expect($svc->exportarContador('competencia', '2031-1')['ok'])->toBeFalse();
});

exit(testes_resumo());
