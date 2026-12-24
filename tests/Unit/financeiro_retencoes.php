<?php

/**
 * Retenções informativas e espelho de RPA (openspec/changes/financeiro-rpa-retencoes).
 *
 * O QUE ESTE TESTE PROTEGE (cenários da spec)
 *   - tabela 2026: isento pela redução (R$ 4.000), transição (R$ 6.000), INSS no teto, dependentes;
 *   - PJ e sem perfil não calculam;
 *   - espelho grava o cálculo e é regerado (não duplica) depois de mudar o perfil;
 *   - relatório agrupa por professor e avisa quem está sem perfil; vigência inválida é recusada.
 *
 * Banco: migrations até a 092. Transação revertida; competência 2036-07.
 *   docker exec desbloqueia-app-1 php tests/Unit/financeiro_retencoes.php
 */

require_once __DIR__ . '/_bootstrap.php';

use App\Services\RetencaoService;

$pdo = testes_conectar_banco();
try {
    $pdo->query('SELECT inss_estimado FROM rpa_espelhos LIMIT 1');
    $usuarios = $pdo->query('SELECT id FROM usuarios ORDER BY id LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);
    if (count($usuarios) < 2) {
        throw new RuntimeException('sem usuários');
    }
} catch (Throwable $e) {
    echo "SKIP: precisa da migration 092 e de dois usuários.\n";
    exit(0);
}

$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});
$_SESSION = array();
list($profPf, $profSem) = array_map('intval', $usuarios);
$pdo->exec('DELETE FROM professores_fiscal WHERE usuario_id IN (' . $profPf . ', ' . $profSem . ')');
$pdo->prepare('INSERT INTO professores_fiscal (usuario_id, tipo_pessoa, cpf, razao_social, aliquota_retencao, dependentes_irrf, status, created_at)
               VALUES (:u, "pf", "12345678909", "Professor PF teste", 0, 0, "ativo", NOW())')->execute(array('u' => $profPf));

$svc = new RetencaoService();
$pf = array('tipo_pessoa' => 'pf', 'dependentes_irrf' => 0, 'inss_teto_outra_fonte' => 0, 'iss_aliquota' => 0);

describe('Cálculo com a tabela 2026');

it('R$ 4.000: INSS 440 e IRRF zerado pela redução (Scenario: Rendimento isento pela redução)', function () use ($svc, $pf) {
    $c = $svc->calcular(4000, $pf, '2026-08');
    expect($c['aplicavel'])->toBeTrue();
    expect($c['inss'])->toBe(440.0);
    expect($c['metodo_deducao'])->toBe('simplificado');
    expect($c['irrf_tabela'] > 0)->toBeTrue();
    expect($c['irrf'])->toBe(0.0);
    expect($c['liquido'])->toBe(3560.0);
});

it('R$ 6.000: tabela sobre 5.340 menos a redução de transição (Scenario: Rendimento na faixa de transição)', function () use ($svc, $pf) {
    $c = $svc->calcular(6000, $pf, '2026-08');
    expect($c['inss'])->toBe(660.0);
    expect($c['base_irrf'])->toBe(5340.0);
    expect($c['irrf_tabela'])->toBe(559.77);          // 5.340 × 27,5% − 908,73
    expect($c['reducao'])->toBe(179.75);              // 978,62 − 0,133145 × 6.000
    expect($c['irrf'])->toBe(380.02);
});

it('R$ 10.000: INSS limitado ao teto e sem redução (Scenario: INSS no teto)', function () use ($svc, $pf) {
    $c = $svc->calcular(10000, $pf, '2026-08');
    expect($c['inss'])->toBe(932.31);                 // 11% de 8.475,55
    expect($c['reducao'])->toBe(0.0);
    expect($c['inss_patronal'])->toBe(2000.0);
});

it('dependentes e INSS em outra fonte entram no cálculo', function () use ($svc, $pf) {
    $c = $svc->calcular(6000, array_merge($pf, array('dependentes_irrf' => 2)), '2026-08');
    expect($c['base_irrf'])->toBe(round(6000 - 660 - 2 * 189.59, 2));
    $c = $svc->calcular(6000, array_merge($pf, array('inss_teto_outra_fonte' => 1)), '2026-08');
    expect($c['inss'])->toBe(0.0);
});

it('PJ e sem perfil não calculam (Scenario: Professor PJ)', function () use ($svc) {
    $c = $svc->calcular(6000, array('tipo_pessoa' => 'pj'), '2026-08');
    expect($c['aplicavel'])->toBe(false);
    expect($c['motivo'])->toContain('pessoa jurídica');
    expect($svc->calcular(6000, null, '2026-08')['aplicavel'])->toBe(false);
});

it('competência antes da primeira vigência não tem tabela', function () use ($svc, $pf) {
    $c = $svc->calcular(6000, $pf, '2019-01');
    expect($c['aplicavel'])->toBe(false);
    expect($c['motivo'])->toContain('tabela de retenção vigente');
});

describe('Espelho e relatório');

$pdo->prepare('INSERT INTO apuracoes_mensais (competencia, data_inicio, data_fim, base_bruta, base_liquida, status, created_at) VALUES ("2036-07", "2036-07-01", "2036-07-31", 20000, 20000, "fechada", NOW())')->execute();
$apId = (int) $pdo->lastInsertId();
$repasse = function ($usuario, $bruto) use ($pdo, $apId) {
    $pdo->prepare('INSERT INTO repasses_professores (apuracao_id, usuario_id, tipo_fiscal, percentual, base_liquida, valor_bruto, retencao_percentual, valor_retenido, valor_liquido, documento_obrigatorio, status, competencia, created_at)
                   VALUES (:a, :u, "pf", 30, :b, :b, 0, 0, :b, 0, "pendente", "2036-07", NOW())')->execute(array('a' => $apId, 'u' => $usuario, 'b' => $bruto));

    return (int) $pdo->lastInsertId();
};
$repPf = $repasse($profPf, 6000);
$repasse($profSem, 1000);

it('o espelho grava o cálculo e é regerado sem duplicar (Scenario: Regerar após mudar o perfil)', function () use ($svc, $pdo, $repPf, $profPf) {
    $r = $svc->regerarEspelhosDaCompetencia('2036-07');
    expect($r['ok'])->toBeTrue();
    expect($r['quantidade'])->toBe(2);
    $irrf = (float) $pdo->query('SELECT irrf_estimado FROM rpa_espelhos WHERE repasse_professor_id = ' . $repPf . ' AND deleted_at IS NULL')->fetchColumn();
    expect($irrf)->toBe(380.02);

    $pdo->exec('UPDATE professores_fiscal SET dependentes_irrf = 2 WHERE usuario_id = ' . $profPf);
    $svc->regerarEspelhosDaCompetencia('2036-07');
    expect((int) $pdo->query('SELECT COUNT(*) FROM rpa_espelhos WHERE repasse_professor_id = ' . $repPf . ' AND deleted_at IS NULL')->fetchColumn())->toBe(1);
    $irrf2 = (float) $pdo->query('SELECT irrf_estimado FROM rpa_espelhos WHERE repasse_professor_id = ' . $repPf . ' AND deleted_at IS NULL')->fetchColumn();
    expect($irrf2 < $irrf)->toBeTrue();

    $arquivo = $pdo->query('SELECT arquivo_caminho FROM rpa_espelhos WHERE repasse_professor_id = ' . $repPf)->fetchColumn();
    $html = file_get_contents(BASE_PATH . '/storage/private_uploads/' . $arquivo);
    expect($html)->toContain('Como foi calculado');
    expect($html)->toContain('Valores informativos');
    @unlink(BASE_PATH . '/storage/private_uploads/' . $arquivo);
});

it('relatório por professor, com aviso de quem está sem perfil (Scenario: Professor sem perfil fiscal)', function () use ($svc, $profSem) {
    $r = $svc->relatorio('2036-07');
    expect(count($r['linhas']))->toBe(2);
    expect($r['sem_perfil'])->toBe(1);
    $sem = null;
    foreach ($r['linhas'] as $l) {
        if ($l['usuario_id'] === $profSem) {
            $sem = $l;
        }
    }
    expect($sem['calculo']['aplicavel'])->toBe(false);
    expect($r['totais']['bruto'])->toBe(7000.0);
    expect(implode('', $svc->relatorioCsv($r)))->toContain('Professor PF teste');
});

it('salvar vigência valida as faixas', function () use ($svc) {
    $r = $svc->salvarTabela(array('vigencia_inicio' => '2037-01', 'inss_aliquota' => '11', 'inss_teto' => '9000', 'inss_patronal_aliquota' => '20',
        'irrf_deducao_dependente' => '190', 'irrf_desconto_simplificado' => '600', 'reducao_fator' => '0',
        'faixa_ate' => array('3000', '2000'), 'faixa_aliquota' => array('0', '10'), 'faixa_deducao' => array('0', '100')));
    expect($r['ok'])->toBe(false);
    $r = $svc->salvarTabela(array('vigencia_inicio' => '2037-01', 'inss_aliquota' => '11', 'inss_teto' => '9000', 'inss_patronal_aliquota' => '20',
        'irrf_deducao_dependente' => '190', 'irrf_desconto_simplificado' => '600', 'reducao_fator' => '0',
        'faixa_ate' => array('3000', ''), 'faixa_aliquota' => array('0', '10'), 'faixa_deducao' => array('0', '300')));
    expect($r['ok'])->toBeTrue();
    expect($svc->vigente('2037-05')['inss_teto'])->toBe(9000.0);
    expect($svc->vigente('2036-12')['vigencia_inicio'])->toBe('2026-01');
});

exit(testes_resumo());
