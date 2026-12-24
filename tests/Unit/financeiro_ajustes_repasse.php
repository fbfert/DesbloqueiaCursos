<?php

/**
 * Ajuste de repasse por reembolso (openspec/changes/financeiro-estornos-repasse).
 *
 * O QUE ESTE TESTE PROTEGE (cenários da spec)
 *   - reembolso depois dos repasses cria ajuste com a parte líquida do professor; idempotente;
 *   - reembolso antes dos repasses não cria ajuste;
 *   - a geração de repasses desconta os ajustes (total e parcial, com o resto pendente);
 *   - dispensa exige justificativa e tira o ajuste do desconto.
 *
 * Banco: migrations até a 088. Transação revertida; competências 2036-09 a 2036-12, sem dados reais.
 *   docker exec desbloqueia-app-1 php tests/Unit/financeiro_ajustes_repasse.php
 */

require_once __DIR__ . '/_bootstrap.php';

use App\Services\AjusteRepasseService;
use App\Services\RepasseProfessorService;

$pdo = testes_conectar_banco();
try {
    $pdo->query('SELECT valor_ajustes FROM repasses_professores LIMIT 1');
    $pdo->query('SELECT id FROM fin_ajustes_repasse LIMIT 1');
    $cursoId = (int) $pdo->query('SELECT id FROM cursos_eventos ORDER BY id LIMIT 1')->fetchColumn();
    $profId = (int) $pdo->query('SELECT id FROM usuarios ORDER BY id LIMIT 1')->fetchColumn();
    if ($cursoId <= 0 || $profId <= 0) {
        throw new RuntimeException('sem dados');
    }
} catch (Throwable $e) {
    echo "SKIP: precisa da migration 088, de um curso e de um usuário.\n";
    exit(0);
}

$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});
$_SESSION = array();
// Ajustes reais pendentes do usuário não podem interferir (ficam dispensados dentro da transação).
$pdo->prepare('UPDATE fin_ajustes_repasse SET status = "dispensado" WHERE usuario_id = :u AND status = "pendente"')->execute(array('u' => $profId));

