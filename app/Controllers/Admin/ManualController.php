<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Services\ManualAdminService;

/** Manual de uso do admin: índice com busca e um capítulo por área. */
class ManualController extends Controller
{
    /** @var ManualAdminService */
    private $manual;

    public function __construct()
    {
        $this->manual = new ManualAdminService();
    }

    public function index(Request $request)
    {
        $usuarioId = (int) Session::get('usuario_id');
        if (!$this->manual->podeLer($usuarioId)) {
            Session::flash('errors', array('Acesso negado.'));
            return $this->redirect('/');
        }

        return $this->view('admin/manual/index', array(
            'title' => 'Manual do admin',
            'errors' => Session::pullFlash('errors', array()),
            'capitulos' => $this->manual->indice($usuarioId),
        ));
    }

    public function show(Request $request)
    {
        $usuarioId = (int) Session::get('usuario_id');
        if (!$this->manual->podeLer($usuarioId)) {
            Session::flash('errors', array('Acesso negado.'));
            return $this->redirect('/');
        }

        $slug = (string) $request->route('capitulo', '');
        $capitulo = $this->manual->capitulo($slug, $usuarioId);
        if ($capitulo === null) {
            Session::flash('errors', array('Capítulo não encontrado no manual.'));
            return $this->redirect('/admin/manual');
        }

        return $this->view('admin/manual/capitulo', array(
            'title' => 'Manual: ' . $capitulo['titulo'],
            'capitulo' => $capitulo,
            'capitulos' => $this->manual->indice($usuarioId, false),
        ));
    }
}
