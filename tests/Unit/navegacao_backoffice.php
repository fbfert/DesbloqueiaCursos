<?php

/**
 * Navegação do backoffice (menu, divisórias, localização e busca).
 *
 *   php tests/Unit/navegacao_backoffice.php
 */

require_once __DIR__ . '/_bootstrap.php';
require_once BASE_PATH . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register(BASE_PATH);

use App\Services\RbacService;
use App\Support\NavegacaoBackoffice;

/** RBAC de mentira: só as permissões passadas. */
class RbacFalsoNav extends RbacService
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
    if ($this->super) {
        return true;
    }
    return (bool) array_intersect($permissions, $this->permissoes);
}

public function userHasPermission($usuarioId, $permissionSlug)
{
    return $this->userHasAnyPermission($usuarioId, array($permissionSlug));
}
}

function nav_todas_telas(array $areas)
{
$telas = array();
foreach ($areas as $area) {
    foreach ($area['divisorias'] as $div) {
        foreach ($div['telas'] as $tela) {
            $telas[] = $tela + array('area' => $area['chave']);
        }
    }
}
return $telas;
}

function nav_hrefs(array $areas)
{
return array_map(function ($t) { return $t['href']; }, nav_todas_telas($areas));
}

describe('NavegacaoBackoffice: admin');
it('todos os links do menu antigo continuam no registro', function () {
    $antigos = array(
        '/admin/dashboard', '/admin/catalogo', '/admin/categorias', '/admin/cursos', '/admin/turmas',
        '/admin/area-curso', '/admin/revisoes', '/admin/academico', '/admin/pedidos', '/admin/inscricoes',
        '/admin/comprovantes-pix', '/admin/cupons', '/admin/promocionais/presentes', '/admin/certificados',
        '/admin/certificados/templates', '/admin/financeiro', '/admin/financeiro/lancamentos',
        '/admin/financeiro/agenda', '/admin/financeiro/recorrencias', '/admin/financeiro/orcamento',
        '/admin/financeiro/relatorios/dre', '/admin/financeiro/regras-repasse', '/admin/financeiro/ajustes-repasse',
        '/admin/financeiro/contas', '/admin/financeiro/favorecidos', '/admin/financeiro/categorias',
        '/admin/financeiro/centros-custo', '/admin/financeiro/taxas', '/admin/financeiro/importar-vendas',
        '/admin/financeiro/conciliacao', '/admin/financeiro/retencoes', '/admin/financeiro/fechamento',
        '/admin/financeiro/exportar-contador', '/admin/financeiro/repasses', '/admin/rateios',
        '/admin/professores-fiscais', '/admin/tutor-norminha', '/admin/tutor-norminha/configuracoes',
        '/admin/tutor-norminha/ia', '/admin/tutor-norminha/telemetria', '/admin/paginas', '/admin/frontend/modulos',
        '/admin/frontend/menus', '/admin/avisos', '/admin/emails', '/admin/emails/modelos', '/admin/usuarios',
        '/admin/permissoes', '/admin/rbac', '/admin/configuracoes-globais', '/admin/configuracoes-pagamento',
        '/admin/checkout-rapido',
        // Telas que não estavam no menu e viram subabas.
        '/admin/pedidos/excluidos', '/admin/pedidos/recuperacao', '/admin/emails/fila', '/admin/certificados/retidos',
        '/admin/configuracoes-globais/certificados', '/admin/configuracoes-globais/financeiro',
        '/admin/configuracoes-globais/frontend', '/admin/configuracoes-globais/seguranca',
        '/admin/financeiro/relatorios/fluxo-caixa', '/admin/financeiro/relatorios/cursos',
        '/admin/financeiro/relatorios/centros-custo', '/admin/financeiro/conciliacao/regras',
        '/admin/financeiro/retencoes/tabelas', '/admin/cupons/resumo', '/admin/turmas/emails',
        '/admin/avisos/alunos', '/admin/financeiro/extrato-professor',
    );
    $nav = new NavegacaoBackoffice(new RbacFalsoNav(array(), true));
    $hrefs = nav_hrefs($nav->areas('admin'));
    $faltando = array_values(array_diff($antigos, $hrefs));
    expect($faltando)->toBe(array());
    expect(in_array('/admin/manual', $hrefs, true))->toBeFalse();
});

it('são 11 áreas na ordem do desenho', function () {
    $nav = new NavegacaoBackoffice(new RbacFalsoNav(array(), true));
    $chaves = array_map(function ($a) { return $a['chave']; }, $nav->areas('admin'));
    expect($chaves)->toBe(array('painel', 'cursos', 'turmas', 'certificados', 'vendas', 'financeiro',
        'comunicacao', 'norminha', 'site', 'acessos', 'ajustes'));
});

