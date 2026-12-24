<?php

/**
 * Conciliação bancária (openspec/changes/financeiro-conciliacao).
 *
 * O QUE ESTE TESTE PROTEGE (cenários da spec)
 *   - parser: OFX SGML (FITID, MEMO), CSV com ";" e crédito/débito, números brasileiros;
 *   - reimportar não duplica; tarifas iguais no mesmo dia viram duas linhas;
 *   - conciliação automática só no inequívoco; soma diferente recusada; já conciliado some;
 *   - 1 linha → 2 lançamentos (baixa + juros); transferência nas duas contas;
 *   - lançar pela regra; mês fechado recusa; ignorar e desfazer.
 *
 * Banco: migrations até a 093. Transação revertida; datas em 2036-09.
 *   docker exec desbloqueia-app-1 php tests/Unit/financeiro_conciliacao.php
 */

require_once __DIR__ . '/_bootstrap.php';

use App\Services\ConciliacaoService;
use App\Services\FechamentoService;
use App\Services\FinanceiroGerencialService;

$pdo = testes_conectar_banco();
try {
    $pdo->query('SELECT id FROM fin_extrato_linhas LIMIT 1');
} catch (Throwable $e) {
    echo "SKIP: precisa da migration 093.\n";
    exit(0);
}

$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});
$_SESSION = array();
$pdo->exec('DELETE FROM fin_periodos_fechados WHERE competencia LIKE "2036-%"');
FechamentoService::limparCache();

$fin = new FinanceiroGerencialService();
$svc = new ConciliacaoService();
$conta = $fin->salvarConta(array('nome' => 'Banco conciliação teste', 'tipo' => 'banco', 'saldo_inicial' => '0'))['id'];
$conta2 = $fin->salvarConta(array('nome' => 'Reserva conciliação teste', 'tipo' => 'banco', 'saldo_inicial' => '0'))['id'];
$catDesp = $fin->salvarCategoria(array('nome' => 'Tarifas bancárias teste', 'tipo' => 'despesa', 'grupo_dre' => 'resultado_financeiro', 'ativa' => '1'))['id'];
$catRec = $fin->salvarCategoria(array('nome' => 'Receita conciliação teste', 'tipo' => 'receita', 'grupo_dre' => 'receita_bruta', 'ativa' => '1'))['id'];
$lanc = function ($tipo, $valor, $data, array $extra = array()) use ($fin, $conta, $catDesp, $catRec) {
    $r = $fin->salvarLancamento(array_merge(array('tipo' => $tipo, 'situacao' => 'realizado', 'valor' => $valor, 'categoria_id' => $tipo === 'despesa' ? $catDesp : $catRec,
        'conta_id' => $conta, 'data_caixa' => $data, 'competencia' => substr($data, 0, 7), 'descricao' => 'Conciliação teste'), $extra));
    if (empty($r['ok'])) {
        throw new RuntimeException(implode(' ', $r['errors']));
    }

    return (int) $r['id'];
};
$linhaPor = function ($desc) use ($pdo, $conta) {
    $s = $pdo->prepare('SELECT * FROM fin_extrato_linhas WHERE conta_id = :c AND descricao = :d ORDER BY id LIMIT 1');
    $s->execute(array('c' => $conta, 'd' => $desc));

    return $s->fetch(PDO::FETCH_ASSOC);
};

$ofx = "OFXHEADER:100\nDATA:OFXSGML\n<OFX><BANKMSGSRSV1><STMTTRNRS><STMTRS><BANKTRANLIST>\n"
    . "<STMTTRN><TRNTYPE>DEBIT<DTPOSTED>20360910120000[-3:BRT]<TRNAMT>-89.90<FITID>T1<MEMO>PAGTO FORNECEDOR XYZ\n"
    . "<STMTTRN><TRNTYPE>CREDIT<DTPOSTED>20360912<TRNAMT>1500,00<FITID>T2<MEMO>PIX RECEBIDO ALUNO\n"
    . "<STMTTRN><TRNTYPE>DEBIT<DTPOSTED>20360915<TRNAMT>-39.90<FITID>T3<MEMO>TARIFA PACOTE SERVIÇOS\n"
    . "</BANKTRANLIST></STMTRS></STMTTRNRS></BANKMSGSRSV1></OFX>";

describe('Parser e importação');

it('lê OFX SGML com data, valor com vírgula ou ponto e memo', function () use ($ofx) {
    $p = ConciliacaoService::parseOfx($ofx);
    expect(count($p['linhas']))->toBe(3);
    expect($p['linhas'][0]['data'])->toBe('2036-09-10');
    expect($p['linhas'][0]['valor'])->toBe(-89.9);
    expect($p['linhas'][1]['valor'])->toBe(1500.0);
    expect($p['linhas'][2]['descricao'])->toBe('TARIFA PACOTE SERVIÇOS');
});

