<?php

/**
 * Painel inicial do admin: blocos e pendências por permissão.
 *
 *   php tests/Unit/admin_painel.php
 */

require_once __DIR__ . '/_bootstrap.php';
require_once BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register(BASE_PATH);

use App\Services\PainelAdminService;
use App\Services\RbacService;

$pdo = testes_conectar_banco();
try {
    $pdo->query('SELECT 1 FROM fin_extrato_linhas LIMIT 1');
} catch (Throwable $e) {
    echo "SKIP: precisa das migrations do financeiro (085 a 093).\n";
    exit(0);
}

/** RBAC de mentira: só as permissões passadas. */
class RbacFalso extends RbacService
{
    private $permissoes;
    private $super;

    public function __construct(array $permissoes, $super = false)
    {
        $this->permissoes = $permissoes;
        $this->super = $super;
    }

    public function isSuperAdmin($usuarioId)
    {
        return $this->super;
    }

    public function userHasAnyPermission($usuarioId, array $permissions)
    {
        return (bool) array_intersect($permissions, $this->permissoes);
    }
}

$cards = array(
    array('label' => 'Comprovantes em análise', 'value' => '3'),
    array('label' => 'Pedidos pendentes', 'value' => '1.204'),
    array('label' => 'Certificados aptos para emissão', 'value' => '0'),
);
$titulos = function (array $itens) {
    return array_map(function ($i) { return $i['titulo']; }, $itens);
};

describe('Permissões');

it('superadmin vê todas as áreas', function () {
    $p = (new PainelAdminService(new RbacFalso(array(), true)))->permissoes(1);
    expect($p['financeiro'] && $p['pedidos'] && $p['certificados'] && $p['avaliacoes'])->toBeTrue();
});

it('colaborador de vendas não vê o financeiro', function () {
    $p = (new PainelAdminService(new RbacFalso(array('pedidos.ver'))))->permissoes(5);
    expect($p['pedidos'])->toBeTrue();
    expect($p['financeiro'])->toBeFalse();
    expect($p['certificados'])->toBeFalse();
});

it('usuário sem id não tem nada', function () {
    $p = (new PainelAdminService(new RbacFalso(array('financeiro.ver'))))->permissoes(0);
    expect($p['financeiro'])->toBeFalse();
});

describe('Pendências');

it('vendas vê PIX e pedidos, sem itens financeiros', function () use ($cards, $titulos) {
    $s = new PainelAdminService(new RbacFalso(array('pedidos.ver')));
    $itens = $s->pendencias($s->permissoes(5), $cards, 4);
    $t = $titulos($itens);
    expect(in_array('Comprovantes PIX para analisar', $t, true))->toBeTrue();
    expect(in_array('Pedidos pendentes', $t, true))->toBeTrue();
    expect(in_array('Avaliações para corrigir', $t, true))->toBeFalse();
    foreach ($t as $titulo) {
        expect(strpos($titulo, 'Contas a') === false && strpos($titulo, 'extrato') === false)->toBeTrue();
    }
});

it('quantidade com separador de milhar é lida inteira', function () use ($cards) {
    $s = new PainelAdminService(new RbacFalso(array('pedidos.ver')));
    foreach ($s->pendencias($s->permissoes(5), $cards, 0) as $i) {
        if ($i['titulo'] === 'Pedidos pendentes') {
            expect($i['quantidade'])->toBe(1204);
        }
    }
});

it('item zerado não aparece', function () use ($cards, $titulos) {
    $s = new PainelAdminService(new RbacFalso(array('certificados.ver')));
    expect(in_array('Certificados para emitir', $titulos($s->pendencias($s->permissoes(5), $cards, 0)), true))->toBeFalse();
});

it('urgentes vêm primeiro', function () use ($cards) {
    $s = new PainelAdminService(new RbacFalso(array(), true));
    $itens = $s->pendencias($s->permissoes(1), $cards, 2);
    $viuAviso = false;
    foreach ($itens as $i) {
        if ($i['nivel'] === 'aviso') {
            $viuAviso = true;
        }
        if ($i['nivel'] === 'urgente') {
            expect($viuAviso)->toBeFalse();
        }
    }
});

