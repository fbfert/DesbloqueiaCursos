<?php

/**
 * Fornecedores e favorecidos (openspec/changes/financeiro-favorecidos).
 *
 * O QUE ESTE TESTE PROTEGE
 *   - Validator::cnpj e Validator::cpf no cadastro (dígito verificador);
 *   - documento único, com o nome de quem já usa;
 *   - favorecido com lançamento não é excluído; exclusão exige justificativa e libera o documento;
 *   - favorecido desativado não entra em lançamento novo, mas fica no antigo;
 *   - total dos últimos 12 meses e colunas do CSV do contador;
 *   - filtro de lançamentos por favorecido.
 *
 * Banco: migrations até a 086. Roda em transação revertida.
 *   docker exec desbloqueia-app-1 php tests/Unit/financeiro_favorecidos.php
 */

require_once __DIR__ . '/_bootstrap.php';

use App\Core\Validator;
use App\Services\FinanceiroGerencialService;
use App\Services\FinFavorecidoService;

$pdo = testes_conectar_banco();
try {
    $pdo->query('SELECT favorecido_id FROM fin_lancamentos LIMIT 1');
} catch (Throwable $e) {
    echo "SKIP: precisa da migration 086.\n";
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

/** CNPJ/CPF válidos e novos a cada execução: o teste não depende do que já existe no banco. */
function fav_doc($tamanho)
{
    do {
        $base = '';
        for ($i = 0; $i < $tamanho - 2; $i++) {
            $base .= (string) mt_rand(0, 9);
        }
        foreach (array(0, 1) as $k) {
            $n = strlen($base);
            $soma = 0;
            for ($i = 0; $i < $n; $i++) {
                $peso = $tamanho === 14 ? (($n - $i - 1) % 8) + 2 : $n + 1 - $i;
                $soma += (int) $base[$i] * $peso;
            }
            $resto = $soma % 11;
            $base .= (string) ($resto < 2 ? 0 : 11 - $resto);
        }
    } while ((new App\Models\FinFavorecido())->findByDocumento($base));

    return $base;
}
$cnpj = fav_doc(14);
$cpf = fav_doc(11);
$cnpjFmt = FinFavorecidoService::formatarDocumento($cnpj);
$svc = new FinFavorecidoService();

$conta = $fin->salvarConta(array('nome' => 'Conta Fav', 'tipo' => 'banco', 'saldo_inicial' => '0'));
$contaId = $conta['id'];
$hospedagem = (int) $pdo->query("SELECT id FROM fin_categorias WHERE nome = 'Hospedagem e software' LIMIT 1")->fetchColumn();

describe('Validação de documento');

it('Validator::cnpj aceita CNPJ válido e recusa dígito errado e repetido', function () {
    expect(Validator::cnpj('11.222.333/0001-81'))->toBeTrue();
    expect(Validator::cnpj('11222333000182'))->toBeFalse();
    expect(Validator::cnpj('11111111111111'))->toBeFalse();
    expect(Validator::cnpj('123'))->toBeFalse();
});

it('recusa PJ com CNPJ inválido e PF com CPF inválido', function () use ($svc) {
    $r = $svc->salvar(array('tipo_pessoa' => 'pj', 'nome' => 'X', 'documento' => '11.222.333/0001-82', 'ativo' => 1));
    expect($r['ok'])->toBeFalse();
    expect(implode(' ', $r['errors']))->toContain('CNPJ informado não é válido');
    $r = $svc->salvar(array('tipo_pessoa' => 'pf', 'nome' => 'Y', 'documento' => '529.982.247-26', 'ativo' => 1));
    expect(implode(' ', $r['errors']))->toContain('CPF informado não é válido');
});

describe('Cadastro');

$fornecedor = $svc->salvar(array(
    'tipo_pessoa' => 'pj', 'nome' => 'Hospedagem Teste Ltda', 'documento' => $cnpjFmt,
    'chave_pix_tipo' => 'cnpj', 'chave_pix' => $cnpj, 'categoria_padrao_id' => $hospedagem, 'ativo' => 1,
), 1);

it('cria favorecido com documento só em dígitos e audita', function () use ($svc, $fornecedor, $pdo, $cnpj, $cnpjFmt) {
    expect($fornecedor['ok'])->toBeTrue();
    $f = $svc->buscar($fornecedor['id']);
    expect($f['documento'])->toBe($cnpj);
    expect(FinFavorecidoService::formatarDocumento($f['documento']))->toBe($cnpjFmt);
    $st = $pdo->prepare("SELECT COUNT(*) FROM auditoria_logs WHERE acao = 'financeiro.favorecido.criado' AND entidade_id = :id");
    $st->execute(array('id' => $fornecedor['id']));
    expect((int) $st->fetchColumn())->toBe(1);
});

it('recusa documento repetido informando quem já usa', function () use ($svc, $cnpj) {
    $r = $svc->salvar(array('tipo_pessoa' => 'pj', 'nome' => 'Outro', 'documento' => $cnpj, 'ativo' => 1));
    expect($r['ok'])->toBeFalse();
    expect(implode(' ', $r['errors']))->toContain('Hospedagem Teste Ltda');
});

it('exige o tipo quando há chave PIX', function () use ($svc) {
    $r = $svc->salvar(array('tipo_pessoa' => 'pf', 'nome' => 'Sem tipo', 'chave_pix' => 'a@b.com', 'ativo' => 1));
    expect($r['ok'])->toBeFalse();
});

it('aceita dois favorecidos sem documento', function () use ($svc) {
    expect($svc->salvar(array('tipo_pessoa' => 'pf', 'nome' => 'Diarista', 'ativo' => 1))['ok'])->toBeTrue();
    expect($svc->salvar(array('tipo_pessoa' => 'pf', 'nome' => 'Diarista', 'ativo' => 1))['ok'])->toBeTrue();
});

describe('Lançamento com favorecido');

$d1 = $fin->salvarLancamento(array('tipo' => 'despesa', 'valor' => '100,00', 'data_caixa' => date('Y-m-d'), 'conta_id' => $contaId, 'categoria_id' => $hospedagem, 'favorecido_id' => $fornecedor['id']));
$d2 = $fin->salvarLancamento(array('tipo' => 'despesa', 'valor' => '50,00', 'data_caixa' => date('Y-m-d', strtotime('-2 months')), 'conta_id' => $contaId, 'categoria_id' => $hospedagem, 'favorecido_id' => $fornecedor['id']));
$fin->salvarLancamento(array('tipo' => 'despesa', 'valor' => '999,00', 'data_caixa' => date('Y-m-d', strtotime('-13 months')), 'conta_id' => $contaId, 'categoria_id' => $hospedagem, 'favorecido_id' => $fornecedor['id']));

it('soma só os últimos 12 meses na lista (Scenario: Total por favorecido)', function () use ($svc, $fornecedor, $d1, $d2) {
    expect($d1['ok'] && $d2['ok'])->toBeTrue();
    $lista = $svc->listar('Hospedagem Teste');
    expect(count($lista))->toBe(1);
    expect($lista[0]['total_pago_12m'])->toBe(150.0);
    expect($lista[0]['total_recebido_12m'])->toBe(0.0);
});

it('busca pelo CNPJ formatado', function () use ($svc, $cnpjFmt) {
    expect(count($svc->listar(substr($cnpjFmt, 0, 10))))->toBe(1);
});

it('filtra lançamentos pelo favorecido', function () use ($fin, $fornecedor) {
    $p = $fin->painelLancamentos(array('favorecido_id' => $fornecedor['id'], 'data_inicio' => date('Y-m-d', strtotime('-3 months')), 'data_fim' => date('Y-m-d')));
    expect($p['totais']['despesas'])->toBe(150.0);
    expect($p['lancamentos'][0]['favorecido_nome'])->toBe('Hospedagem Teste Ltda');
});

it('não exclui favorecido com lançamento', function () use ($svc, $fornecedor) {
    $r = $svc->excluir($fornecedor['id'], 'teste');
    expect($r['ok'])->toBeFalse();
    expect($r['message'])->toContain('Desative-o');
});

it('favorecido desativado fica no lançamento antigo e é recusado no novo (Scenario: Favorecido desativado)', function () use ($svc, $fin, $fornecedor, $d1, $contaId, $hospedagem) {
    $f = $svc->buscar($fornecedor['id']);
    $f['ativo'] = 0;
    expect($svc->salvar($f)['ok'])->toBeTrue();

    $novo = $fin->salvarLancamento(array('tipo' => 'despesa', 'valor' => '10', 'data_caixa' => date('Y-m-d'), 'conta_id' => $contaId, 'categoria_id' => $hospedagem, 'favorecido_id' => $fornecedor['id']));
    expect($novo['ok'])->toBeFalse();
    expect(implode(' ', $novo['errors']))->toContain('está desativado');

    $editado = $fin->salvarLancamento(array('id' => $d1['id'], 'tipo' => 'despesa', 'valor' => '100,00', 'data_caixa' => date('Y-m-d'), 'conta_id' => $contaId, 'categoria_id' => $hospedagem, 'favorecido_id' => $fornecedor['id'], 'descricao' => 'editado'));
    expect($editado['ok'])->toBeTrue();
});

it('CSV do contador traz favorecido e CNPJ formatado', function () use ($fin, $cnpjFmt) {
    $r = $fin->exportarContador('caixa', date('Y-m'));
    $csv = implode('', iterator_to_array($r['linhas'], false));
    expect($csv)->toContain('Centro de custo;Favorecido;CPF/CNPJ;Curso/evento');
    expect($csv)->toContain('Hospedagem Teste Ltda;' . $cnpjFmt);
});

describe('Exclusão');

it('exclui sem lançamento, com justificativa, e libera o documento', function () use ($svc, $pdo, $cpf) {
    $f = $svc->salvar(array('tipo_pessoa' => 'pf', 'nome' => 'Prestador', 'documento' => FinFavorecidoService::formatarDocumento($cpf), 'ativo' => 1));
    expect($svc->excluir($f['id'], '')['ok'])->toBeFalse();
    expect($svc->excluir($f['id'], 'cadastro duplicado')['ok'])->toBeTrue();
    $st = $pdo->prepare("SELECT COUNT(*) FROM lixeira WHERE entidade_tipo = 'fin_favorecido' AND entidade_id = :id");
    $st->execute(array('id' => $f['id']));
    expect((int) $st->fetchColumn())->toBe(1);
    expect($svc->salvar(array('tipo_pessoa' => 'pf', 'nome' => 'Prestador', 'documento' => $cpf, 'ativo' => 1))['ok'])->toBeTrue();
});

exit(testes_resumo());