it('lê números e CSV com crédito/débito', function () {
    expect(ConciliacaoService::parseNumero('R$ 1.234,56'))->toBe(1234.56);
    expect(ConciliacaoService::parseNumero('-1234.56'))->toBe(-1234.56);
    expect(ConciliacaoService::parseNumero('(10,00)'))->toBe(-10.0);
    expect(ConciliacaoService::parseNumero('abc'))->toBe(null);
    $p = ConciliacaoService::parseCsv("Data;Histórico;Crédito;Débito\n01/09/2036;DEPOSITO;100,00;\n02/09/2036;SAQUE;;50,00\nxx;lixo;1;\n");
    expect(count($p['linhas']))->toBe(2);
    expect($p['linhas'][1]['valor'])->toBe(-50.0);
    expect(count($p['erros']))->toBe(1);
});

it('reimportar o mesmo OFX não duplica (Scenario: Reimportar o mesmo OFX)', function () use ($svc, $conta, $ofx) {
    $r = $svc->importarConteudo($conta, $ofx, 'extrato.ofx');
    expect($r['ok'])->toBeTrue();
    expect($r['novas'])->toBe(3);
    $r = $svc->importarConteudo($conta, $ofx, 'extrato.ofx');
    expect($r['novas'])->toBe(0);
    expect($r['repetidas'])->toBe(3);
});

it('tarifas iguais no mesmo dia viram duas linhas (Scenario: CSV com tarifas iguais no mesmo dia)', function () use ($svc, $conta, $pdo) {
    $r = $svc->importarConteudo($conta, "data;descricao;valor\n20/09/2036;TARIFA PIX;-5,00\n20/09/2036;TARIFA PIX;-5,00\n", 'tarifas.csv');
    expect($r['novas'])->toBe(2);
    expect((int) $pdo->query('SELECT COUNT(*) FROM fin_extrato_linhas WHERE conta_id = ' . (int) $conta . ' AND descricao = "TARIFA PIX"')->fetchColumn())->toBe(2);
});

describe('Conciliação');

$despesa = $lanc('despesa', '89,90', '2036-09-11');
$outraDespesa = $lanc('despesa', '89,90', '2036-09-30'); // fora da janela de 5 dias

it('sugere o lançamento da mesma direção dentro da janela', function () use ($svc, $linhaPor, $despesa, $outraDespesa) {
    $ids = array_map('intval', array_column($svc->candidatos($linhaPor('PAGTO FORNECEDOR XYZ')), 'id'));
    expect(in_array($despesa, $ids, true))->toBeTrue();
    expect(in_array($outraDespesa, $ids, true))->toBe(false);
});

it('concilia automático o inequívoco (Scenario: Conciliação automática)', function () use ($svc, $conta, $linhaPor, $despesa) {
    $r = $svc->conciliarAutomatico($conta);
    expect($r['quantidade'])->toBe(1);
    $l = $linhaPor('PAGTO FORNECEDOR XYZ');
    expect($l['status'])->toBe('conciliada');
    expect((int) $svc->lancamentosDaLinha((int) $l['id'])[0]['id'])->toBe($despesa);
});

it('recusa soma diferente (Scenario: Soma diferente)', function () use ($svc, $linhaPor, $lanc) {
    $id = $lanc('receita', '1400,00', '2036-09-12');
    $r = $svc->conciliar((int) $linhaPor('PIX RECEBIDO ALUNO')['id'], array($id));
    expect($r['ok'])->toBe(false);
    expect($r['errors'][0])->toContain('diferença de R$ 100,00');
});

it('concilia uma linha com dois lançamentos que somam o valor', function () use ($svc, $linhaPor, $lanc, $pdo) {
    $a = (int) $pdo->query('SELECT id FROM fin_lancamentos WHERE tipo = "receita" AND valor = 1400 AND data_caixa = "2036-09-12" ORDER BY id DESC LIMIT 1')->fetchColumn();
    $b = $lanc('receita', '100,00', '2036-09-13');
    expect($svc->conciliar((int) $linhaPor('PIX RECEBIDO ALUNO')['id'], array($a, $b))['ok'])->toBeTrue();
});

it('lançamento já conciliado não é sugerido nem aceito de novo (Scenario: Lançamento já conciliado)', function () use ($svc, $conta, $despesa, $pdo) {
    $svc->importarConteudo($conta, "data;descricao;valor\n11/09/2036;DEBITO DUPLICADO;-89,90\n", 'dup.csv');
    $l = $pdo->query('SELECT * FROM fin_extrato_linhas WHERE descricao = "DEBITO DUPLICADO" AND conta_id = ' . (int) $conta)->fetch(PDO::FETCH_ASSOC);
    expect(in_array($despesa, array_map('intval', array_column($svc->candidatos($l), 'id')), true))->toBe(false);
    expect($svc->conciliar((int) $l['id'], array($despesa))['ok'])->toBe(false);
});

