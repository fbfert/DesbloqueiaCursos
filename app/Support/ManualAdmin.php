<?php

namespace App\Support;

/**
 * Registro dos capítulos do manual do admin (resources/manual/<slug>.md).
 *
 * Cada capítulo diz:
 *   titulo      como aparece no sumário;
 *   permissoes  as permissões da área (qualquer uma basta); vazio = todos do admin.
 *               Serve só para o aviso "sua conta não acessa esta área": ler o
 *               manual não dá acesso a nada;
 *   rotas       prefixos de caminho do admin que o capítulo cobre, para o botão
 *               "Manual" do topo abrir o capítulo certo.
 */
class ManualAdmin
{
    const PADRAO = 'primeiros-passos';

    public static function capitulos()
    {
        return array(
            'primeiros-passos' => array(
                'titulo' => 'Primeiros passos',
                'permissoes' => array(),
                'rotas' => array('/admin', '/admin/dashboard', '/admin/manual'),
            ),
            'cursos' => array(
                'titulo' => 'Cursos, catálogo e categorias',
                'permissoes' => array('conteudo.ver'),
                'rotas' => array('/admin/cursos', '/admin/catalogo', '/admin/categorias'),
            ),
            'turmas' => array(
                'titulo' => 'Turmas e inscrições',
                'permissoes' => array('conteudo.ver', 'pedidos.ver'),
                'rotas' => array('/admin/turmas', '/admin/inscricoes'),
            ),
            'area-curso' => array(
                'titulo' => 'Área do curso, conteúdo e revisões',
                'permissoes' => array('area_curso.gerenciar', 'conteudo.gerenciar', 'academico.ver'),
                'rotas' => array('/admin/area-curso', '/admin/revisoes', '/admin/academico'),
            ),
            'avaliacoes' => array(
                'titulo' => 'Quizzes, simulados e avaliações',
                'permissoes' => array('area_curso.gerenciar'),
                'rotas' => array('/admin/area-curso/conteudo/quiz', '/admin/area-curso/conteudo/avaliacao', '/admin/area-curso/conteudo/avaliacoes'),
            ),
            'vendas' => array(
                'titulo' => 'Pedidos, checkout e PIX',
                'permissoes' => array('pedidos.ver', 'configuracoes_globais.gerenciar'),
                'rotas' => array('/admin/pedidos', '/admin/comprovantes-pix', '/admin/checkout-rapido', '/admin/configuracoes-pagamento'),
            ),
            'cupons' => array(
                'titulo' => 'Cupons e presentes',
                'permissoes' => array('cupons.ver', 'promocionais.presentes.ver'),
                'rotas' => array('/admin/cupons', '/admin/promocionais'),
            ),
            'certificados' => array(
                'titulo' => 'Certificados',
                'permissoes' => array('certificados.ver'),
                'rotas' => array('/admin/certificados'),
            ),
            'comunicacao' => array(
                'titulo' => 'Avisos e e-mails',
                'permissoes' => array('avisos.visualizar', 'emails.ver'),
                'rotas' => array('/admin/avisos', '/admin/emails'),
            ),
            'financeiro' => array(
                'titulo' => 'Financeiro gerencial',
                'permissoes' => array('financeiro.ver'),
                'rotas' => array('/admin/financeiro'),
            ),
            'repasses' => array(
                'titulo' => 'Repasses, rateios e RPA',
                'permissoes' => array('financeiro.ver'),
                'rotas' => array(
                    '/admin/financeiro/repasses', '/admin/financeiro/regras-repasse', '/admin/financeiro/ajustes-repasse',
                    '/admin/financeiro/retencoes', '/admin/rateios', '/admin/professores-fiscais',
                ),
            ),
            'acessos' => array(
                'titulo' => 'Usuários, perfis e permissões',
                'permissoes' => array('usuarios.ver', 'rbac.permissoes.ver', 'rbac.dashboard.ver'),
                'rotas' => array('/admin/usuarios', '/admin/permissoes', '/admin/rbac'),
            ),
            'site' => array(
                'titulo' => 'Site: páginas, módulos da home e menus',
                'permissoes' => array('conteudo.ver', 'frontend.modulos.ver', 'frontend.menus.ver'),
                'rotas' => array('/admin/paginas', '/admin/frontend'),
            ),
            'ajustes' => array(
                'titulo' => 'Configurações globais',
                'permissoes' => array('configuracoes_globais.ver'),
                'rotas' => array('/admin/configuracoes-globais'),
            ),
            'norminha' => array(
                'titulo' => 'Norminha (tutora de IA dos alunos)',
                'permissoes' => array('conteudo.ver'),
                'rotas' => array('/admin/tutor-norminha'),
            ),
            'assistente' => array(
                'titulo' => 'Assistente de IA do admin',
                'permissoes' => array('assistente.usar', 'conteudo.ver'),
                'rotas' => array('/admin/assistente'),
            ),
            'lixeira-auditoria' => array(
                'titulo' => 'Lixeira, auditoria e histórico',
                'permissoes' => array(),
                'rotas' => array(),
            ),
            'perguntas-frequentes' => array(
                'titulo' => 'Perguntas frequentes',
                'permissoes' => array(),
                'rotas' => array(),
            ),
        );
    }

    public static function existe($slug)
    {
        $capitulos = self::capitulos();

        return is_string($slug) && isset($capitulos[$slug]);
    }

    /**
     * Capítulo do caminho: o prefixo mais longo que casa por segmento
     * ("/admin/cursos" casa "/admin/cursos/12/editar", não "/admin/cursos-antigos").
     */
    public static function capituloDaRota($caminho)
    {
        $caminho = '/' . trim((string) parse_url((string) $caminho, PHP_URL_PATH), '/');
        $melhor = self::PADRAO;
        $tamanho = -1;

        foreach (self::capitulos() as $slug => $capitulo) {
            foreach ($capitulo['rotas'] as $prefixo) {
                $prefixo = rtrim($prefixo, '/');
                if ($caminho === $prefixo || strpos($caminho, $prefixo . '/') === 0) {
                    if (strlen($prefixo) > $tamanho) {
                        $melhor = $slug;
                        $tamanho = strlen($prefixo);
                    }
                }
            }
        }

        return $melhor;
    }

    public static function arquivo($slug)
    {
        return BASE_PATH . '/resources/manual/' . $slug . '.md';
    }
}
