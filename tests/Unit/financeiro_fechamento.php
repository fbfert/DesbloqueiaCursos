<?php

/**
 * Fechamento de período e pacote do contador (openspec/changes/financeiro-fechamento).
 *
 * O QUE ESTE TESTE PROTEGE (cenários da spec)
 *   - fechar e reabrir (justificativa obrigatória, mês futuro recusado);
 *   - despesa retroativa, edição, reclassificação e exclusão em mês fechado recusadas;
 *   - conta prevista de mês fechado continua editável e a baixa vai para o mês do pagamento;
 *   - lançamento automático (model) também é barrado;
 *   - pacote ZIP com os dois CSVs, a DRE, o anexo e o índice.
 *
 * Banco: migrations até a 091. Transação revertida; competências 2036 (inseridas direto, porque
 * fechar() só aceita o mês atual ou anteriores) e 2001-02 para fechar/reabrir.
 *   docker exec desbloqueia-app-1 php tests/Unit/financeiro_fechamento.php
 */

require_once __DIR__ . '/_bootstrap.php';

use App\Models\FinLancamento;
use App\Services\ContasPagarReceberService;
use App\Services\FechamentoService;
use App\Services\FileStorageService;
use App\Services\FinanceiroGerencialService;
use App\Services\PeriodoFechadoException;

$pdo = testes_conectar_banco();
try {
    $pdo->query('SELECT id FROM fin_periodos_fechados LIMIT 1');
} catch (Throwable $e) {
    echo "SKIP: precisa da migration 091.\n";
    exit(0);
}

$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});
$_SESSION = array();
$pdo->exec('DELETE FROM fin_periodos_fechados WHERE competencia LIKE "2036-%" OR competencia = "2001-02"');
FechamentoService::limparCache();

$fin = new FinanceiroGerencialService();
$fech = new FechamentoService();
$conta = $fin->salvarConta(array('nome' => 'Fechamento teste', 'tipo' => 'banco', 'saldo_inicial' => '0'))['id'];
$cat = $fin->salvarCategoria(array('nome' => 'Despesa fechamento teste', 'tipo' => 'despesa', 'grupo_dre' => 'despesas_operacionais', 'ativa' => '1'))['id'];
$cat2 = $fin->salvarCategoria(array('nome' => 'Outra fechamento teste', 'tipo' => 'despesa', 'grupo_dre' => 'despesas_operacionais', 'ativa' => '1'))['id'];
$lanc = function (array $extra = array()) use ($fin, $conta, $cat) {
    return $fin->salvarLancamento(array_merge(array('tipo' => 'despesa', 'situacao' => 'realizado', 'valor' => '100,00', 'categoria_id' => $cat, 'conta_id' => $conta, 'data_caixa' => '2036-03-10', 'competencia' => '2036-03', 'descricao' => 'Fechamento teste'), $extra));
};
$fecharDireto = function ($competencia) use ($pdo) {
    $pdo->prepare('INSERT INTO fin_periodos_fechados (competencia, fechado_em) VALUES (:c, NOW())')->execute(array('c' => $competencia));
    FechamentoService::limparCache();
};

// Antes de fechar: uma despesa realizada com anexo e uma conta prevista.
$despesa = $lanc();
$despesaId = $despesa['id'];
$storage = new FileStorageService();
$relativo = 'financeiro/lancamentos/teste-fechamento-' . bin2hex(random_bytes(4)) . '.pdf';
@mkdir(dirname($storage->privatePath($relativo)), 0775, true);
file_put_contents($storage->privatePath($relativo), "%PDF-1.4 teste\n");
$pdo->prepare('UPDATE fin_lancamentos SET anexo_caminho = :c, anexo_nome_original = :n WHERE id = :id')->execute(array('c' => $relativo, 'n' => 'Nota fiscal março.pdf', 'id' => $despesaId));
$prevista = $lanc(array('situacao' => 'previsto', 'data_caixa' => '2036-03-25', 'descricao' => 'Prevista fechamento teste'));
$fecharDireto('2036-03');

describe('Fechar e reabrir');

it('fecha um mês passado e reabre só com justificativa (Scenario: Reabrir sem justificativa)', function () use ($fech) {
    expect($fech->fechar('2001-02')['ok'])->toBeTrue();
    expect(FechamentoService::estaFechada('2001-02'))->toBeTrue();
    $r = $fech->reabrir('2001-02', '');
    expect($r['ok'])->toBe(false);
    expect(FechamentoService::estaFechada('2001-02'))->toBeTrue();
    expect($fech->reabrir('2001-02', 'Correção pedida pelo contador')['ok'])->toBeTrue();
    expect(FechamentoService::estaFechada('2001-02'))->toBe(false);
});

