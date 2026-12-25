<?php

namespace App\Support;

use App\Services\ManualAdminService;
use App\Services\RbacService;

/**
 * Registro único da navegação do backoffice (admin, revisor e professor).
 *
 * Uma área tem divisórias (abas no alto da folha); cada divisória tem telas
 * (subabas, quando há mais de uma). O mesmo registro monta o menu lateral,
 * as abas, as migalhas e o índice da busca rápida (Ctrl+K).
 *
 * As permissões de cada tela são as mesmas do menu antigo ou, para telas que
 * não estavam nele, as do middleware da rota. Nada aqui libera acesso: só
 * esconde do menu o que o usuário não poderia abrir.
 */
class NavegacaoBackoffice
{
    /** @var RbacService */
    private $rbac;

    /** @var array<string, bool> Resultado de pode() por usuário e conjunto de permissões, dentro do request. */
    private $podeCache = array();

    /** @var array<string, array> Menu já filtrado por perfil, usuário e cursos, dentro do request. */
    private $menuCache = array();

    public function __construct(?RbacService $rbac = null)
    {
        $this->rbac = $rbac ?: new RbacService();
    }

    /**
     * Registro cru de um perfil.
     *
     * @param array $cursos  Só para o revisor: [['id' => int, 'nome' => string]].
     */
    public function areas($perfil, array $cursos = array())
    {
        if ($perfil === 'revisor') {
            return $this->areasRevisor($cursos);
        }
        if ($perfil === 'professor') {
            return $this->areasProfessor();
        }

        return $this->areasAdmin();
    }

    /** Áreas e telas que o usuário pode abrir; área sem tela permitida some. */
    public function menu($perfil, $usuarioId, array $cursos = array())
    {
        $chave = $perfil . '#' . (int) $usuarioId . '#' . md5(serialize($cursos));
        if (isset($this->menuCache[$chave])) {
            return $this->menuCache[$chave];
        }
        $menu = array();
        foreach ($this->areas($perfil, $cursos) as $area) {
            $divisorias = array();
            foreach ($area['divisorias'] as $div) {
                $telas = array();
                foreach ($div['telas'] as $tela) {
                    if ($this->pode($usuarioId, $tela['permissoes'])) {
                        $telas[] = $tela;
                    }
                }
                if ($telas) {
                    $div['telas'] = $telas;
                    $div['href'] = $telas[0]['href'];
                    $divisorias[] = $div;
                }
            }
            if (!$divisorias) {
                continue;
            }
            $area['divisorias'] = $divisorias;
            $area['href'] = $divisorias[0]['href'];
            $menu[] = $area;
        }

        return $this->menuCache[$chave] = $menu;
    }

    /**
     * Caminho usado para marcar o menu do revisor. As telas de revisão de um
     * item (/revisor/conteudo, /revisor/questoes) não levam curso_id na URL:
     * nelas vale o curso do item, que o controller já conhece.
     */
    public static function uriRevisor($uri, $cursoAtualId)
    {
        $uri = (string) $uri;
        $cursoAtualId = (int) $cursoAtualId;
        $caminho = (string) parse_url($uri, PHP_URL_PATH);
        if ($cursoAtualId > 0 && $caminho !== '/revisor/curso' && strpos($caminho, '/revisor/') === 0) {
            return '/revisor/curso?curso_id=' . $cursoAtualId;
        }

        return $uri;
    }

    /**
     * Área, divisória e tela ativas para um caminho, pelo prefixo mais longo.
     *
     * @return array{area: ?string, divisoria: ?int, tela: ?string, migalhas: array}
     */
    public function localizar($perfil, $path, array $menu)
    {
        $caminho = '/' . trim((string) parse_url((string) $path, PHP_URL_PATH), '/');
        // Desempate: telas com o mesmo caminho (os cursos do revisor) ganham pela querystring.
        $consulta = array();
        parse_str((string) parse_url((string) $path, PHP_URL_QUERY), $consulta);
        $achado = array('area' => null, 'divisoria' => null, 'tela' => null, 'migalhas' => array());
        $tamanho = -1;

        foreach ($menu as $area) {
            foreach ($area['divisorias'] as $i => $div) {
                foreach ($div['telas'] as $tela) {
                    $prefixos = $tela['prefixos'];
                    $prefixos[] = (string) parse_url($tela['href'], PHP_URL_PATH);
                    foreach ($prefixos as $prefixo) {
                        $prefixo = rtrim($prefixo, '/');
                        if ($prefixo === '') {
                            continue;
                        }
                        $pontos = strlen($prefixo) * 2 + ($this->consultaBate($tela['href'], $consulta) ? 1 : 0);
                        if (($caminho === $prefixo || strpos($caminho, $prefixo . '/') === 0) && $pontos > $tamanho) {
                            $tamanho = $pontos;
                            $achado = array(
                                'area' => $area['chave'],
                                'divisoria' => $i,
                                'tela' => $tela['href'],
                                'migalhas' => $this->migalhas($area, $div, $tela),
                            );
                        }
                    }
                }
            }
        }

        return $achado;
    }