it('financeiro tem as cinco divisórias', function () {
    $nav = new NavegacaoBackoffice(new RbacFalsoNav(array(), true));
    foreach ($nav->areas('admin') as $area) {
        if ($area['chave'] === 'financeiro') {
            $rotulos = array_map(function ($d) { return $d['rotulo']; }, $area['divisorias']);
            expect($rotulos)->toBe(array('Visão geral', 'Movimento', 'Repasses', 'Relatórios', 'Cadastros'));
        }
    }
});

it('só pedidos.ver vê Painel, Inscrições (em Turmas) e Vendas', function () {
    $nav = new NavegacaoBackoffice(new RbacFalsoNav(array('pedidos.ver')));
    $menu = $nav->menu('admin', 1);
    $chaves = array_map(function ($a) { return $a['chave']; }, $menu);
    expect($chaves)->toBe(array('painel', 'turmas', 'vendas'));
    expect(nav_hrefs(array($menu[1])))->toBe(array('/admin/inscricoes'));
    $hrefs = nav_hrefs($menu);
    expect(in_array('/admin/pedidos/excluidos', $hrefs, true))->toBeFalse();
    expect(in_array('/admin/cupons', $hrefs, true))->toBeFalse();
    expect(in_array('/admin/pedidos', $hrefs, true))->toBeTrue();
    expect($menu[2]['href'])->toBe('/admin/pedidos');
});

it('superadmin vê as 11', function () {
    $nav = new NavegacaoBackoffice(new RbacFalsoNav(array(), true));
    expect(count($nav->menu('admin', 1)))->toBe(11);
});

it('permissão de cada tela confere com o middleware da rota', function () {
    $rotas = file_get_contents(BASE_PATH . '/routes/web.php');
    $nav = new NavegacaoBackoffice(new RbacFalsoNav(array(), true));
    $erros = array();
    foreach (nav_todas_telas($nav->areas('admin')) as $tela) {
        $path = (string) parse_url($tela['href'], PHP_URL_PATH);
        if (!preg_match('#\$app->get\(\'' . preg_quote($path, '#') . '\',[^\n]*#', $rotas, $m)) {
            $erros[] = 'sem rota: ' . $path;
            continue;
        }
        if (preg_match('/permission:([a-z0-9_.]+)/', $m[0], $p)) {
            // Tela pode ser mais restrita que a rota (ex.: menu antigo pedia .gerenciar onde a rota pede .ver).
        $aceitas = array($p[1], preg_replace('/\.ver$/', '.gerenciar', $p[1]));
        if (!array_intersect($aceitas, $tela['permissoes'])) {
                $erros[] = $path . ' exige ' . $p[1];
            }
        } elseif (!empty($tela['permissoes'])) {
            // Rota sem permissão no middleware: a tela pode filtrar, mas não pode exigir algo que a rota não exige
            // sem ser a permissão que o menu antigo já usava.
        }
    }
    expect($erros)->toBe(array());
});

it('localizar marca detalhe pelo prefixo', function () {
    $nav = new NavegacaoBackoffice(new RbacFalsoNav(array(), true));
    $menu = $nav->menu('admin', 1);

    $l = $nav->localizar('admin', '/admin/pedidos/show?id=9', $menu);
    expect($l['area'])->toBe('vendas');
    expect($l['tela'])->toBe('/admin/pedidos');

    $l = $nav->localizar('admin', '/admin/financeiro/lancamentos/editar', $menu);
    expect($l['area'])->toBe('financeiro');
    expect($l['divisoria'])->toBe(1);

    $l = $nav->localizar('admin', '/admin/financeiro', $menu);
    expect($l['divisoria'])->toBe(0);

    $l = $nav->localizar('admin', '/admin/rota-inexistente', $menu);
    expect($l['area'])->toBe(null);

    $l = $nav->localizar('admin', '/admin/financeiro/relatorios/fluxo-caixa', $menu);
    expect($l['tela'])->toBe('/admin/financeiro/relatorios/fluxo-caixa');
    expect(count($l['migalhas']) >= 2)->toBeTrue();
});

it('busca não traz tela sem permissão e traz o manual', function () {
    $nav = new NavegacaoBackoffice(new RbacFalsoNav(array('pedidos.ver')));
    $indice = $nav->indiceBusca('admin', 1);
    $fin = array_filter($indice, function ($i) { return strpos($i['href'], '/admin/financeiro') === 0; });
    expect(count($fin))->toBe(0);
    $manual = array_filter($indice, function ($i) { return $i['tipo'] === 'manual'; });
    expect(count($manual) > 0)->toBeTrue();
});

