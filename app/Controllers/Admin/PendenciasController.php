<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Services\DashboardService;
use App\Services\PainelAdminService;

/**
 * Sino de pendências do topo do backoffice: só as urgentes, em JSON, com
 * cache de 5 minutos na sessão (PainelAdminService::resumoUrgente).
 */
class PendenciasController extends Controller
{
    public function resumo()
    {
        $usuarioId = (int) Session::get('usuario_id');
        if (!$usuarioId || !(new DashboardService())->podeAcessarAdmin($usuarioId)) {
            return $this->json(array('ok' => false, 'message' => 'Acesso negado.'), 403);
        }

        $resumo = (new PainelAdminService())->resumoUrgente($usuarioId);

        return $this->json(array('ok' => true, 'total' => $resumo['total'], 'itens' => $resumo['itens']));
    }
}