$seq = 0;
/** Pedido com um item, confirmado na data indicada. */
$pedido = function ($valor, $aprovadoEm, $status) use ($pdo, $cursoId, &$seq) {
    $seq++;
    $pdo->prepare('INSERT INTO pedidos (codigo, status, total, subtotal, desconto_total, aprovado_em, created_at, updated_at)
                   VALUES (:c, :s, :t, :t, 0, :a, :a, NOW())')
        ->execute(array('c' => 'TAJ' . $seq . '-' . mt_rand(1000, 9999), 's' => $status, 't' => $valor, 'a' => $aprovadoEm));
    $id = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO pedido_itens (pedido_id, curso_evento_id, valor_total, quantidade, created_at) VALUES (:p, :c, :v, 1, NOW())')
        ->execute(array('p' => $id, 'c' => $cursoId, 'v' => $valor));

    return array($id, (int) $pdo->lastInsertId());
};
/** Apuração com um rateio (base, líquido do professor) e, opcionalmente, o repasse gerado. */
$apuracao = function ($competencia, $base, $liquido, $comRepasse) use ($pdo, $cursoId, $profId) {
    $pdo->prepare('DELETE FROM apuracoes_mensais WHERE competencia = :c')->execute(array('c' => $competencia));
    $pdo->prepare('INSERT INTO apuracoes_mensais (competencia, data_inicio, data_fim, base_bruta, base_liquida, status, created_at)
                   VALUES (:c, :i, :f, :b, :b, "fechada", NOW())')
        ->execute(array('c' => $competencia, 'i' => $competencia . '-01', 'f' => date('Y-m-t', strtotime($competencia . '-01')), 'b' => $base));
    $apId = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO cursos_rateio (apuracao_id, curso_evento_id, turma_id, competencia, base_bruta, base_liquida, percentual_total, valor_rateio_total, status, created_at)
                   VALUES (:a, :c, NULL, :comp, :b, :b, 50, :l, "calculado", NOW())')
        ->execute(array('a' => $apId, 'c' => $cursoId, 'comp' => $competencia, 'b' => $base, 'l' => $liquido));
    $rateioId = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO cursos_rateio_participantes (curso_rateio_id, usuario_id, tipo_fiscal, percentual, valor_base, valor_rateado, retencao_percentual, valor_retenido, valor_liquido, status, created_at)
                   VALUES (:r, :u, "pj", 50, :b, :l, 0, 0, :l, "pendente", NOW())')
        ->execute(array('r' => $rateioId, 'u' => $profId, 'b' => $base, 'l' => $liquido));
    if ($comRepasse) {
        $pdo->prepare('INSERT INTO repasses_professores (apuracao_id, usuario_id, tipo_fiscal, percentual, base_liquida, valor_bruto, retencao_percentual, valor_retenido, valor_liquido, documento_obrigatorio, status, competencia, created_at)
                       VALUES (:a, :u, "pj", 50, :b, :l, 0, 0, :l, 0, "pendente", :c, NOW())')
            ->execute(array('a' => $apId, 'u' => $profId, 'b' => $base, 'l' => $liquido, 'c' => $competencia));
    }

    return $apId;
};
$pendentes = function () use ($pdo, $profId) {
    $s = $pdo->prepare('SELECT COALESCE(SUM(valor), 0) FROM fin_ajustes_repasse WHERE usuario_id = :u AND status = "pendente"');
    $s->execute(array('u' => $profId));

    return round((float) $s->fetchColumn(), 2);
};

$svc = new AjusteRepasseService();

describe('Criação do ajuste');

it('reembolso depois dos repasses cria o ajuste (Scenario: Reembolso depois dos repasses)', function () use ($svc, $pedido, $apuracao, $pendentes) {
    $apuracao('2036-09', 100, 50, true);
    list($pid) = $pedido(100, '2036-09-10 10:00:00', 'reembolsado');
    expect($svc->gerarParaPedido($pid))->toBe(1);
    expect($pendentes())->toBe(50.0);
    expect($svc->gerarParaPedido($pid))->toBe(0);
    expect($pendentes())->toBe(50.0);
});

it('pedido que não está reembolsado não gera ajuste', function () use ($svc, $pedido) {
    list($pid) = $pedido(100, '2036-09-11 10:00:00', 'pago');
    expect($svc->gerarParaPedido($pid))->toBe(0);
});

it('não passa do líquido do participante', function () use ($svc, $pedido, $pendentes) {
    list($pid) = $pedido(80, '2036-09-12 10:00:00', 'reembolsado');
    expect($svc->gerarParaPedido($pid))->toBe(0);
    expect($pendentes())->toBe(50.0);
});

it('reembolso antes dos repasses não cria ajuste (Scenario: Reembolso antes dos repasses)', function () use ($svc, $pedido, $apuracao) {
    $apuracao('2036-10', 100, 50, false);
    list($pid) = $pedido(100, '2036-10-10 10:00:00', 'reembolsado');
    expect($svc->gerarParaPedido($pid))->toBe(0);
});

describe('Desconto na geração dos repasses');

it('desconta o ajuste inteiro (Scenario: Desconto total)', function () use ($pdo, $apuracao, $pendentes, $profId) {
    $apId = $apuracao('2036-11', 400, 200, false);
    $r = (new RepasseProfessorService())->gerarRepassesDaApuracao($apId, null);
    expect($r['ok'])->toBeTrue();
    $rep = $pdo->query('SELECT valor_liquido, valor_ajustes FROM repasses_professores WHERE id = ' . (int) $r['repasses_ids'][0])->fetch(PDO::FETCH_ASSOC);
    expect((float) $rep['valor_liquido'])->toBe(150.0);
    expect((float) $rep['valor_ajustes'])->toBe(50.0);
    expect($pendentes())->toBe(0.0);
    $aj = $pdo->query('SELECT status, repasse_id FROM fin_ajustes_repasse WHERE usuario_id = ' . $profId . ' ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    expect($aj['status'])->toBe('descontado');
    expect((int) $aj['repasse_id'])->toBe((int) $r['repasses_ids'][0]);
});

it('desconto parcial deixa o resto pendente (Scenario: Desconto parcial)', function () use ($svc, $pdo, $pedido, $apuracao, $pendentes) {
    // Novo ajuste de 50 (apuração de dez/36 com repasse; pedido reembolsado).
    $apuracao('2036-12', 100, 50, true);
    list($pid) = $pedido(100, '2036-12-05 10:00:00', 'reembolsado');
    expect($svc->gerarParaPedido($pid))->toBe(1);
    $apId = $apuracao('2037-01', 60, 30, false);
    $r = (new RepasseProfessorService())->gerarRepassesDaApuracao($apId, null);
    $rep = $pdo->query('SELECT valor_liquido, valor_ajustes FROM repasses_professores WHERE id = ' . (int) $r['repasses_ids'][0])->fetch(PDO::FETCH_ASSOC);
    expect((float) $rep['valor_liquido'])->toBe(0.0);
    expect((float) $rep['valor_ajustes'])->toBe(30.0);
    expect($pendentes())->toBe(20.0);
});

describe('Dispensa');

it('exige justificativa e tira do desconto (Scenario: Dispensar sem justificativa)', function () use ($svc, $pdo, $pendentes, $profId) {
    $id = (int) $pdo->query('SELECT id FROM fin_ajustes_repasse WHERE usuario_id = ' . $profId . ' AND status = "pendente" ORDER BY id DESC LIMIT 1')->fetchColumn();
    $r = $svc->dispensar($id, '  ');
    expect($r['ok'])->toBe(false);
    expect($pendentes())->toBe(20.0);
    expect($svc->dispensar($id, 'Acordo com o professor')['ok'])->toBeTrue();
    expect($pendentes())->toBe(0.0);
    expect($svc->dispensar($id, 'De novo, não pode')['ok'])->toBe(false);
});

exit(testes_resumo());