    /** A tela tem querystring e todos os parâmetros dela aparecem iguais na URL atual. */
    private function consultaBate($href, array $consulta)
    {
        $daTela = array();
        parse_str((string) parse_url((string) $href, PHP_URL_QUERY), $daTela);
        if (empty($daTela)) {
            return false;
        }
        foreach ($daTela as $chave => $valor) {
            if (!isset($consulta[$chave]) || (string) $consulta[$chave] !== (string) $valor) {
                return false;
            }
        }

        return true;
    }

    /** Itens da busca rápida: telas permitidas e, no admin, capítulos do manual. */
    public function indiceBusca($perfil, $usuarioId, array $cursos = array())
    {
        $indice = array();
        foreach ($this->menu($perfil, $usuarioId, $cursos) as $area) {
            foreach ($area['divisorias'] as $div) {
                foreach ($div['telas'] as $tela) {
                    $caminho = $area['rotulo'];
                    if (count($area['divisorias']) > 1 && $div['rotulo'] !== $tela['rotulo']) {
                        $caminho .= ' › ' . $div['rotulo'];
                    }
                    $indice[] = array(
                        'rotulo' => $tela['rotulo'],
                        'caminho' => $caminho,
                        'href' => $tela['href'],
                        'tipo' => 'tela',
                    );
                }
            }
        }

        if ($perfil === 'admin') {
            $manual = new ManualAdminService($this->rbac);
            foreach ($manual->titulos($usuarioId) as $cap) {
                if (empty($cap['tem_acesso'])) {
                    continue;
                }
                $indice[] = array(
                    'rotulo' => $cap['titulo'],
                    'caminho' => 'Manual',
                    'href' => '/admin/manual/' . $cap['slug'],
                    'tipo' => 'manual',
                );
            }
        }

        return $indice;
    }

    private function pode($usuarioId, array $permissoes)
    {
        if (!$permissoes) {
            return true;
        }
        sort($permissoes);
        $chave = (int) $usuarioId . '#' . implode('|', $permissoes);
        if (!isset($this->podeCache[$chave])) {
            $this->podeCache[$chave] = (bool) $this->rbac->userHasAnyPermission($usuarioId, $permissoes);
        }

        return $this->podeCache[$chave];
    }

    private function migalhas(array $area, array $div, array $tela)
    {
        $m = array(array('rotulo' => $area['rotulo'], 'href' => $area['href']));
        if (count($area['divisorias']) > 1 && $div['rotulo'] !== $area['rotulo']) {
            $m[] = array('rotulo' => $div['rotulo'], 'href' => $div['href']);
        }
        if ($tela['rotulo'] !== $div['rotulo'] || count($m) === 1 && $tela['rotulo'] !== $area['rotulo']) {
            $m[] = array('rotulo' => $tela['rotulo'], 'href' => $tela['href']);
        }

        return $m;
    }

    private static function tela($rotulo, $href, array $permissoes = array(), array $prefixos = array())
    {
        return array('rotulo' => $rotulo, 'href' => $href, 'permissoes' => $permissoes, 'prefixos' => $prefixos);
    }

    private static function div($rotulo, array $telas)
    {
        return array('rotulo' => $rotulo, 'telas' => $telas, 'href' => $telas[0]['href']);
    }

    /** Divisória de uma tela só, com o mesmo rótulo. */
    private static function unica($rotulo, $href, array $permissoes = array(), array $prefixos = array())
    {
        return self::div($rotulo, array(self::tela($rotulo, $href, $permissoes, $prefixos)));
    }

    private static function area($chave, $rotulo, $icone, $grupo, $cor, array $divisorias)
    {
        return array(
            'chave' => $chave,
            'rotulo' => $rotulo,
            'icone' => $icone,
            'grupo' => $grupo,
            'cor' => $cor,
            'href' => $divisorias[0]['href'],
            'divisorias' => $divisorias,
        );
    }

