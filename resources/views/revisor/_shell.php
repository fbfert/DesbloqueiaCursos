<?php
use App\Core\Session;
use App\Support\NavegacaoBackoffice;

/**
 * Shell da área do revisor (spec 0002-perfil-revisor): monta a navegação do
 * perfil revisor (App\Support\NavegacaoBackoffice) e entrega ao shell comum do
 * backoffice (resources/views/backoffice/_shell.php).
 *
 * O menu do revisor continua separado do admin: só o painel /revisor e os
 * cursos atribuídos a ele (recebidos da view em $cursosDoRevisor). Nada de
 * Manual, Assistente ou sino, que são do admin.
 */
$revisorUri = (string) ($_SERVER['REQUEST_URI'] ?? '/revisor');
$usuarioId = (int) Session::get('usuario_id');
$navegacao = new NavegacaoBackoffice();
$cursosMenu = array();
foreach (isset($cursosDoRevisor) && is_array($cursosDoRevisor) ? $cursosDoRevisor : array() as $cursoMenu) {
    $cursosMenu[] = array('id' => (int) $cursoMenu['id'], 'nome' => (string) $cursoMenu['nome']);
}
$boMenuRevisor = $navegacao->menu('revisor', $usuarioId, $cursosMenu);

$bo = array(
    'perfil' => 'revisor',
    'menu' => $boMenuRevisor,
    'local' => $navegacao->localizar('revisor', NavegacaoBackoffice::uriRevisor($revisorUri, isset($cursoAtual['id']) ? (int) $cursoAtual['id'] : 0), $boMenuRevisor),
    'indice' => $navegacao->indiceBusca('revisor', $usuarioId, $cursosMenu),
    'inicio' => '/revisor',
    'usuario_nome' => (string) Session::get('usuario_nome', 'Revisor'),
    'subtitulo' => 'área de revisão',
    'manual_href' => '',
    'assistente' => false,
    'sino' => false,
    'lembrete' => null,
);

require BASE_PATH . '/resources/views/backoffice/_shell.php';