it('índice de busca traz rótulos com acento e só links internos', function () {
    $nav = new NavegacaoBackoffice(new RbacFalsoNav(array(), true));
    $indice = $nav->indiceBusca('admin', 1);
    $temLancamentos = false;
    foreach ($indice as $i) {
        expect($i['rotulo'] !== '' && $i['caminho'] !== '')->toBeTrue();
        expect(strpos($i['href'], '/admin/'))->toBe(0);
        if ($i['rotulo'] === 'Lançamentos') {
            $temLancamentos = true;
        }
    }
    expect($temLancamentos)->toBeTrue();
});
describe('Revisor e professor no Fichário');

it('revisor: menu traz os cursos dele e localizar marca a área de cursos', function () {
    $nav = new NavegacaoBackoffice(new RbacFalsoNav(array(), false));
    $menu = $nav->menu('revisor', 1, array(array('id' => 5, 'nome' => 'NR-35')));
    $hrefs = array();
    foreach ($menu as $area) {
        foreach ($area['divisorias'] as $div) {
            foreach ($div['telas'] as $tela) {
                $hrefs[] = $tela['href'];
            }
        }
    }
    expect(in_array('/revisor/curso?curso_id=5', $hrefs, true))->toBeTrue();
    expect(in_array('/revisor', $hrefs, true))->toBeTrue();
    $local = $nav->localizar('revisor', '/revisor/curso', $menu);
    $area = null;
    foreach ($menu as $a) {
        if ($a['chave'] === $local['area']) {
            $area = $a;
        }
    }
    expect($area['rotulo'])->toBe('Cursos em revisão');
    expect($local['tela'])->toBe('/revisor/curso?curso_id=5');
});

it('revisor sem cursos: só o painel, e a busca só tem telas dele', function () {
    $nav = new NavegacaoBackoffice(new RbacFalsoNav(array(), false));
    expect(count($nav->menu('revisor', 1, array())))->toBe(1);
    foreach ($nav->indiceBusca('revisor', 1, array(array('id' => 5, 'nome' => 'NR-35'))) as $item) {
        expect(strpos($item['href'], '/revisor'))->toBe(0);
        expect($item['tipo'])->toBe('tela');
    }
});

it('revisor com dois cursos: marca o curso aberto pela querystring', function () {
    $nav = new NavegacaoBackoffice(new RbacFalsoNav(array(), false));
    $menu = $nav->menu('revisor', 1, array(array('id' => 5, 'nome' => 'NR-35'), array('id' => 7, 'nome' => 'NR-10')));
    expect($nav->localizar('revisor', '/revisor/curso?curso_id=7', $menu)['tela'])->toBe('/revisor/curso?curso_id=7');
    expect($nav->localizar('revisor', '/revisor/curso/item?curso_id=7&item=3', $menu)['tela'])->toBe('/revisor/curso?curso_id=7');
    $super = new NavegacaoBackoffice(new RbacFalsoNav(array(), true));
    expect($super->localizar('admin', '/admin/financeiro/lancamentos/editar?id=3', $super->menu('admin', 1))['tela'])->toBe('/admin/financeiro/lancamentos');
});

it('professor só com area_curso.professor.ver vê Painel e Área do curso', function () {
    $nav = new NavegacaoBackoffice(new RbacFalsoNav(array('area_curso.professor.ver'), false));
    $menu = $nav->menu('professor', 1);
    $chaves = array();
    foreach ($menu as $a) {
        $chaves[] = $a['chave'];
    }
    expect($chaves)->toBe(array('painel', 'area-curso'));
    $local = $nav->localizar('professor', '/professor/area-curso/conteudo/avaliacao/corrigir?id=4', $menu);
    expect($local['area'])->toBe('area-curso');
    expect($local['tela'])->toBe('/professor/area-curso/conteudo/avaliacoes/pendentes');
    expect($nav->localizar('professor', '/professor/area-curso?curso_id=2', $menu)['tela'])->toBe('/professor/area-curso');
    // Participantes e material são dados/download do contexto de um curso, não telas de menu.
    expect($nav->localizar('professor', '/professor/area-curso/participantes?curso_id=2', $menu)['tela'])->toBe('/professor/area-curso');
    $hrefs = array();
    foreach (nav_todas_telas($nav->areas('professor')) as $t) {
        $hrefs[] = $t['href'];
    }
    expect(in_array('/professor/area-curso/participantes', $hrefs, true))->toBeFalse();
    expect(in_array('/professor/area-curso/material', $hrefs, true))->toBeFalse();
    expect(in_array('/professor/financeiro/rpa', $hrefs, true))->toBeFalse();
    $fin = new NavegacaoBackoffice(new RbacFalsoNav(array('financeiro.professor.ver'), false));
    $menuFin = $fin->menu('professor', 1);
    expect($fin->localizar('professor', '/professor/financeiro/rpa?id=3', $menuFin)['tela'])->toBe('/professor/financeiro');
});