    private function areasAdmin()
    {
        $ver = array('conteudo.ver');
        $fin = array('financeiro.ver');
        $ped = array('pedidos.ver');
        $cfg = array('configuracoes_globais.ver');

        return array(
            self::area('painel', 'Painel', 'casa', '', 'laranja', array(
                self::unica('Painel', '/admin/dashboard'),
            )),
            self::area('cursos', 'Cursos', 'livro', 'ensino', 'laranja', array(
                self::unica('Cursos', '/admin/cursos', $ver),
                self::unica('Catálogo', '/admin/catalogo', $ver),
                self::unica('Categorias', '/admin/categorias', $ver),
                self::unica('Área interna do curso', '/admin/area-curso', array('area_curso.gerenciar')),
                self::unica('Revisões', '/admin/revisoes', array('conteudo.gerenciar')),
            )),
            self::area('turmas', 'Turmas e alunos', 'turma', 'ensino', 'tinta', array(
                self::div('Turmas', array(
                    self::tela('Turmas', '/admin/turmas', $ver),
                    self::tela('E-mails das turmas', '/admin/turmas/emails', $ver),
                )),
                self::unica('Inscrições', '/admin/inscricoes', $ped),
                self::unica('Área acadêmica', '/admin/academico', array('academico.ver')),
            )),
            self::area('certificados', 'Certificados', 'cert', 'ensino', 'verde', array(
                self::div('Emissão', array(
                    self::tela('Emissão', '/admin/certificados', array('certificados.ver')),
                    self::tela('Retidos', '/admin/certificados/retidos', array('certificados.gerenciar')),
                )),
                self::unica('Modelos', '/admin/certificados/templates', array('certificados.ver')),
            )),
            self::area('vendas', 'Vendas', 'carrinho', 'dinheiro', 'laranja', array(
                self::div('Pedidos', array(
                    self::tela('Pedidos', '/admin/pedidos', $ped),
                    self::tela('Pedidos excluídos', '/admin/pedidos/excluidos', array('pedidos.gerenciar')),
                )),
                self::unica('Comprovantes PIX', '/admin/comprovantes-pix', $ped),
                self::unica('Recuperação', '/admin/pedidos/recuperacao', $ped),
                self::div('Cupons', array(
                    self::tela('Cupons', '/admin/cupons', array('cupons.ver')),
                    self::tela('Resumo de usos', '/admin/cupons/resumo', array('cupons.usos.ver')),
                )),
                self::unica('Presentes', '/admin/promocionais/presentes', array('promocionais.presentes.ver')),
            )),
            self::area('financeiro', 'Financeiro', 'cofre', 'dinheiro', 'verde', array(
                self::unica('Visão geral', '/admin/financeiro', $fin),
                self::div('Movimento', array(
                    self::tela('Lançamentos', '/admin/financeiro/lancamentos', $fin),
                    self::tela('Contas a pagar e a receber', '/admin/financeiro/agenda', $fin),
                    self::tela('Recorrentes', '/admin/financeiro/recorrencias', $fin),
                    self::tela('Conciliação bancária', '/admin/financeiro/conciliacao', $fin),
                    self::tela('Regras de conciliação', '/admin/financeiro/conciliacao/regras', $fin),
                    self::tela('Importar vendas', '/admin/financeiro/importar-vendas', array('financeiro.gerenciar')),
                )),
                self::div('Repasses', array(
                    self::tela('Repasses', '/admin/financeiro/repasses', $fin),
                    self::tela('Rateios', '/admin/rateios', $fin),
                    self::tela('Regras de repasse', '/admin/financeiro/regras-repasse', $fin),
                    self::tela('Ajustes de repasse', '/admin/financeiro/ajustes-repasse', $fin),
                    self::tela('Extrato do professor', '/admin/financeiro/extrato-professor', $fin),
                    self::tela('Professores fiscais', '/admin/professores-fiscais', $fin),
                    self::tela('Retenções e RPA', '/admin/financeiro/retencoes', $fin),
                    self::tela('Tabelas de retenção', '/admin/financeiro/retencoes/tabelas', $fin),
                )),
                self::div('Relatórios', array(
                    self::tela('DRE', '/admin/financeiro/relatorios/dre', $fin, array('/admin/financeiro/relatorios')),
                    self::tela('Fluxo de caixa', '/admin/financeiro/relatorios/fluxo-caixa', $fin),
                    self::tela('Por curso', '/admin/financeiro/relatorios/cursos', $fin),
                    self::tela('Por centro de custo', '/admin/financeiro/relatorios/centros-custo', $fin),
                    self::tela('Orçamento', '/admin/financeiro/orcamento', $fin),
                    self::tela('Fechamento', '/admin/financeiro/fechamento', $fin),
                    self::tela('Exportar para o contador', '/admin/financeiro/exportar-contador', $fin),
                )),
                self::div('Cadastros', array(
                    self::tela('Contas', '/admin/financeiro/contas', $fin),
                    self::tela('Fornecedores e favorecidos', '/admin/financeiro/favorecidos', $fin),
                    self::tela('Plano de contas', '/admin/financeiro/categorias', $fin),
                    self::tela('Centros de custo', '/admin/financeiro/centros-custo', $fin),
                    self::tela('Taxas de pagamento', '/admin/financeiro/taxas', $fin),
                )),
            )),
            self::area('comunicacao', 'Comunicação', 'carta', 'conversa', 'tinta', array(
                self::div('Avisos', array(
                    self::tela('Avisos', '/admin/avisos', array('avisos.visualizar')),
                    self::tela('Avisos por aluno', '/admin/avisos/alunos', array('avisos.visualizar')),
                )),
                self::div('E-mails', array(
                    self::tela('E-mails', '/admin/emails', array('emails.ver')),
                    self::tela('Fila de envio', '/admin/emails/fila', array('emails.ver')),
                )),
                self::unica('Modelos de e-mail', '/admin/emails/modelos', array('emails.ver')),
            )),
            self::area('norminha', 'Norminha', 'norminha', 'conversa', 'amarelo', array(
                self::unica('Falas', '/admin/tutor-norminha', $ver),
                self::unica('Configurações', '/admin/tutor-norminha/configuracoes', $ver),
                self::unica('Inteligência artificial', '/admin/tutor-norminha/ia', $ver),
                self::unica('Telemetria', '/admin/tutor-norminha/telemetria', $ver),
            )),
            self::area('site', 'Site', 'site', 'bastidores', 'tinta', array(
                self::unica('Páginas', '/admin/paginas', $ver),
                self::unica('Módulos da home', '/admin/frontend/modulos', array('frontend.modulos.ver')),
                self::unica('Menus', '/admin/frontend/menus', array('frontend.menus.ver')),
            )),
            self::area('acessos', 'Acessos', 'chave', 'bastidores', 'amarelo', array(
                self::unica('Usuários', '/admin/usuarios', array('usuarios.ver')),
                self::unica('Permissões', '/admin/permissoes', array('rbac.permissoes.ver')),
                self::unica('Papéis', '/admin/rbac', array('rbac.dashboard.ver')),
            )),
            self::area('ajustes', 'Ajustes', 'ajuste', 'bastidores', 'apagado', array(
                self::div('Globais', array(
                    self::tela('Gerais', '/admin/configuracoes-globais', $cfg),
                    self::tela('Certificados', '/admin/configuracoes-globais/certificados', $cfg),
                    self::tela('Financeiro', '/admin/configuracoes-globais/financeiro', $cfg),
                    self::tela('Site', '/admin/configuracoes-globais/frontend', $cfg),
                    self::tela('Segurança', '/admin/configuracoes-globais/seguranca', $cfg),
                )),
                self::unica('Pagamento', '/admin/configuracoes-pagamento', array('configuracoes_globais.gerenciar')),
                self::unica('Checkout rápido', '/admin/checkout-rapido', array('configuracoes_globais.gerenciar')),
            )),
        );
    }

