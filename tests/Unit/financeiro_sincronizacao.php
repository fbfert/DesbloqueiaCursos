<?php

/**
 * Lançamentos automáticos das vendas (openspec/changes/financeiro-gerencial-base, D3/D4/D5).
 *
 * O QUE ESTE TESTE PROTEGE
 *   - venda AbacatePay: receita bruta na conta do gateway, ligada à turma, e taxa pela tabela vigente;
 *   - pedido com dois itens e cupom: receita proporcional ao valor de cada item, soma exata;
 *   - PIX manual: conta do PIX manual, taxa zero não gera lançamento;
 *   - repetir a sincronização não duplica nada;
 *   - reembolso: estorno ligado a cada receita, com a data do reembolso, taxa mantida;
 *   - indicador de pendências e importação em lotes retomável;
 *   - todo caminho que confirma ou reembolsa pedido chama a sincronização depois do commit
 *     (verificação estrutural: os caminhos reais enviam e-mail e push e abrem transação própria,
 *     o que não cabe dentro da transação revertida deste teste).
 *
 * Banco: migrations até a 085. Roda em transação revertida.
 *   docker exec desbloqueia-app-1 php tests/Unit/financeiro_sincronizacao.php
 */

require_once __DIR__ . '/_bootstrap.php';

use App\Services\LancamentoAutomaticoService;

$pdo = testes_conectar_banco();
try {
    $pdo->query('SELECT 1 FROM fin_lancamentos LIMIT 1');
    $curso = $pdo->query("SELECT id FROM cursos_eventos WHERE tipo = 'curso' ORDER BY id LIMIT 1")->fetch();
    $turma = $pdo->query('SELECT id, curso_evento_id FROM turmas WHERE deleted_at IS NULL ORDER BY id LIMIT 1')->fetch();
    if (!$curso || !$turma) {
        throw new RuntimeException('sem curso/turma');
    }
} catch (Throwable $e) {
    echo "SKIP: precisa da migration 085 e de ao menos um curso e uma turma no banco.\n";
    exit(0);
}

$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});
$_SESSION = array();

$svc = new LancamentoAutomaticoService();
$cursoId = (int) $curso['id'];
$turmaId = (int) $turma['id'];
$turmaCursoId = (int) $turma['curso_evento_id'];
$config = $pdo->query('SELECT * FROM configuracoes_financeiras WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 1')->fetch();
$contaGateway = (int) $config['conta_abacatepay_id'];
$contaPix = (int) $config['conta_pix_manual_id'];

// Taxas de teste vigentes desde 2026-01-01 (as da migration valem 0 desde 2020).
$pdo->exec("INSERT INTO fin_taxas_meio (meio, percentual, valor_fixo, vigente_desde, created_at) VALUES ('abacatepay_pix', 0.99, 0, '2026-01-01', NOW())");
$pdo->exec("INSERT INTO fin_taxas_meio (meio, percentual, valor_fixo, vigente_desde, created_at) VALUES ('abacatepay_cartao', 3.99, 0.50, '2026-01-01', NOW())");

