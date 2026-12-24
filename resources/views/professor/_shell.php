<?php
use App\Core\Session;
use App\Support\NavegacaoBackoffice;

/**
 * Shell da área do professor: monta a navegação do perfil professor
 * (App\Support\NavegacaoBackoffice) e entrega ao shell comum do backoffice
 * (resources/views/backoffice/_shell.php).
 *
 * Até 24/12/2026 o professor abria com a barra do site público. As telas e as
 * permissões são as mesmas; o professor não tem Manual, Assistente nem sino,
 * que são do admin, e continua sem acesso a comprovantes PIX.
 */
$professorUri = (string) ($_SERVER['REQUEST_URI'] ?? '/professor/dashboard');
$usuarioId = (int) Session::get('usuario_id');
$navegacao = new NavegacaoBackoffice();
$boMenuProfessor = $usuarioId ? $navegacao->menu('professor', $usuarioId) : array();

$bo = array(
    'perfil' => 'professor',
    'menu' => $boMenuProfessor,
    'local' => $navegacao->localizar('professor', $professorUri, $boMenuProfessor),
    'indice' => $usuarioId ? $navegacao->indiceBusca('professor', $usuarioId) : array(),
    'inicio' => '/professor/dashboard',
    'usuario_nome' => (string) Session::get('usuario_nome', 'Professor'),
    'subtitulo' => 'área do professor',
    'manual_href' => '',
    'assistente' => false,
    'sino' => false,
    'lembrete' => null,
);

require BASE_PATH . '/resources/views/backoffice/_shell.php';