    private function areasRevisor(array $cursos)
    {
        $areas = array(
            self::area('painel', 'Painel', 'casa', '', 'laranja', array(
                self::unica('Painel', '/revisor'),
            )),
        );
        if ($cursos) {
            $telas = array();
            foreach ($cursos as $curso) {
                $telas[] = self::tela((string) $curso['nome'], '/revisor/curso?curso_id=' . (int) $curso['id'], array(), array('/revisor/curso'));
            }
            $areas[] = self::area('cursos', 'Cursos em revisão', 'livro', 'revisão', 'tinta', array(
                self::div('Cursos em revisão', $telas),
            ));
        }

        return $areas;
    }

    private function areasProfessor()
    {
        $ac = array('area_curso.professor.ver');
        $fin = array('financeiro.professor.ver');

        return array(
            self::area('painel', 'Painel', 'casa', '', 'laranja', array(
                self::unica('Painel', '/professor/dashboard'),
            )),
            self::area('catalogo', 'Catálogo', 'livro', 'ensino', 'laranja', array(
                self::unica('Catálogo', '/professor/catalogo', array('catalogo.professor.ver')),
            )),
            self::area('area-curso', 'Área do curso', 'turma', 'ensino', 'tinta', array(
                // Participantes e material são dados/download do contexto de um curso (exigem curso_id/material_id):
                // abrem por dentro da tela de cursos, não pelo menu.
                self::unica('Cursos', '/professor/area-curso', $ac, array('/professor/area-curso/participantes', '/professor/area-curso/material', '/professor/area-curso/atividades')),
                self::unica('Avaliações pendentes', '/professor/area-curso/conteudo/avaliacoes/pendentes', $ac, array('/professor/area-curso/conteudo/avaliacao')),
            )),
            self::area('academico', 'Acadêmico', 'cert', 'ensino', 'verde', array(
                self::unica('Acadêmico', '/professor/academico', array('academico.ver')),
            )),
            self::area('financeiro', 'Financeiro', 'cofre', 'dinheiro', 'verde', array(
                // O espelho de RPA exige id: abre pelo extrato.
                self::unica('Extrato', '/professor/financeiro', $fin, array('/professor/financeiro/rpa')),
            )),
        );
    }
}