$seq = 0;
/** Pedido confirmado em 2026-10-10 com os itens [curso, turma, valor]. */
function sinc_pedido(PDO $pdo, $total, array $itens, $gateway = 'abacatepay', $metodo = 'PIX', $status = 'pago', $aprovadoEm = '2026-10-10 14:00:00')
{
    global $seq;
    $seq++;
    $pdo->prepare("INSERT INTO pedidos (codigo, status, aprovado_em, payment_gateway, payment_provider_method, subtotal, desconto_total, total, created_at, updated_at)
                   VALUES (:c, :s, :a, :g, :m, :sub, :desc, :t, '2026-10-09 10:00:00', :a2)")
        ->execute(array(
            'c' => 'TFIN' . $seq . bin2hex(random_bytes(3)),
            's' => $status,
            'a' => $aprovadoEm,
            'g' => $gateway,
            'm' => $metodo,
            'sub' => array_sum(array_column($itens, 2)),
            'desc' => array_sum(array_column($itens, 2)) - $total,
            't' => $total,
            'a2' => $aprovadoEm,
        ));
    $pedidoId = (int) $pdo->lastInsertId();
    foreach ($itens as $item) {
        $pdo->prepare("INSERT INTO pedido_itens (pedido_id, curso_evento_id, turma_id, quantidade, valor_unitario, valor_total, created_at)
                       VALUES (:p, :c, :t, 1, :v, :v2, NOW())")
            ->execute(array('p' => $pedidoId, 'c' => $item[0], 't' => $item[1], 'v' => $item[2], 'v2' => $item[2]));
    }

    return $pedidoId;
}

function sinc_lancamentos(PDO $pdo, $pedidoId)
{
    $st = $pdo->prepare("SELECT l.*, c.chave_sistema FROM fin_lancamentos l LEFT JOIN fin_categorias c ON c.id = l.categoria_id
                         WHERE l.chave_idempotencia LIKE :p AND l.deleted_at IS NULL ORDER BY l.id");
    $st->execute(array('p' => 'pedido:' . $pedidoId . ':item:%'));

    return $st->fetchAll();
}

function sinc_por_origem(array $lancamentos, $origem)
{
    return array_values(array_filter($lancamentos, function ($l) use ($origem) { return $l['origem'] === $origem; }));
}

describe('Venda pelo AbacatePay');

$pedidoGateway = sinc_pedido($pdo, 300.00, array(array($turmaCursoId, $turmaId, 300.00)));

it('lança receita de R$ 300,00 em "Venda de cursos" na conta do gateway, ligada à turma', function () use ($svc, $pdo, $pedidoGateway, $contaGateway, $turmaId) {
    $r = $svc->sincronizarPedido($pedidoGateway);
    expect($r['ok'])->toBeTrue();
    $receitas = sinc_por_origem(sinc_lancamentos($pdo, $pedidoGateway), 'venda');
    expect(count($receitas))->toBe(1);
    expect((float) $receitas[0]['valor'])->toBe(300.0);
    expect($receitas[0]['tipo'])->toBe('receita');
    expect(in_array($receitas[0]['chave_sistema'], array('venda_cursos', 'venda_eventos'), true))->toBeTrue();
    expect((int) $receitas[0]['conta_id'])->toBe($contaGateway);
    expect((int) $receitas[0]['turma_id'])->toBe($turmaId);
    expect($receitas[0]['competencia'])->toBe('2026-10');
    expect($receitas[0]['data_caixa'])->toBe('2026-10-10');
});

it('lança a taxa de R$ 2,97 (0,99%) em "Taxas de meios de pagamento", na mesma conta e turma', function () use ($pdo, $pedidoGateway, $contaGateway, $turmaId) {
    $taxas = sinc_por_origem(sinc_lancamentos($pdo, $pedidoGateway), 'taxa_venda');
    expect(count($taxas))->toBe(1);
    expect((float) $taxas[0]['valor'])->toBe(2.97);
    expect($taxas[0]['tipo'])->toBe('despesa');
    expect($taxas[0]['chave_sistema'])->toBe('taxas_meio');
    expect((int) $taxas[0]['conta_id'])->toBe($contaGateway);
    expect((int) $taxas[0]['turma_id'])->toBe($turmaId);
});

it('rodar de novo não duplica nenhum lançamento', function () use ($svc, $pdo, $pedidoGateway) {
    $antes = count(sinc_lancamentos($pdo, $pedidoGateway));
    $r = $svc->sincronizarPedido($pedidoGateway);
    expect($r['criados'])->toBe(0);
    expect(count(sinc_lancamentos($pdo, $pedidoGateway)))->toBe($antes);
});

it('cartão usa a taxa do cartão com valor fixo', function () use ($svc, $pdo, $cursoId) {
    $pedido = sinc_pedido($pdo, 100.00, array(array($cursoId, null, 100.00)), 'abacatepay', 'CARD');
    $svc->sincronizarPedido($pedido);
    $taxas = sinc_por_origem(sinc_lancamentos($pdo, $pedido), 'taxa_venda');
    expect((float) $taxas[0]['valor'])->toBe(4.49);
});

describe('Pedido com dois itens e cupom');

it('divide R$ 450,00 na proporção dos itens e a soma fecha exata', function () use ($svc, $pdo, $cursoId, $turmaCursoId, $turmaId) {
    $pedido = sinc_pedido($pdo, 450.00, array(array($turmaCursoId, $turmaId, 300.00), array($cursoId, null, 200.00)));
    $svc->sincronizarPedido($pedido);
    $receitas = sinc_por_origem(sinc_lancamentos($pdo, $pedido), 'venda');
    expect(count($receitas))->toBe(2);
    expect((float) $receitas[0]['valor'])->toBe(270.0);
    expect((float) $receitas[1]['valor'])->toBe(180.0);
});

it('arredondamento vai para o último item', function () {
    $r = LancamentoAutomaticoService::ratearPorItem(100.00, array(
        array('id' => 1, 'valor_total' => 1), array('id' => 2, 'valor_total' => 1), array('id' => 3, 'valor_total' => 1),
    ));
    expect($r)->toBe(array(1 => 33.33, 2 => 33.33, 3 => 33.34));
});

describe('PIX manual');

it('receita na conta do PIX manual; taxa zero não gera lançamento', function () use ($svc, $pdo, $cursoId, $contaPix) {
    $pedido = sinc_pedido($pdo, 120.00, array(array($cursoId, null, 120.00)), null, null, 'aprovado');
    $svc->sincronizarPedido($pedido);
    $l = sinc_lancamentos($pdo, $pedido);
    expect(count(sinc_por_origem($l, 'venda')))->toBe(1);
    expect((int) $l[0]['conta_id'])->toBe($contaPix);
    expect(count(sinc_por_origem($l, 'taxa_venda')))->toBe(0);
});

it('pedido não confirmado, presente ou de valor zero não gera lançamento', function () use ($svc, $pdo, $cursoId) {
    $aguardando = sinc_pedido($pdo, 50.00, array(array($cursoId, null, 50.00)), null, null, 'aguardando_pagamento', null);
    $zero = sinc_pedido($pdo, 0.00, array(array($cursoId, null, 50.00)), null, null, 'aprovado');
    $presente = sinc_pedido($pdo, 50.00, array(array($cursoId, null, 50.00)), null, null, 'aprovado');
    $pdo->exec('UPDATE pedidos SET is_presente = 1 WHERE id = ' . $presente);
    foreach (array($aguardando, $zero, $presente) as $id) {
        $svc->sincronizarPedido($id);
        expect(count(sinc_lancamentos($pdo, $id)))->toBe(0);
    }
});

describe('Reembolso');

it('lança estorno de R$ 300,00 ligado à receita, com a data do reembolso, e mantém a taxa', function () use ($svc, $pdo, $pedidoGateway) {
    $pdo->exec("UPDATE pedidos SET status = 'reembolsado', updated_at = '2026-11-03 09:00:00' WHERE id = " . $pedidoGateway);
    $pdo->exec("INSERT INTO status_pedidos_historico (pedido_id, status_anterior, status_novo, observacao, created_at) VALUES ($pedidoGateway, 'pago', 'reembolsado', 'teste', '2026-11-02 16:30:00')");
    $svc->sincronizarPedido($pedidoGateway);
    $l = sinc_lancamentos($pdo, $pedidoGateway);
    $receita = sinc_por_origem($l, 'venda')[0];
    $estornos = sinc_por_origem($l, 'estorno_venda');
    expect(count($estornos))->toBe(1);
    expect((float) $estornos[0]['valor'])->toBe(300.0);
    expect($estornos[0]['tipo'])->toBe('despesa');
    expect($estornos[0]['chave_sistema'])->toBe('estornos');
    expect((int) $estornos[0]['estorno_de_id'])->toBe((int) $receita['id']);
    expect($estornos[0]['data_caixa'])->toBe('2026-11-02');
    expect(count(sinc_por_origem($l, 'taxa_venda')))->toBe(1);
    $svc->sincronizarPedido($pedidoGateway);
    expect(count(sinc_por_origem(sinc_lancamentos($pdo, $pedidoGateway), 'estorno_venda')))->toBe(1);
});

it('pedido reembolsado nunca sincronizado ganha receita, taxa e estorno', function () use ($svc, $pdo, $cursoId) {
    $pedido = sinc_pedido($pdo, 200.00, array(array($cursoId, null, 200.00)), 'abacatepay', 'PIX', 'reembolsado');
    $svc->sincronizarPedido($pedido);
    $l = sinc_lancamentos($pdo, $pedido);
    expect(count(sinc_por_origem($l, 'venda')))->toBe(1);
    expect(count(sinc_por_origem($l, 'taxa_venda')))->toBe(1);
    expect(count(sinc_por_origem($l, 'estorno_venda')))->toBe(1);
});

describe('Pendências e importação em lotes');

it('pedido confirmado sem lançamento aparece como pendente e some depois de sincronizar', function () use ($svc, $pdo, $cursoId) {
    $pedido = sinc_pedido($pdo, 80.00, array(array($cursoId, null, 80.00)), null, null, 'aprovado', '2026-10-20 10:00:00');
    expect(in_array($pedido, $svc->idsPendentes('2026-10-01', 0, 100000), true))->toBeTrue();
    $svc->sincronizarPedido($pedido);
    expect(in_array($pedido, $svc->idsPendentes('2026-10-01', 0, 100000), true))->toBeFalse();
});

it('importação em lotes interrompida e retomada não duplica', function () use ($svc, $pdo, $cursoId) {
    $ids = array();
    for ($i = 0; $i < 5; $i++) {
        $ids[] = sinc_pedido($pdo, 10.00 + $i, array(array($cursoId, null, 10.00 + $i)), null, null, 'aprovado', '2031-01-0' . ($i + 1) . ' 10:00:00');
    }
    // Primeiro lote de 2 e "interrupção".
    $lote = $svc->importarLote('2031-01-01', 0, 2);
    expect($lote['processados'])->toBe(2);
    expect($lote['terminou'])->toBeFalse();
    // Recomeça do zero com a mesma data, até o fim.
    $ultimo = 0;
    do {
        $lote = $svc->importarLote('2031-01-01', $ultimo, 2);
        $ultimo = $lote['ultimo_id'];
    } while (!$lote['terminou']);
    foreach ($ids as $id) {
        expect(count(sinc_por_origem(sinc_lancamentos($pdo, $id), 'venda')))->toBe(1);
    }
});

describe('Caminhos de confirmação e reembolso chamam a sincronização depois do commit');

$caminhos = array(
    array('app/Services/PedidoService.php', 'confirmarPagamentoGateway'),
    array('app/Services/PedidoService.php', 'registrarReembolsoGateway'),
    array('app/Services/PedidoService.php', 'registrarStatus'),
    array('app/Services/PedidoService.php', 'aprovarPedido'),
    array('app/Services/PedidoService.php', 'reverterCancelamento'),
    array('app/Services/ComprovantePixService.php', 'aprovar'),
);
foreach ($caminhos as $caminho) {
    it($caminho[1], function () use ($caminho) {
        $fonte = file_get_contents(BASE_PATH . '/' . $caminho[0]);
        if (!preg_match('/function ' . preg_quote($caminho[1], '/') . '\s*\(/', $fonte, $m, PREG_OFFSET_CAPTURE)) {
            throw new RuntimeException('método não encontrado');
        }
        $inicio = $m[0][1];
        $proximo = preg_match('/\n    (public|private|protected) function /', $fonte, $n, PREG_OFFSET_CAPTURE, $inicio + 10) ? $n[0][1] : strlen($fonte);
        $corpo = substr($fonte, $inicio, $proximo - $inicio);
        $posSync = strpos($corpo, 'sincronizarPedidoComSeguranca');
        expect($posSync !== false)->toBeTrue();
        $posCommit = strrpos(substr($corpo, 0, $posSync), 'commit()');
        $posTransacao = strrpos(substr($corpo, 0, $posSync), 'inTransaction()');
        expect($posCommit !== false || $posTransacao !== false)->toBeTrue();
    });
}

exit(testes_resumo());
