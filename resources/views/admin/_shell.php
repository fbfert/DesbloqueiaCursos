<?php
use App\Core\Session;
use App\Services\RbacService;
use App\Support\ManualAdmin;
use App\Support\NavegacaoBackoffice;

/**
 * Shell do admin: monta a navegação (App\Support\NavegacaoBackoffice) e entrega
 * ao shell comum do backoffice (resources/views/backoffice/_shell.php).
 *
 * Até 24/12/2026 o menu era um array de ~60 itens aqui dentro. Agora são 11
 * áreas com divisórias; os destinos e as permissões são os mesmos (o teste
 * tests/Unit/navegacao_backoffice.php confere tela por tela).
 */
$adminPath = parse_url($_SERVER['REQUEST_URI'] ?? '/admin', PHP_URL_PATH) ?: '/admin';
$usuarioId = (int) Session::get('usuario_id');
$rbacService = new RbacService();
$navegacao = new NavegacaoBackoffice($rbacService);
$boMenuAdmin = $usuarioId ? $navegacao->menu('admin', $usuarioId) : array();

$assistenteVisivel = false;
try {
    $assistenteVisivel = $usuarioId && (new \App\Services\AssistenteAdminService($rbacService))->podeUsar($usuarioId);
} catch (\Throwable $e) {
    // Sem a migration 094 ou sem banco, o admin segue sem o assistente.
    $assistenteVisivel = false;
}

$bo = array(
    'perfil' => 'admin',
    'menu' => $boMenuAdmin,
    'local' => $navegacao->localizar('admin', $adminPath, $boMenuAdmin),
    'indice' => $usuarioId ? $navegacao->indiceBusca('admin', $usuarioId) : array(),
    'inicio' => '/admin/dashboard',
    'usuario_nome' => (string) Session::get('usuario_nome', 'Usuário'),
    'subtitulo' => 'painel da escola',
    'manual_href' => '/admin/manual/' . ManualAdmin::capituloDaRota($adminPath),
    'assistente' => $assistenteVisivel,
    'sino' => true,
    'lembrete' => null,
);

require BASE_PATH . '/resources/views/backoffice/_shell.php';

if ($assistenteVisivel) {
    $assistenteSemBotao = true;
    require BASE_PATH . '/resources/views/admin/_assistente.php';
}