it('transferência é conciliada uma vez em cada conta', function () use ($svc, $fin, $conta, $conta2, $pdo) {
    $t = $fin->salvarLancamento(array('tipo' => 'transferencia', 'situacao' => 'realizado', 'valor' => '300,00', 'conta_id' => $conta, 'conta_destino_id' => $conta2, 'data_caixa' => '2036-09-18', 'competencia' => '2036-09'));
    expect($t['ok'])->toBeTrue();
    $svc->importarConteudo($conta, "data;descricao;valor\n18/09/2036;TRANSF RESERVA;-300,00\n", 'a.csv');
    $svc->importarConteudo($conta2, "data;descricao;valor\n18/09/2036;TRANSF RECEBIDA;300,00\n", 'b.csv');
    $la = (int) $pdo->query('SELECT id FROM fin_extrato_linhas WHERE descricao = "TRANSF RESERVA"')->fetchColumn();
    $lb = (int) $pdo->query('SELECT id FROM fin_extrato_linhas WHERE descricao = "TRANSF RECEBIDA"')->fetchColumn();
    expect($svc->conciliar($la, array($t['id']))['ok'])->toBeTrue();
    expect($svc->conciliar($lb, array($t['id']))['ok'])->toBeTrue();
});

describe('Lançar, regras, ignorar e desfazer');

it('lança a tarifa pela regra e concilia (Scenario: Tarifa pela regra)', function () use ($svc, $conta, $catDesp, $linhaPor, $pdo) {
    expect($svc->salvarRegra(array('texto' => 'tarifa', 'tipo' => 'despesa', 'categoria_id' => $catDesp))['ok'])->toBeTrue();
    expect($svc->salvarRegra(array('texto' => 'ta', 'tipo' => 'despesa', 'categoria_id' => $catDesp))['ok'])->toBe(false);
    $r = $svc->lancarPelasRegras($conta);
    expect($r['ok'])->toBeTrue();
    expect($r['quantidade'])->toBe(3); // pacote + 2 tarifas PIX
    $l = $linhaPor('TARIFA PACOTE SERVIÇOS');
    expect($l['status'])->toBe('conciliada');
    $lanc = $svc->lancamentosDaLinha((int) $l['id'])[0];
    expect((float) $lanc['valor'])->toBe(39.9);
    expect($lanc['categoria_nome'])->toBe('Tarifas bancárias teste');
});

it('mês fechado recusa lançar e a linha continua pendente (Scenario: Linha de mês fechado)', function () use ($svc, $conta, $catDesp, $pdo) {
    $svc->importarConteudo($conta, "data;descricao;valor\n05/10/2036;COMPRA MATERIAL;-70,00\n", 'out.csv');
    $pdo->exec('INSERT INTO fin_periodos_fechados (competencia, fechado_em) VALUES ("2036-10", NOW())');
    FechamentoService::limparCache();
    $id = (int) $pdo->query('SELECT id FROM fin_extrato_linhas WHERE descricao = "COMPRA MATERIAL"')->fetchColumn();
    $r = $svc->lancarDaLinha($id, array('categoria_id' => $catDesp));
    expect($r['ok'])->toBe(false);
    expect($r['errors'][0])->toContain('está fechada');
    expect($svc->linha($id)['status'])->toBe('pendente');
    $pdo->exec('DELETE FROM fin_periodos_fechados WHERE competencia = "2036-10"');
    FechamentoService::limparCache();
});

it('ignorar exige motivo; desfazer volta a pendente e libera a sugestão (Scenario: Desfazer)', function () use ($svc, $linhaPor, $despesa, $pdo) {
    $id = (int) $pdo->query('SELECT id FROM fin_extrato_linhas WHERE descricao = "COMPRA MATERIAL"')->fetchColumn();
    expect($svc->ignorar($id, '')['ok'])->toBe(false);
    expect($svc->ignorar($id, 'Compra no cartão pessoal')['ok'])->toBeTrue();
    expect($svc->linha($id)['status'])->toBe('ignorada');

    $l = $linhaPor('PAGTO FORNECEDOR XYZ');
    expect($svc->desfazer((int) $l['id'])['ok'])->toBeTrue();
    $l = $linhaPor('PAGTO FORNECEDOR XYZ');
    expect($l['status'])->toBe('pendente');
    expect(in_array($despesa, array_map('intval', array_column($svc->candidatos($l), 'id')), true))->toBeTrue();
});

it('painel traz contagem, sugestões, regra e resumo do período', function () use ($svc, $conta) {
    $p = $svc->painel(array('conta_id' => $conta, 'mes' => '2036-09'));
    expect($p['contagem']['pendente'] >= 1)->toBeTrue();
    expect($p['resumo']['inicio'])->toBe('2036-09-10');
    expect($p['resumo']['extrato_entradas'])->toBe(1500.0);
    expect(count($p['resumo']['sem_extrato']) >= 1)->toBeTrue();
});

exit(testes_resumo());
