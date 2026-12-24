<?php

/**
 * Cadastros do financeiro gerencial (openspec/changes/financeiro-gerencial-base).
 *
 * O QUE ESTE TESTE PROTEGE
 *   - conta: validação, saldo inicial em formato brasileiro, conta com lançamento só arquiva;
 *   - plano de contas: dois níveis, filho do mesmo tipo do pai, categoria do sistema não desativa
 *     nem exclui, plano padrão da migration presente;
 *   - taxa: vigência única por meio e data, taxa vigente pela data;
 *   - toda alteração gera auditoria.
 *
 * Banco: migrations até a 085. Roda em transação revertida.
 *   docker exec desbloqueia-app-1 php tests/Unit/financeiro_cadastros.php
 */

require_once __DIR__ . '/_bootstrap.php';

use App\Models\FinTaxaMeio;
use App\Services\FinanceiroGerencialService;

$pdo = testes_conectar_banco();
try {
    $pdo->query('SELECT 1 FROM fin_lancamentos LIMIT 1');
} catch (Throwable $e) {
    echo "SKIP: precisa da migration 085.\n";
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

function fin_auditorias(PDO $pdo, $acao)
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM auditoria_logs WHERE acao = :a');
    $st->execute(array('a' => $acao));

    return (int) $st->fetchColumn();
}

describe('Plano padrão da migration');

it('tem as categorias do sistema com o tipo e o grupo da DRE certos', function () use ($pdo) {
    $esperado = array(
        'venda_cursos' => array('receita', 'receita_bruta'),
        'venda_eventos' => array('receita', 'receita_bruta'),
        'estornos' => array('despesa', 'deducoes'),
        'taxas_meio' => array('despesa', 'custos_diretos'),
        'repasse_professores' => array('despesa', 'custos_diretos'),
    );
    foreach ($esperado as $chave => $tipoGrupo) {
        $st = $pdo->prepare('SELECT tipo, grupo_dre FROM fin_categorias WHERE chave_sistema = :c');
        $st->execute(array('c' => $chave));
        $row = $st->fetch();
        expect($row ? array($row['tipo'], $row['grupo_dre']) : null)->toBe($tipoGrupo);
    }
    expect((int) $pdo->query("SELECT COUNT(*) FROM fin_categorias WHERE grupo_dre = 'despesas_operacionais'")->fetchColumn())->toBeGreaterThan(3);
});

describe('Contas');

it('recusa conta sem nome e sem tipo', function () use ($svc) {
    $r = $svc->salvarConta(array('nome' => '', 'tipo' => 'x'));
    expect($r['ok'])->toBeFalse();
    expect(count($r['errors']))->toBe(2);
});

it('cria conta com saldo inicial em formato brasileiro e audita', function () use ($svc, $pdo) {
    $antes = fin_auditorias($pdo, 'financeiro.conta.criada');
    $r = $svc->salvarConta(array('nome' => 'Conta Teste', 'tipo' => 'banco', 'saldo_inicial' => '1.000,00', 'data_abertura' => '2026-01-01'), 1);
    expect($r['ok'])->toBeTrue();
    $conta = $svc->buscarConta($r['id']);
    expect((float) $conta['saldo_inicial'])->toBe(1000.0);
    expect(fin_auditorias($pdo, 'financeiro.conta.criada'))->toBe($antes + 1);
});

it('conta com lançamento não é excluída e oferece arquivar; arquivada some dos ativos', function () use ($svc, $pdo) {
    $conta = $svc->salvarConta(array('nome' => 'Conta Usada', 'tipo' => 'caixa'))['id'];
    $cat = (int) $pdo->query("SELECT id FROM fin_categorias WHERE tipo = 'despesa' AND chave_sistema IS NULL LIMIT 1")->fetchColumn();
    expect($svc->salvarLancamento(array('tipo' => 'despesa', 'data_caixa' => '2026-10-05', 'valor' => '10', 'conta_id' => $conta, 'categoria_id' => $cat))['ok'])->toBeTrue();

    $r = $svc->excluirConta($conta, 'teste');
    expect($r['ok'])->toBeFalse();
    expect(!empty($r['oferecer_arquivar']))->toBeTrue();

    expect($svc->arquivarConta($conta, true)['ok'])->toBeTrue();
    $ativas = array_map(function ($c) { return (int) $c['id']; }, $svc->listarContas(true));
    expect(in_array($conta, $ativas, true))->toBeFalse();

    $r2 = $svc->salvarLancamento(array('tipo' => 'despesa', 'data_caixa' => '2026-10-05', 'valor' => '10', 'conta_id' => $conta, 'categoria_id' => $cat));
    expect($r2['ok'])->toBeFalse();
});

it('conta sem lançamento é excluída só com justificativa', function () use ($svc) {
    $conta = $svc->salvarConta(array('nome' => 'Conta Vazia', 'tipo' => 'banco'))['id'];
    expect($svc->excluirConta($conta, '')['ok'])->toBeFalse();
    expect($svc->excluirConta($conta, 'criada por engano')['ok'])->toBeTrue();
    expect($svc->buscarConta($conta))->toBeNull();
});

describe('Plano de contas');

it('subcategoria precisa ser do mesmo tipo do pai', function () use ($svc, $pdo) {
    $paiReceita = (int) $pdo->query("SELECT id FROM fin_categorias WHERE chave_sistema = 'venda_cursos'")->fetchColumn();
    $r = $svc->salvarCategoria(array('parent_id' => $paiReceita, 'nome' => 'Filha errada', 'tipo' => 'despesa', 'grupo_dre' => 'custos_diretos', 'ativa' => 1));
    expect($r['ok'])->toBeFalse();
});

