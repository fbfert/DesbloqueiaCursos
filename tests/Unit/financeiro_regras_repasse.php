<?php

/**
 * Repasses 2.0 (openspec/changes/financeiro-repasses-v2).
 *
 * O QUE ESTE TESTE PROTEGE (cenários da spec)
 *   - regra por professor aplicada na apuração (40% / 20% de R$ 1.000,00);
 *   - regra acima do teto recusada; turma antes do curso; sem regra = teto dividido igualmente;
 *   - extrato do professor com participações e ajuste descontado;
 *   - ajuste manual descontado no próximo repasse.
 *
 * Banco: migrations até a 089. Transação revertida; competências 2037-03 e 2037-04, sem dados reais.
 *   docker exec desbloqueia-app-1 php tests/Unit/financeiro_regras_repasse.php
 */

require_once __DIR__ . '/_bootstrap.php';

use App\Services\AjusteRepasseService;
use App\Services\RateioService;
use App\Services\RegraRepasseService;
use App\Services\RepasseProfessorService;

$pdo = testes_conectar_banco();
try {
    $pdo->query('SELECT regra_repasse_id FROM cursos_rateio LIMIT 1');
    $turma = $pdo->query('SELECT id, curso_evento_id FROM turmas WHERE deleted_at IS NULL ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    $usuarios = $pdo->query('SELECT id FROM usuarios WHERE deleted_at IS NULL ORDER BY id LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);
    if (!$turma || count($usuarios) < 2) {
        throw new RuntimeException('sem dados');
    }
} catch (Throwable $e) {
    echo "SKIP: precisa da migration 089, de uma turma e de dois usuários.\n";
    exit(0);
}

$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});
$_SESSION = array();
$cursoId = (int) $turma['curso_evento_id'];
$turmaId = (int) $turma['id'];
list($profA, $profB) = array((int) $usuarios[0], (int) $usuarios[1]);
// Isola o teste de regras e ajustes reais.
$pdo->exec('UPDATE fin_regras_repasse SET ativo = 0');
$pdo->prepare('UPDATE fin_ajustes_repasse SET status = "dispensado" WHERE status = "pendente" AND usuario_id IN (:a, :b)')->execute(array('a' => $profA, 'b' => $profB));
$pdo->exec('DELETE FROM apuracoes_mensais WHERE competencia IN ("2037-03", "2037-04")');

$svc = new RegraRepasseService();
$teto = RegraRepasseService::teto();

describe('Distribuição (puro)');

it('sem regra: teto dividido igualmente (Scenario: Sem regra)', function () {
    $d = RegraRepasseService::percentuaisDoGrupo(null, array(array('usuario_id' => 1), array('usuario_id' => 2)), 75);
    expect($d['origem'])->toBe('padrao');
    expect($d['linhas'][0]['percentual'])->toBe(37.5);
    expect($d['linhas'][1]['percentual'])->toBe(37.5);
});

it('regra igual usa o percentual da regra; por professor ignora vinculados', function () {
    $d = RegraRepasseService::percentuaisDoGrupo(array('modo' => 'igual', 'percentual_total' => 50, 'participantes' => array()), array(array('usuario_id' => 1), array('usuario_id' => 2), array('usuario_id' => 3)), 75);
    expect($d['percentual_total'])->toBe(50.0);
    expect($d['linhas'][2]['percentual'])->toBe(16.66);
    $p = RegraRepasseService::percentuaisDoGrupo(array('modo' => 'por_professor', 'percentual_total' => 60, 'participantes' => array(array('usuario_id' => 9, 'percentual' => 40), array('usuario_id' => 8, 'percentual' => 20))), array(), 75);
    expect(count($p['linhas']))->toBe(2);
    expect($p['percentual_total'])->toBe(60.0);
});

it('reduz na proporção quando o teto baixou', function () {
    $p = RegraRepasseService::percentuaisDoGrupo(array('modo' => 'por_professor', 'percentual_total' => 60, 'participantes' => array(array('usuario_id' => 9, 'percentual' => 40), array('usuario_id' => 8, 'percentual' => 20))), array(), 30);
    expect($p['linhas'][0]['percentual'])->toBe(20.0);
    expect($p['percentual_total'])->toBe(30.0);
});

describe('Cadastro');

it('recusa regra acima do teto (Scenario: Regra acima do teto)', function () use ($svc, $cursoId, $teto) {
    $r = $svc->salvar(array('curso_evento_id' => $cursoId, 'modo' => 'igual', 'percentual_total' => (string) ($teto + 5), 'ativo' => '1'));
    expect($r['ok'])->toBe(false);
    expect($r['errors']['percentual_total'])->toContain('teto');
});

it('recusa duas regras ativas para o mesmo curso', function () use ($svc, $cursoId) {
    expect($svc->salvar(array('curso_evento_id' => $cursoId, 'modo' => 'igual', 'percentual_total' => '50', 'ativo' => '1'))['ok'])->toBeTrue();
    $r = $svc->salvar(array('curso_evento_id' => $cursoId, 'modo' => 'igual', 'percentual_total' => '40', 'ativo' => '1'));
    expect($r['ok'])->toBe(false);
});