it('recusa fechar mês futuro', function () use ($fech) {
    expect($fech->fechar(date('Y-m', strtotime('first day of next month')))['ok'])->toBe(false);
});

describe('Trava de mês fechado');

it('recusa despesa retroativa na competência fechada (Scenario: Despesa retroativa)', function () use ($lanc) {
    $r = $lanc();
    expect($r['ok'])->toBe(false);
    expect($r['errors'][0])->toContain('03/2036 está fechada');
});

it('recusa despesa de outra competência com data de caixa no mês fechado', function () use ($lanc) {
    $r = $lanc(array('competencia' => '2036-04', 'data_caixa' => '2036-03-31'));
    expect($r['ok'])->toBe(false);
});

it('recusa editar, reclassificar e excluir (Scenario: Excluir lançamento de mês fechado)', function () use ($fin, $despesaId, $conta, $cat2) {
    $r = $fin->salvarLancamento(array('id' => $despesaId, 'tipo' => 'despesa', 'valor' => '90,00', 'categoria_id' => $cat2, 'conta_id' => $conta, 'data_caixa' => '2036-03-10', 'competencia' => '2036-03'));
    expect($r['ok'])->toBe(false);
    $r = $fin->excluirLancamento($despesaId, 'Teste de exclusão');
    expect($r['ok'])->toBe(false);
    expect($r['message'])->toContain('está fechada');
    expect((new FinLancamento())->findById($despesaId) !== null)->toBeTrue();
});

it('o model barra lançamento automático em mês fechado', function () use ($conta, $cat) {
    $barrado = false;
    try {
        (new FinLancamento())->createIdempotente(array('tipo' => 'receita', 'data_caixa' => '2036-03-05', 'competencia' => '2036-03', 'valor' => 10, 'conta_id' => $conta, 'categoria_id' => $cat, 'origem' => 'venda', 'chave_idempotencia' => 'teste-fechamento:' . uniqid()));
    } catch (PeriodoFechadoException $e) {
        $barrado = true;
    }
    expect($barrado)->toBeTrue();
});

it('conta prevista continua editável e a baixa vai para o mês do pagamento (Scenario: Baixa de conta de mês fechado)', function () use ($fin, $prevista, $conta, $cat, $pdo) {
    $id = $prevista['id'];
    $r = $fin->salvarLancamento(array('id' => $id, 'tipo' => 'despesa', 'valor' => '100,00', 'categoria_id' => $cat, 'conta_id' => $conta, 'data_caixa' => '2036-03-28', 'competencia' => '2036-03', 'descricao' => 'Prevista editada'));
    expect($r['ok'])->toBeTrue();
    $b = (new ContasPagarReceberService())->baixar($id, array('data_pagamento' => '2036-04-02', 'conta_id' => $conta, 'valor' => '100,00'));
    expect($b['ok'])->toBeTrue();
    $comp = $pdo->query('SELECT competencia FROM fin_lancamentos WHERE origem = "baixa" AND origem_id = ' . (int) $id . ' AND deleted_at IS NULL')->fetchColumn();
    expect($comp)->toBe('2036-04');
});

it('lançamento num mês aberto continua funcionando', function () use ($lanc) {
    expect($lanc(array('competencia' => '2036-05', 'data_caixa' => '2036-05-02'))['ok'])->toBeTrue();
});

describe('Pacote do contador');

it('ZIP com os CSVs, a DRE, o anexo e o índice (Scenario: Pacote com anexo)', function () use ($fech, $despesaId) {
    $p = $fech->gerarPacote('2036-03');
    expect($p['ok'])->toBeTrue();
    $zip = new ZipArchive();
    expect($zip->open($p['caminho']) === true)->toBeTrue();
    $nomes = array();
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $nomes[] = $zip->getNameIndex($i);
    }
    expect(in_array('lancamentos-competencia-2036-03.csv', $nomes, true))->toBeTrue();
    expect(in_array('lancamentos-caixa-2036-03.csv', $nomes, true))->toBeTrue();
    expect(in_array('dre-2036-03.csv', $nomes, true))->toBeTrue();
    expect(in_array('anexos/' . $despesaId . '-Nota_fiscal_mar_o.pdf', $nomes, true))->toBeTrue();
    $indice = $zip->getFromName('anexos/indice.csv');
    expect($indice)->toContain('anexos/' . $despesaId . '-Nota_fiscal_mar_o.pdf');
    expect($zip->getFromName('lancamentos-competencia-2036-03.csv'))->toContain('Fechamento teste');
    $zip->close();
    @unlink($p['caminho']);
});

@unlink($storage->privatePath($relativo));
FechamentoService::limparCache();

exit(testes_resumo());