it('não aceita terceiro nível', function () use ($svc, $pdo) {
    $filha = (int) $pdo->query("SELECT id FROM fin_categorias WHERE parent_id IS NOT NULL LIMIT 1")->fetchColumn();
    $tipo = (string) $pdo->query("SELECT tipo FROM fin_categorias WHERE id = $filha")->fetchColumn();
    $r = $svc->salvarCategoria(array('parent_id' => $filha, 'nome' => 'Neta', 'tipo' => $tipo, 'grupo_dre' => 'despesas_operacionais', 'ativa' => 1));
    expect($r['ok'])->toBeFalse();
});

it('cria subcategoria válida com código contábil e audita', function () use ($svc, $pdo) {
    $pai = (int) $pdo->query("SELECT id FROM fin_categorias WHERE nome = 'Tecnologia' AND parent_id IS NULL")->fetchColumn();
    $antes = fin_auditorias($pdo, 'financeiro.categoria.criada');
    $r = $svc->salvarCategoria(array('parent_id' => $pai, 'nome' => 'Domínios', 'tipo' => 'despesa', 'grupo_dre' => 'despesas_operacionais', 'codigo_contabil' => '4.2.01.003', 'ativa' => 1));
    expect($r['ok'])->toBeTrue();
    expect($svc->buscarCategoria($r['id'])['codigo_contabil'])->toBe('4.2.01.003');
    expect(fin_auditorias($pdo, 'financeiro.categoria.criada'))->toBe($antes + 1);
});

it('categoria do sistema não pode ser desativada nem excluída, mas pode ser renomeada', function () use ($svc, $pdo) {
    $cat = $pdo->query("SELECT * FROM fin_categorias WHERE chave_sistema = 'repasse_professores'")->fetch();
    $desativar = $svc->salvarCategoria(array_merge($cat, array('ativa' => 0)));
    expect($desativar['ok'])->toBeFalse();
    expect($svc->excluirCategoria((int) $cat['id'], 'teste')['ok'])->toBeFalse();
    $renomear = $svc->salvarCategoria(array_merge($cat, array('nome' => 'Repasses docentes', 'ativa' => 1, 'codigo_contabil' => '4.1.02.005')));
    expect($renomear['ok'])->toBeTrue();
});

it('categoria com lançamento não é excluída', function () use ($svc, $pdo) {
    $pai = (int) $pdo->query("SELECT id FROM fin_categorias WHERE nome = 'Marketing' AND parent_id IS NULL")->fetchColumn();
    $cat = $svc->salvarCategoria(array('parent_id' => $pai, 'nome' => 'Brindes', 'tipo' => 'despesa', 'grupo_dre' => 'despesas_operacionais', 'ativa' => 1))['id'];
    $conta = (int) $pdo->query("SELECT id FROM fin_contas WHERE nome = 'Banco'")->fetchColumn();
    $svc->salvarLancamento(array('tipo' => 'despesa', 'data_caixa' => '2026-10-05', 'valor' => '5', 'conta_id' => $conta, 'categoria_id' => $cat));
    expect($svc->excluirCategoria($cat, 'teste')['ok'])->toBeFalse();
});

describe('Centros de custo');

it('cria e desativa centro de custo', function () use ($svc) {
    $r = $svc->salvarCentroCusto(array('nome' => 'Comercial', 'ativo' => 1));
    expect($r['ok'])->toBeTrue();
    expect($svc->salvarCentroCusto(array('id' => $r['id'], 'nome' => 'Comercial', 'ativo' => 0))['ok'])->toBeTrue();
    expect((int) $svc->buscarCentroCusto($r['id'])['ativo'])->toBe(0);
    expect($svc->salvarCentroCusto(array('nome' => ''))['ok'])->toBeFalse();
});

describe('Taxas dos meios de pagamento');

it('não aceita duas taxas do mesmo meio com a mesma vigência', function () use ($svc) {
    expect($svc->salvarTaxa(array('meio' => 'abacatepay_pix', 'percentual' => '0,99', 'valor_fixo' => '0', 'vigente_desde' => '2026-06-01'))['ok'])->toBeTrue();
    expect($svc->salvarTaxa(array('meio' => 'abacatepay_pix', 'percentual' => '1,5', 'valor_fixo' => '0', 'vigente_desde' => '2026-06-01'))['ok'])->toBeFalse();
});

it('a taxa vigente é a mais recente até a data', function () use ($svc) {
    $svc->salvarTaxa(array('meio' => 'abacatepay_cartao', 'percentual' => '3,99', 'valor_fixo' => '0,50', 'vigente_desde' => '2026-03-01'));
    $svc->salvarTaxa(array('meio' => 'abacatepay_cartao', 'percentual' => '4,49', 'valor_fixo' => '0,50', 'vigente_desde' => '2026-09-01'));
    $m = new FinTaxaMeio();
    expect((float) $m->vigente('abacatepay_cartao', '2026-05-10')['percentual'])->toBe(3.99);
    expect((float) $m->vigente('abacatepay_cartao', '2026-09-01 10:00:00')['percentual'])->toBe(4.49);
});

it('recusa percentual inválido', function () use ($svc) {
    expect($svc->salvarTaxa(array('meio' => 'pix_manual', 'percentual' => '150', 'valor_fixo' => '0', 'vigente_desde' => '2026-01-01'))['ok'])->toBeFalse();
});

exit(testes_resumo());