it('turma antes do curso (Scenario: Turma antes do curso)', function () use ($svc, $cursoId, $turmaId) {
    expect($svc->salvar(array('curso_evento_id' => $cursoId, 'turma_id' => $turmaId, 'modo' => 'igual', 'percentual_total' => '30', 'ativo' => '1'))['ok'])->toBeTrue();
    expect((float) $svc->regraDoGrupo($cursoId, $turmaId)['percentual_total'])->toBe(30.0);
    expect((float) $svc->regraDoGrupo($cursoId, null)['percentual_total'])->toBe(50.0);
    expect((float) $svc->regraDoGrupo($cursoId, 99999999)['percentual_total'])->toBe(50.0);
});

describe('Apuração, extrato e ajuste manual');

$regraPorProfessor = null;
it('apura com percentual por professor (Scenario: Regra com percentual por professor)', function () use ($svc, $pdo, $cursoId, $turmaId, $profA, $profB, &$regraPorProfessor) {
    $r = $svc->salvar(array('curso_evento_id' => $cursoId, 'turma_id' => $turmaId, 'modo' => 'por_professor', 'ativo' => '1',
        'participante_usuario_id' => array($profA, $profB), 'participante_percentual' => array('40', '20,00')),
        (int) $pdo->query('SELECT id FROM fin_regras_repasse WHERE turma_id = ' . $turmaId . ' AND ativo = 1 AND deleted_at IS NULL')->fetchColumn());
    expect($r['ok'])->toBeTrue();
    $regraPorProfessor = $r['id'];
    $pdo->prepare('INSERT INTO pedidos (codigo, status, total, subtotal, desconto_total, aprovado_em, created_at, updated_at) VALUES (:c, "pago", 1000, 1000, 0, "2037-03-10 10:00:00", "2037-03-10 10:00:00", NOW())')
        ->execute(array('c' => 'TRR-' . mt_rand(10000, 99999)));
    $pid = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO pedido_itens (pedido_id, curso_evento_id, turma_id, valor_total, quantidade, created_at) VALUES (:p, :c, :t, 1000, 1, NOW())')
        ->execute(array('p' => $pid, 'c' => $cursoId, 't' => $turmaId));
    $ap = (new RateioService())->apurarCompetencia('2037-03', null);
    expect($ap['ok'])->toBeTrue();
    $rows = $pdo->query('SELECT crp.usuario_id, crp.percentual, crp.valor_rateado, cr.regra_repasse_id FROM cursos_rateio_participantes crp INNER JOIN cursos_rateio cr ON cr.id = crp.curso_rateio_id WHERE cr.apuracao_id = ' . (int) $ap['apuracao_id'] . ' ORDER BY crp.percentual DESC')->fetchAll(PDO::FETCH_ASSOC);
    expect(count($rows))->toBe(2);
    expect((int) $rows[0]['usuario_id'])->toBe($profA);
    expect((float) $rows[0]['valor_rateado'])->toBe(400.0);
    expect((float) $rows[1]['valor_rateado'])->toBe(200.0);
    expect((int) $rows[0]['regra_repasse_id'])->toBe((int) $regraPorProfessor);
});

it('ajuste manual é descontado e aparece no extrato (Scenarios: Ajuste manual / Repasse com ajuste)', function () use ($pdo, $profA) {
    $aj = new AjusteRepasseService();
    expect($aj->criarManual($profA, '10', 'abc')['ok'])->toBe(false);
    expect($aj->criarManual($profA, '100,00', 'Adiantamento de setembro')['ok'])->toBeTrue();
    $apId = (int) $pdo->query('SELECT id FROM apuracoes_mensais WHERE competencia = "2037-03" AND deleted_at IS NULL')->fetchColumn();
    $r = (new RepasseProfessorService())->gerarRepassesDaApuracao($apId, null);
    expect($r['ok'])->toBeTrue();
    $rep = $pdo->query('SELECT valor_liquido, valor_ajustes FROM repasses_professores WHERE apuracao_id = ' . $apId . ' AND usuario_id = ' . $profA)->fetch(PDO::FETCH_ASSOC);
    expect((float) $rep['valor_ajustes'])->toBe(100.0);

    $ext = $aj->extratoProfessor($profA);
    $doMes = null;
    foreach ($ext['repasses'] as $x) {
        if ($x['competencia'] === '2037-03') {
            $doMes = $x;
        }
    }
    expect(count($doMes['participacoes']))->toBe(1);
    expect((float) $doMes['participacoes'][0]['percentual'])->toBe(40.0);
    expect(count($doMes['ajustes']))->toBe(1);
    expect($doMes['ajustes'][0]['motivo'])->toBe('manual');
    expect($ext['total_pendente'])->toBe(0.0);
});

it('líquido do repasse = líquido do rateio − ajuste', function () use ($pdo, $profA) {
    $row = $pdo->query('SELECT rp.valor_liquido, SUM(crp.valor_liquido) AS rateio FROM repasses_professores rp
        INNER JOIN apuracoes_mensais ap ON ap.id = rp.apuracao_id AND ap.competencia = "2037-03"
        INNER JOIN cursos_rateio cr ON cr.apuracao_id = ap.id
        INNER JOIN cursos_rateio_participantes crp ON crp.curso_rateio_id = cr.id AND crp.usuario_id = rp.usuario_id
        WHERE rp.usuario_id = ' . $profA . ' GROUP BY rp.id, rp.valor_liquido')->fetch(PDO::FETCH_ASSOC);
    expect(round((float) $row['rateio'] - 100, 2))->toBe((float) $row['valor_liquido']);
});

exit(testes_resumo());