it('professor: permissão de cada tela confere com a rota', function () {
    $rotas = file_get_contents(BASE_PATH . '/routes/web.php');
    $nav = new NavegacaoBackoffice(new RbacFalsoNav(array(), true));
    $erros = array();
    foreach (nav_todas_telas($nav->areas('professor')) as $tela) {
        $path = (string) parse_url($tela['href'], PHP_URL_PATH);
        if (!preg_match('#\$app->get\(\'' . preg_quote($path, '#') . '\',[^\n]*#', $rotas, $m)) {
            $erros[] = 'sem rota: ' . $path;
            continue;
        }
        $exigida = preg_match('/permission:([a-z0-9_.]+)/', $m[0], $p) ? array($p[1]) : array();
        if ($exigida !== $tela['permissoes']) {
            $erros[] = $path . ' rota=' . implode(',', $exigida) . ' tela=' . implode(',', $tela['permissoes']);
        }
    }
    expect($erros)->toBe(array());
});

it('professor: shell comum renderiza com o menu do professor', function () {
    expect(is_file(BASE_PATH . '/resources/views/professor/_shell.php'))->toBeTrue();
    $layout = file_get_contents(BASE_PATH . '/resources/views/layout.php');
    expect(strpos($layout, "resources/views/professor/_shell.php") !== false)->toBeTrue();
});

/** RBAC de mentira que conta as consultas. */
class RbacContadorNav extends RbacFalsoNav
{
public $chamadas = 0;

public function userHasAnyPermission($usuarioId, array $permissions)
{
    $this->chamadas++;
    return parent::userHasAnyPermission($usuarioId, $permissions);
}
}

describe('Correções da revisão final');

it('revisor: tela de revisão de item marca o curso do item', function () {
    $cursos = array(array('id' => 5, 'nome' => 'Direito Civil'), array('id' => 7, 'nome' => 'Processo Civil'));
    $nav = new NavegacaoBackoffice(new RbacFalsoNav(array(), false));
    $menu = $nav->menu('revisor', 1, $cursos);
    foreach (array('/revisor/conteudo?item_id=3', '/revisor/questoes?item_id=3') as $uri) {
        $local = $nav->localizar('revisor', NavegacaoBackoffice::uriRevisor($uri, 7), $menu);
        expect($local['tela'])->toBe('/revisor/curso?curso_id=7');
        expect(count($local['migalhas']) > 0)->toBeTrue();
    }
    expect(NavegacaoBackoffice::uriRevisor('/revisor', 0))->toBe('/revisor');
    expect(NavegacaoBackoffice::uriRevisor('/revisor/curso?curso_id=5', 7))->toBe('/revisor/curso?curso_id=5');
});

it('admin: menu e busca consultam cada conjunto de permissões uma vez só', function () {
    $rbac = new RbacContadorNav(array('pedidos.ver', 'financeiro.ver'), false);
    $nav = new NavegacaoBackoffice($rbac);
    $distintos = array();
    foreach (nav_todas_telas($nav->areas('admin')) as $tela) {
        if ($tela['permissoes']) {
            $p = $tela['permissoes'];
            sort($p);
            $distintos[implode('|', $p)] = true;
        }
    }
    $nav->menu('admin', 1);
    $nav->indiceBusca('admin', 1);
    $nav->menu('admin', 1);
    $capitulosComPermissao = 0;
    foreach (\App\Support\ManualAdmin::capitulos() as $meta) {
        if (!empty($meta['permissoes'])) {
            $capitulosComPermissao++;
        }
    }
    expect($rbac->chamadas <= count($distintos) + $capitulosComPermissao)->toBeTrue();
});

it('manual: títulos para a busca saem sem converter o markdown', function () {
    $manual = new \App\Services\ManualAdminService(new RbacFalsoNav(array('pedidos.ver'), false));
    $esperado = array();
    foreach ($manual->indice(1, false) as $cap) {
        $esperado[] = array('slug' => $cap['slug'], 'titulo' => $cap['titulo'], 'tem_acesso' => $cap['tem_acesso']);
    }
    expect($manual->titulos(1))->toBe($esperado);
});

exit(testes_resumo());
