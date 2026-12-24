<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Session;
use App\Services\AssistenteAdminService;

/**
 * Painel lateral do assistente de IA do admin. Só JSON; regra no serviço.
 */
class AssistenteController extends Controller
{
    /** @var AssistenteAdminService */
    private $service;

    public function __construct()
    {
        $this->service = new AssistenteAdminService();
    }

    public function conversa(Request $request)
    {
        $usuarioId = (int) Session::get('usuario_id');
        if (!$this->service->podeUsar($usuarioId)) {
            return $this->json(array('ok' => false, 'message' => 'Sua conta não tem acesso ao assistente.'), 403);
        }

        return $this->json(array(
            'ok' => true,
            'disponibilidade' => $this->service->disponibilidade(),
            'conversa' => $this->service->conversaAtual($usuarioId),
        ));
    }

    public function mensagem(Request $request)
    {
        $usuarioId = (int) Session::get('usuario_id');
        if (function_exists('set_time_limit')) {
            set_time_limit(120);
        }
        try {
            $r = $this->service->enviar($usuarioId, (string) $request->input('texto', ''), (int) $request->input('conversa_id', 0));
        } catch (\Throwable $e) {
            Logger::error('assistente.mensagem.falhou', array('usuario_id' => $usuarioId, 'message' => $e->getMessage()));
            $r = array('ok' => false, 'message' => 'Não foi possível responder agora. Tente de novo.');
        }

        return $this->json($r, empty($r['ok']) ? 422 : 200);
    }

    public function nova(Request $request)
    {
        $usuarioId = (int) Session::get('usuario_id');
        if (!$this->service->podeUsar($usuarioId)) {
            return $this->json(array('ok' => false, 'message' => 'Sua conta não tem acesso ao assistente.'), 403);
        }

        return $this->json(array('ok' => true, 'conversa' => array('id' => $this->service->novaConversa($usuarioId), 'mensagens' => array())));
    }

    public function confirmar(Request $request)
    {
        $r = $this->service->confirmar((int) Session::get('usuario_id'), (int) $request->input('proposta_id', 0), $request->ip(), $request->userAgent());

        return $this->json($r, empty($r['ok']) ? 422 : 200);
    }

    public function cancelar(Request $request)
    {
        $r = $this->service->cancelar((int) Session::get('usuario_id'), (int) $request->input('proposta_id', 0));

        return $this->json($r, empty($r['ok']) ? 422 : 200);
    }

    public function salvarConfiguracao(Request $request)
    {
        $r = $this->service->salvarConfiguracao($request->input('assistente_admin_ativo') === '1', (string) $request->input('assistente_admin_teto_usd', ''));
        Session::flash($r['ok'] ? 'success' : 'errors', $r['ok'] ? $r['message'] : array($r['message']));

        return $this->redirect('/admin/tutor-norminha/ia#assistente-admin');
    }
}