it('conta vencida aparece para o financeiro', function () use ($pdo, $titulos) {
    $pdo->beginTransaction();
    try {
        $conta = (int) $pdo->query('SELECT id FROM fin_contas WHERE arquivada = 0 ORDER BY id LIMIT 1')->fetchColumn();
        $cat = (int) $pdo->query('SELECT id FROM fin_categorias WHERE tipo = "despesa" AND ativa = 1 ORDER BY id LIMIT 1')->fetchColumn();
        if ($conta <= 0 || $cat <= 0) {
            echo "      (sem conta ou categoria de despesa; caso pulado)\n";
            $pdo->rollBack();
            return;
        }
        $pdo->prepare('INSERT INTO fin_lancamentos (tipo, status, origem, conta_id, categoria_id, valor, data_caixa, competencia, descricao, created_at, updated_at)
                       VALUES ("despesa", "previsto", "manual", :c, :cat, 77.70, :d, :m, "teste painel", NOW(), NOW())')
            ->execute(array('c' => $conta, 'cat' => $cat, 'd' => date('Y-m-d', strtotime('-3 days')), 'm' => date('Y-m', strtotime('-3 days'))));
        $s = new PainelAdminService(new RbacFalso(array('financeiro.ver')));
        $t = $titulos($s->pendencias($s->permissoes(5), array(), 0));
        expect(in_array('Contas a pagar vencidas', $t, true))->toBeTrue();
        expect(in_array('Comprovantes PIX para analisar', $t, true))->toBeFalse();
    } finally {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
});

describe('Indicadores');

it('indicadores e série têm o formato esperado', function () {
    $s = new PainelAdminService(new RbacFalso(array(), true));
    $ind = $s->indicadoresFinanceiros();
    expect(is_array($ind))->toBeTrue();
    expect(array_key_exists('saldo', $ind) && array_key_exists('resultado', $ind['mes']))->toBeTrue();
    expect(array_key_exists('quantidade', $ind['pagar_semana']))->toBeTrue();
    $serie = $s->serieMensal(12);
    expect(count($serie))->toBe(12);
    expect($serie[11]['mes'])->toBe(date('Y-m'));
});

describe('Sino de pendências (resumoUrgente)');

/** Painel com pendências fixas e contador de cálculos. */
class PainelSinoFalso extends PainelAdminService
{
    public $calculos = 0;

    protected function calcularPendencias($usuarioId)
    {
        $this->calculos++;
        return array(
            array('quantidade' => 2, 'titulo' => 'Comprovantes PIX para analisar', 'detalhe' => '', 'href' => '/admin/comprovantes-pix', 'nivel' => 'urgente'),
            array('quantidade' => 3, 'titulo' => 'Contas a pagar vencidas', 'detalhe' => '', 'href' => '/admin/financeiro/agenda', 'nivel' => 'urgente'),
            array('quantidade' => 6, 'titulo' => 'Pedidos pendentes', 'detalhe' => '', 'href' => '/admin/pedidos', 'nivel' => 'aviso'),
        );
    }
}

it('resumoUrgente conta só urgentes', function () {
    $_SESSION = array();
    $s = new PainelSinoFalso(new RbacFalso(array(), true));
    $r = $s->resumoUrgente(77);
    expect($r['total'])->toBe(5);
    expect(count($r['itens']))->toBe(2);
    expect($r['itens'][0]['href'])->toBe('/admin/comprovantes-pix');
    expect(array_keys($r['itens'][0]))->toBe(array('quantidade', 'titulo', 'href'));
});

it('resumoUrgente usa o cache da sessão por 5 minutos', function () {
    $_SESSION = array();
    $s = new PainelSinoFalso(new RbacFalso(array(), true));
    $s->resumoUrgente(77);
    $s->resumoUrgente(77);
    expect($s->calculos)->toBe(1);
    $_SESSION['bo_pendencias_77']['em'] = time() - 301;
    $s->resumoUrgente(77);
    expect($s->calculos)->toBe(2);
});

it('resumoUrgente real roda sem erro e só traz urgentes', function () {
    $_SESSION = array();
    $s = new PainelAdminService(new RbacFalso(array(), true));
    $r = $s->resumoUrgente(1);
    expect(is_int($r['total']))->toBeTrue();
    $soma = 0;
    foreach ($r['itens'] as $i) {
        $soma += $i['quantidade'];
        expect(strpos($i['href'], '/admin/'))->toBe(0);
    }
    expect($soma)->toBe($r['total']);
});

exit(testes_resumo());
