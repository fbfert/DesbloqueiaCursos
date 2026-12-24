<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\StreamedResponse;
use App\Core\View;
use App\Services\AjusteRepasseService;
use App\Services\ContasPagarReceberService;
use App\Services\FinanceiroGerencialService;
use App\Services\FinFavorecidoService;
use App\Services\ConciliacaoService;
use App\Services\FechamentoService;
use App\Services\LancamentoAutomaticoService;
use App\Services\OrcamentoService;
use App\Services\RbacService;
use App\Services\RetencaoService;
use App\Services\RegraRepasseService;
use App\Services\RelatorioFinanceiroService;

/**
 * Telas do financeiro gerencial (openspec/changes/financeiro-gerencial-base, D7): lançamentos,
 * contas, plano de contas, centros de custo, taxas, importação de vendas e exportação para o
 * contador. Regras no FinanceiroGerencialService e no LancamentoAutomaticoService.
 */
class FinanceiroGerencialController extends Controller
{
    private $service;

    public function __construct()
    {
        $this->service = new FinanceiroGerencialService();
    }

    // ------------------------------------------------------------------
    // Lançamentos
    // ------------------------------------------------------------------

    public function lancamentos(Request $request)
    {
        return $this->view('admin/financeiro/lancamentos/index', array_merge(
            $this->flash('Lançamentos'),
            $this->service->painelLancamentos($request->queryAll())
        ));
    }

    public function lancamentoCriar(Request $request)
    {
        $tipo = (string) $request->query('tipo', 'despesa');

        return $this->formLancamento(null, array(
            'tipo' => isset(FinanceiroGerencialService::TIPOS_LANCAMENTO[$tipo]) ? $tipo : 'despesa',
            'situacao' => (string) $request->query('situacao', '') === 'previsto' ? 'previsto' : 'realizado',
        ));
    }

    public function lancamentoEditar(Request $request)
    {
        $lancamento = $this->service->buscarLancamento((int) $request->query('id', 0));
        if (!$lancamento) {
            Session::flash('errors', array('Lançamento não encontrado.'));
            return $this->redirect('/admin/financeiro/lancamentos');
        }

        return $this->formLancamento($lancamento, array());
    }

    private function formLancamento(?array $lancamento, array $padrao)
    {
        return $this->view('admin/financeiro/lancamentos/form', array_merge(
            $this->flash($lancamento ? 'Editar lançamento' : 'Novo lançamento'),
            array(
                'lancamento' => $lancamento,
                'padrao' => $padrao,
                'opcoes' => $this->service->opcoesFormulario(true),
            )
        ));
    }

    public function lancamentoSalvar(Request $request)
    {
        $arquivo = isset($_FILES['anexo']) && !empty($_FILES['anexo']['tmp_name']) ? $_FILES['anexo'] : null;
        $result = $this->service->salvarLancamento($request->all(), $arquivo, Session::get('usuario_id'), $request->ip(), $request->userAgent());

        $salvo = !empty($result['id']) ? $this->service->buscarLancamento((int) $result['id']) : null;
        $previsto = $salvo ? $salvo['status'] !== 'realizado' : (string) $request->input('situacao', '') === 'previsto';
        $lista = $previsto ? '/admin/financeiro/agenda?tipo=' . ($salvo && $salvo['tipo'] === 'receita' ? 'receita' : 'despesa') : '/admin/financeiro/lancamentos';
        $mensagem = !empty($result['ids']) ? count($result['ids']) . ' parcelas criadas.' : ($previsto ? 'Conta salva.' : 'Lançamento salvo.');
        if ($salvo && $salvo['tipo'] === 'despesa' && !empty($salvo['categoria_id'])) {
            // Orçamento (openspec/changes/financeiro-orcamento, D4): só avisa, nunca bloqueia.
            $aviso = (new OrcamentoService())->avisoDeEstouro((int) $salvo['categoria_id'], (string) $salvo['competencia']);
            if ($aviso !== '') {
                $mensagem .= ' ' . $aviso;
            }
        }

        return $this->depoisDeSalvar($request, $result, $lista, '/admin/financeiro/lancamentos/criar' . ($previsto ? '?situacao=previsto' : ''), '/admin/financeiro/lancamentos/editar?id={id}', $mensagem);
    }

    public function lancamentoExcluir(Request $request)
    {
        $result = $this->service->excluirLancamento((int) $request->input('id', 0), (string) $request->input('justificativa', ''), Session::get('usuario_id'), $request->ip(), $request->userAgent());
        $this->flashResultado($result, 'Lançamento excluído. Ele está na lixeira.');

        return $this->redirect('/admin/financeiro/lancamentos');
    }

    public function lancamentoAnexo(Request $request)
    {
        $arquivo = $this->service->anexoLancamento((int) $request->query('id', 0));
        if (!$arquivo) {
            return new Response(View::render('errors/404', array('title' => 'Anexo não encontrado')), 404);
        }

        return new Response(file_get_contents($arquivo['caminho']), 200, array(
            'Content-Type' => $arquivo['tipo'],
            'Content-Disposition' => 'inline; filename="' . str_replace('"', '', basename($arquivo['nome'])) . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'",
        ));
    }

    // ------------------------------------------------------------------
    // Contas
    // ------------------------------------------------------------------

    public function contas(Request $request)
    {
        return $this->view('admin/financeiro/contas/index', array_merge($this->flash('Contas financeiras'), array(
            'contas' => $this->service->listarContas(false),
        )));
    }

    public function contaCriar(Request $request)
    {
        return $this->view('admin/financeiro/contas/form', array_merge($this->flash('Nova conta'), array('conta' => null)));
    }

    public function contaEditar(Request $request)
    {
        $conta = $this->service->buscarConta((int) $request->query('id', 0));
        if (!$conta) {
            Session::flash('errors', array('Conta não encontrada.'));
            return $this->redirect('/admin/financeiro/contas');
        }

        return $this->view('admin/financeiro/contas/form', array_merge($this->flash('Editar conta'), array('conta' => $conta)));
    }

    public function contaSalvar(Request $request)
    {
        $result = $this->service->salvarConta($request->all(), Session::get('usuario_id'), $request->ip(), $request->userAgent());

        return $this->depoisDeSalvar($request, $result, '/admin/financeiro/contas', '/admin/financeiro/contas/criar', '/admin/financeiro/contas/editar?id={id}', 'Conta salva.');
    }

    public function contaArquivar(Request $request)
    {
        $arquivar = (string) $request->input('arquivar', '1') === '1';
        $result = $this->service->arquivarConta((int) $request->input('id', 0), $arquivar, Session::get('usuario_id'), $request->ip(), $request->userAgent());
        $this->flashResultado($result, $arquivar ? 'Conta arquivada. Ela não aparece mais em novos lançamentos.' : 'Conta reativada.');

        return $this->redirect('/admin/financeiro/contas');
    }

    public function contaExcluir(Request $request)
    {
        $result = $this->service->excluirConta((int) $request->input('id', 0), (string) $request->input('justificativa', ''), Session::get('usuario_id'), $request->ip(), $request->userAgent());
        $this->flashResultado($result, 'Conta excluída.');

        return $this->redirect('/admin/financeiro/contas');
    }

    // ------------------------------------------------------------------
    // Plano de contas
    // ------------------------------------------------------------------

    public function categorias(Request $request)
    {
        return $this->view('admin/financeiro/categorias/index', array_merge($this->flash('Plano de contas'), array(
            'categorias' => $this->service->listarCategorias(false),
        )));
    }

    public function categoriaCriar(Request $request)
    {
        return $this->formCategoria(null, (int) $request->query('parent_id', 0));
    }

    public function categoriaEditar(Request $request)
    {
        $categoria = $this->service->buscarCategoria((int) $request->query('id', 0));
        if (!$categoria) {
            Session::flash('errors', array('Categoria não encontrada.'));
            return $this->redirect('/admin/financeiro/categorias');
        }

        return $this->formCategoria($categoria, 0);
    }

    private function formCategoria(?array $categoria, $parentId)
    {
        $pais = array_values(array_filter($this->service->listarCategorias(false), function ($c) use ($categoria) {
            return empty($c['parent_id']) && (!$categoria || (int) $c['id'] !== (int) $categoria['id']);
        }));

        return $this->view('admin/financeiro/categorias/form', array_merge($this->flash($categoria ? 'Editar categoria' : 'Nova categoria'), array(
            'categoria' => $categoria,
            'parent_id_padrao' => $parentId,
            'pais' => $pais,
        )));
    }

    public function categoriaSalvar(Request $request)
    {
        $result = $this->service->salvarCategoria($request->all(), Session::get('usuario_id'), $request->ip(), $request->userAgent());

        return $this->depoisDeSalvar($request, $result, '/admin/financeiro/categorias', '/admin/financeiro/categorias/criar', '/admin/financeiro/categorias/editar?id={id}', 'Categoria salva.');
    }

    public function categoriaExcluir(Request $request)
    {
        $result = $this->service->excluirCategoria((int) $request->input('id', 0), (string) $request->input('justificativa', ''), Session::get('usuario_id'), $request->ip(), $request->userAgent());
        $this->flashResultado($result, 'Categoria excluída.');

        return $this->redirect('/admin/financeiro/categorias');
    }

    // ------------------------------------------------------------------
    // Centros de custo
    // ------------------------------------------------------------------

    public function centros(Request $request)
    {
        return $this->view('admin/financeiro/centros-custo/index', array_merge($this->flash('Centros de custo'), array(
            'centros' => $this->service->listarCentrosCusto(false),
        )));
    }

    public function centroCriar(Request $request)
    {
        return $this->view('admin/financeiro/centros-custo/form', array_merge($this->flash('Novo centro de custo'), array('centro' => null)));
    }

    public function centroEditar(Request $request)
    {
        $centro = $this->service->buscarCentroCusto((int) $request->query('id', 0));
        if (!$centro) {
            Session::flash('errors', array('Centro de custo não encontrado.'));
            return $this->redirect('/admin/financeiro/centros-custo');
        }

        return $this->view('admin/financeiro/centros-custo/form', array_merge($this->flash('Editar centro de custo'), array('centro' => $centro)));
    }

    public function centroSalvar(Request $request)
    {
        $result = $this->service->salvarCentroCusto($request->all(), Session::get('usuario_id'), $request->ip(), $request->userAgent());

        return $this->depoisDeSalvar($request, $result, '/admin/financeiro/centros-custo', '/admin/financeiro/centros-custo/criar', '/admin/financeiro/centros-custo/editar?id={id}', 'Centro de custo salvo.');
    }

    // ------------------------------------------------------------------
    // Taxas
    // ------------------------------------------------------------------

    public function taxas(Request $request)
    {
        return $this->view('admin/financeiro/taxas/index', array_merge($this->flash('Taxas dos meios de pagamento'), array(
            'taxas' => $this->service->listarTaxas(),
        )));
    }

    public function taxaCriar(Request $request)
    {
        return $this->view('admin/financeiro/taxas/form', array_merge($this->flash('Nova taxa'), array('taxa' => null)));
    }

    public function taxaEditar(Request $request)
    {
        $taxa = $this->service->buscarTaxa((int) $request->query('id', 0));
        if (!$taxa) {
            Session::flash('errors', array('Taxa não encontrada.'));
            return $this->redirect('/admin/financeiro/taxas');
        }

        return $this->view('admin/financeiro/taxas/form', array_merge($this->flash('Editar taxa'), array('taxa' => $taxa)));
    }

    public function taxaSalvar(Request $request)
    {
        $result = $this->service->salvarTaxa($request->all(), Session::get('usuario_id'), $request->ip(), $request->userAgent());

        return $this->depoisDeSalvar($request, $result, '/admin/financeiro/taxas', '/admin/financeiro/taxas/criar', '/admin/financeiro/taxas/editar?id={id}', 'Taxa salva.');
    }

    // ------------------------------------------------------------------
    // Fornecedores e favorecidos (openspec/changes/financeiro-favorecidos)
    // ------------------------------------------------------------------

    public function favorecidos(Request $request)
    {
        $busca = trim((string) $request->query('busca', ''));

        return $this->view('admin/financeiro/favorecidos/index', array_merge($this->flash('Fornecedores e favorecidos'), array(
            'busca' => $busca,
            'favorecidos' => (new FinFavorecidoService())->listar($busca),
        )));
    }

    public function favorecidoCriar(Request $request)
    {
        return $this->formFavorecido(null);
    }

    public function favorecidoEditar(Request $request)
    {
        $favorecido = (new FinFavorecidoService())->buscar((int) $request->query('id', 0));
        if (!$favorecido) {
            Session::flash('errors', array('Favorecido não encontrado.'));
            return $this->redirect('/admin/financeiro/favorecidos');
        }

        return $this->formFavorecido($favorecido);
    }

    private function formFavorecido(?array $favorecido)
    {
        return $this->view('admin/financeiro/favorecidos/form', array_merge($this->flash($favorecido ? 'Editar favorecido' : 'Novo favorecido'), array(
            'favorecido' => $favorecido,
            'categorias' => $this->service->listarCategorias(true),
        )));
    }

    public function favorecidoSalvar(Request $request)
    {
        $result = (new FinFavorecidoService())->salvar($request->all(), Session::get('usuario_id'), $request->ip(), $request->userAgent());

        return $this->depoisDeSalvar($request, $result, '/admin/financeiro/favorecidos', '/admin/financeiro/favorecidos/criar', '/admin/financeiro/favorecidos/editar?id={id}', 'Favorecido salvo.');
    }

    public function favorecidoExcluir(Request $request)
    {
        $result = (new FinFavorecidoService())->excluir((int) $request->input('id', 0), (string) $request->input('justificativa', ''), Session::get('usuario_id'), $request->ip(), $request->userAgent());
        $this->flashResultado($result, 'Favorecido excluído. Ele está na lixeira.');

        return $this->redirect('/admin/financeiro/favorecidos');
    }

    // ------------------------------------------------------------------
    // Contas a pagar e a receber (openspec/changes/financeiro-contas-pagar-receber)
    // ------------------------------------------------------------------

    public function agenda(Request $request)
    {
        return $this->view('admin/financeiro/agenda/index', array_merge(
            $this->flash('Contas a pagar e a receber'),
            (new ContasPagarReceberService())->painelAgenda($request->queryAll())
        ));
    }

    public function agendaBaixar(Request $request)
    {
        $dados = (new ContasPagarReceberService())->dadosBaixa((int) $request->query('id', 0));
        if (!$dados) {
            Session::flash('errors', array('Conta a pagar ou a receber não encontrada.'));
            return $this->redirect('/admin/financeiro/agenda');
        }

        return $this->view('admin/financeiro/agenda/baixar', array_merge(
            $this->flash($dados['obrigacao']['tipo'] === 'despesa' ? 'Baixar conta a pagar' : 'Baixar conta a receber'),
            $dados
        ));
    }

    public function agendaBaixarSalvar(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $arquivo = isset($_FILES['anexo']) && !empty($_FILES['anexo']['tmp_name']) ? $_FILES['anexo'] : null;
        $result = (new ContasPagarReceberService())->baixar($id, $request->all(), $arquivo, Session::get('usuario_id'), $request->ip(), $request->userAgent());
        if (empty($result['ok'])) {
            $this->flashResultado($result, '');
            Session::flash('old_input', $request->all());

            return $this->redirect('/admin/financeiro/agenda/baixar?id=' . $id);
        }
        Session::flash('success', $result['restante'] > 0
            ? 'Baixa parcial registrada. Ainda faltam R$ ' . number_format($result['restante'], 2, ',', '.') . '.'
            : 'Conta quitada.');

        return $this->redirect('/admin/financeiro/agenda/baixar?id=' . $id);
    }

    public function agendaDesfazerBaixa(Request $request)
    {
        $result = (new ContasPagarReceberService())->desfazerBaixa((int) $request->input('baixa_id', 0), (string) $request->input('justificativa', ''), Session::get('usuario_id'), $request->ip(), $request->userAgent());
        $this->flashResultado($result, 'Baixa desfeita. O valor voltou a ficar em aberto e os lançamentos da baixa estão na lixeira.');
        $id = !empty($result['id']) ? (int) $result['id'] : (int) $request->input('id', 0);

        return $this->redirect($id > 0 ? '/admin/financeiro/agenda/baixar?id=' . $id : '/admin/financeiro/agenda');
    }

    public function agendaCancelar(Request $request)
    {
        $result = (new ContasPagarReceberService())->cancelar((int) $request->input('id', 0), (string) $request->input('justificativa', ''), Session::get('usuario_id'), $request->ip(), $request->userAgent());
        $this->flashResultado($result, 'Conta cancelada.');
        $voltar = (string) $request->input('voltar', '');

        return $this->redirect(strpos($voltar, '/admin/financeiro/agenda') === 0 ? $voltar : '/admin/financeiro/agenda');
    }

    // ------------------------------------------------------------------
    // Ajustes de repasse por reembolso (openspec/changes/financeiro-estornos-repasse)
    // ------------------------------------------------------------------

    public function ajustesRepasse(Request $request)
    {
        $painel = (new AjusteRepasseService())->painel(array(
            'status' => (string) $request->query('status', 'pendente'),
            'usuario_id' => (int) $request->query('usuario_id', 0),
        ));

        return $this->view('admin/financeiro/ajustes-repasse', array_merge($this->flash('Ajustes de repasse'), array(
            'painel' => $painel,
            'professoresTodos' => (new \App\Models\Usuario())->professores(),
            'podeGerenciar' => (new RbacService())->userHasPermission((int) Session::get('usuario_id'), 'financeiro.gerenciar'),
        )));
    }

    public function ajustesRepasseVerificar(Request $request)
    {
        $r = (new AjusteRepasseService())->verificarReembolsos();
        Session::flash('success', $r['criados'] > 0
            ? $r['criados'] . ($r['criados'] === 1 ? ' ajuste criado' : ' ajustes criados') . ' a partir de ' . $r['pedidos'] . ' pedidos reembolsados.'
            : ($r['pedidos'] > 0 ? 'Nenhum ajuste novo: os pedidos reembolsados já estão em dia.' : 'Nenhum pedido reembolsado encontrado.'));

        return $this->redirect('/admin/financeiro/ajustes-repasse');
    }

    public function ajustesRepasseDispensar(Request $request)
    {
        $result = (new AjusteRepasseService())->dispensar((int) $request->input('id', 0), (string) $request->input('justificativa', ''), Session::get('usuario_id'), $request->ip(), $request->userAgent());
        $this->flashResultado($result, 'Ajuste dispensado.');

        return $this->redirect('/admin/financeiro/ajustes-repasse');
    }

    public function ajustesRepasseManual(Request $request)
    {
        $result = (new AjusteRepasseService())->criarManual((int) $request->input('usuario_id', 0), (string) $request->input('valor', ''), (string) $request->input('descricao', ''), Session::get('usuario_id'), $request->ip(), $request->userAgent());
        $this->flashResultado($result, 'Ajuste manual criado: será descontado no próximo repasse do professor.');

        return $this->redirect('/admin/financeiro/ajustes-repasse');
    }

    public function extratoProfessor(Request $request)
    {
        $usuarioId = (int) $request->query('usuario_id', 0);
        $professores = (new \App\Models\Usuario())->professores();

        return $this->view('admin/financeiro/extrato-professor', array_merge($this->flash('Extrato do professor'), array(
            'professores' => $professores,
            'usuarioId' => $usuarioId,
            'extrato' => $usuarioId > 0 ? (new AjusteRepasseService())->extratoProfessor($usuarioId) : null,
        )));
    }

    // ------------------------------------------------------------------
    // Regras de repasse (openspec/changes/financeiro-repasses-v2)
    // ------------------------------------------------------------------

    public function regrasRepasse(Request $request)
    {
        return $this->view('admin/financeiro/regras-repasse/index', array_merge($this->flash('Regras de repasse'), array(
            'regras' => (new RegraRepasseService())->listar(),
            'teto' => RegraRepasseService::teto(),
        )));
    }

    public function regraRepasseCriar(Request $request)
    {
        return $this->formRegra(null);
    }

    public function regraRepasseEditar(Request $request)
    {
        $regra = (new RegraRepasseService())->buscar((int) $request->query('id', 0));
        if (!$regra) {
            Session::flash('errors', array('Regra não encontrada.'));

            return $this->redirect('/admin/financeiro/regras-repasse');
        }

        return $this->formRegra($regra);
    }

    public function regraRepasseSalvar(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $result = (new RegraRepasseService())->salvar($request->all(), $id, Session::get('usuario_id'), $request->ip(), $request->userAgent());
        if (empty($result['ok'])) {
            Session::flash('errors', array_values($result['errors']));
            Session::flash('old_input', $request->all());

            return $this->redirect($id > 0 ? '/admin/financeiro/regras-repasse/editar?id=' . $id : '/admin/financeiro/regras-repasse/criar');
        }
        Session::flash('success', 'Regra de repasse salva. Ela vale para as próximas apurações.');

        return $this->redirect('/admin/financeiro/regras-repasse');
    }

    public function regraRepasseExcluir(Request $request)
    {
        $result = (new RegraRepasseService())->excluir((int) $request->input('id', 0), (string) $request->input('justificativa', ''), Session::get('usuario_id'), $request->ip(), $request->userAgent());
        $this->flashResultado($result, 'Regra excluída. Os cursos dela voltam ao padrão nas próximas apurações.');

        return $this->redirect('/admin/financeiro/regras-repasse');
    }

    private function formRegra(?array $regra)
    {
        $svc = new RegraRepasseService();

        return $this->view('admin/financeiro/regras-repasse/form', array_merge(
            $this->flash($regra ? 'Editar regra de repasse' : 'Nova regra de repasse'),
            $svc->opcoesFormulario(),
            array('regra' => $regra)
        ));
    }

    // ------------------------------------------------------------------
    // Orçamento (openspec/changes/financeiro-orcamento)
    // ------------------------------------------------------------------

    public function orcamento(Request $request)
    {
        return $this->view('admin/financeiro/orcamento/index', array_merge($this->flash('Orçamento'), array(
            'acompanhamento' => (new OrcamentoService())->acompanhamento((string) $request->query('competencia', date('Y-m'))),
            'podeGerenciar' => (new RbacService())->userHasPermission((int) Session::get('usuario_id'), 'financeiro.gerenciar'),
        )));
    }

    public function orcamentoEditar(Request $request)
    {
        return $this->view('admin/financeiro/orcamento/editar', array_merge($this->flash('Orçamento do ano'), array(
            'grade' => (new OrcamentoService())->grade((string) $request->query('ano', date('Y'))),
        )));
    }

    public function orcamentoSalvar(Request $request)
    {
        $ano = (string) $request->input('ano', '');
        $valores = $request->input('valor', array());
        $result = (new OrcamentoService())->salvarAno($ano, is_array($valores) ? $valores : array(), Session::get('usuario_id'), $request->ip(), $request->userAgent());
        $this->flashResultado($result, 'Orçamento de ' . (int) $ano . ' salvo.');

        return $this->redirect('/admin/financeiro/orcamento/editar?ano=' . (int) $ano);
    }

    public function recorrencias(Request $request)
    {
        return $this->view('admin/financeiro/recorrencias/index', array_merge($this->flash('Despesas e receitas recorrentes'), array(
            'recorrencias' => (new ContasPagarReceberService())->listarRecorrencias(),
        )));
    }

    public function recorrenciaCriar(Request $request)
    {
        return $this->formRecorrencia(null);
    }

    public function recorrenciaEditar(Request $request)
    {
        $rec = (new ContasPagarReceberService())->buscarRecorrencia((int) $request->query('id', 0));
        if (!$rec) {
            Session::flash('errors', array('Recorrência não encontrada.'));
            return $this->redirect('/admin/financeiro/recorrencias');
        }

        return $this->formRecorrencia($rec);
    }

    private function formRecorrencia(?array $rec)
    {
        return $this->view('admin/financeiro/recorrencias/form', array_merge($this->flash($rec ? 'Editar recorrência' : 'Nova recorrência'), array(
            'recorrencia' => $rec,
            'opcoes' => $this->service->opcoesFormulario(true),
        )));
    }

    public function recorrenciaSalvar(Request $request)
    {
        $result = (new ContasPagarReceberService())->salvarRecorrencia($request->all(), Session::get('usuario_id'), $request->ip(), $request->userAgent());
        $mensagem = 'Recorrência salva.';
        if (!empty($result['ok'])) {
            $partes = array();
            if (!empty($result['geradas'])) {
                $partes[] = $result['geradas'] . ($result['geradas'] === 1 ? ' conta nova gerada' : ' contas novas geradas');
            }
            if (!empty($result['atualizadas'])) {
                $partes[] = $result['atualizadas'] . ($result['atualizadas'] === 1 ? ' conta futura atualizada' : ' contas futuras atualizadas');
            }
            if (!empty($result['canceladas'])) {
                $partes[] = $result['canceladas'] . ($result['canceladas'] === 1 ? ' conta futura cancelada' : ' contas futuras canceladas');
            }
            if ($partes) {
                $mensagem .= ' ' . ucfirst(implode(', ', $partes)) . '.';
            }
        }

        return $this->depoisDeSalvar($request, $result, '/admin/financeiro/recorrencias', '/admin/financeiro/recorrencias/criar', '/admin/financeiro/recorrencias/editar?id={id}', $mensagem);
    }

    public function recorrenciaExcluir(Request $request)
    {
        $result = (new ContasPagarReceberService())->excluirRecorrencia((int) $request->input('id', 0), (string) $request->input('justificativa', ''), Session::get('usuario_id'), $request->ip(), $request->userAgent());
        $this->flashResultado($result, 'Recorrência excluída. As contas em aberto dela foram canceladas.');

        return $this->redirect('/admin/financeiro/recorrencias');
    }

    // ------------------------------------------------------------------
    // Relatórios (openspec/changes/financeiro-relatorios)
    // ------------------------------------------------------------------

    public function relatorioDre(Request $request)
    {
        $svc = new RelatorioFinanceiroService();
        $dre = $svc->dre((string) $request->query('inicio', ''), (string) $request->query('fim', ''));
        if ((string) $request->query('formato', '') === 'csv') {
            return new StreamedResponse($svc->dreCsv($dre), 200, array(
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="dre-' . $dre['periodo']['inicio'] . '-a-' . $dre['periodo']['fim'] . '.csv"',
                'Cache-Control' => 'no-store',
            ));
        }

        return $this->view('admin/financeiro/relatorios/dre', array_merge($this->flash('DRE gerencial'), array('dre' => $dre, 'aba' => 'dre')));
    }

    public function relatorioFluxo(Request $request)
    {
        $fluxo = (new RelatorioFinanceiroService())->fluxoCaixa((string) $request->query('inicio', ''), (string) $request->query('fim', ''));

        return $this->view('admin/financeiro/relatorios/fluxo-caixa', array_merge($this->flash('Fluxo de caixa'), array('fluxo' => $fluxo, 'aba' => 'fluxo')));
    }

    public function relatorioCursos(Request $request)
    {
        $r = (new RelatorioFinanceiroService())->resultadoPorCurso((string) $request->query('inicio', ''), (string) $request->query('fim', ''));

        return $this->view('admin/financeiro/relatorios/cursos', array_merge($this->flash('Resultado por curso'), array('relatorio' => $r, 'aba' => 'cursos')));
    }

    public function relatorioCentros(Request $request)
    {
        $r = (new RelatorioFinanceiroService())->resultadoPorCentro((string) $request->query('inicio', ''), (string) $request->query('fim', ''));

        return $this->view('admin/financeiro/relatorios/centros-custo', array_merge($this->flash('Resultado por centro de custo'), array('relatorio' => $r, 'aba' => 'centros')));
    }

    // ------------------------------------------------------------------
    // Importação de vendas e sincronização (lotes via AJAX)
    // ------------------------------------------------------------------

    public function importarVendas(Request $request)
    {
        $pendentes = array('quantidade' => 0, 'desde' => null);
        try {
            $pendentes = (new LancamentoAutomaticoService())->contarPedidosPendentes();
        } catch (\Throwable $e) {
            Logger::error('financeiro.pendentes_falhou', array('message' => $e->getMessage()));
        }

        return $this->view('admin/financeiro/importar-vendas', array_merge($this->flash('Importar vendas antigas'), array(
            'pendentes' => $pendentes,
            'modo' => (string) $request->query('modo', '') === 'pendentes' ? 'pendentes' : 'importar',
        )));
    }

    public function importarVendasLote(Request $request)
    {
        $modo = (string) $request->input('modo', 'importar');
        $ultimoId = max(0, (int) $request->input('ultimo_id', 0));

        try {
            $svc = new LancamentoAutomaticoService();
            if ($modo === 'pendentes') {
                $lote = $svc->sincronizarPendentesLote($ultimoId, 50);
            } else {
                $dataInicio = (string) $request->input('data_inicio', '');
                if (!FinanceiroGerencialService::dataValida($dataInicio)) {
                    return $this->json(array('ok' => false, 'message' => 'Informe a data inicial da importação.'), 422);
                }
                $lote = $svc->importarLote($dataInicio, $ultimoId, 50);
            }
        } catch (\Throwable $e) {
            Logger::error('financeiro.importacao_lote_falhou', array('message' => $e->getMessage()));

            return $this->json(array('ok' => false, 'message' => 'Falha ao processar o lote: ' . $e->getMessage()), 500);
        }

        return $this->json($lote);
    }

    // ------------------------------------------------------------------
    // Exportação para o contador
    // ------------------------------------------------------------------

    public function exportarContador(Request $request)
    {
        $mes = (string) $request->query('mes', '');
        if ($mes === '') {
            return $this->view('admin/financeiro/exportar-contador', array_merge($this->flash('Exportação para o contador'), array(
                'mes_padrao' => date('Y-m', strtotime('first day of last month')),
            )));
        }

        $resultado = $this->service->exportarContador((string) $request->query('por', 'competencia'), $mes);
        if (empty($resultado['ok'])) {
            Session::flash('errors', array($resultado['message']));
            return $this->redirect('/admin/financeiro/exportar-contador');
        }

        return new StreamedResponse($resultado['linhas'], 200, array(
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $resultado['filename'] . '"',
            'Cache-Control' => 'no-store',
        ));
    }

    // ------------------------------------------------------------------

    // ------------------------------------------------------------------
    // Conciliação bancária (openspec/changes/financeiro-conciliacao)
    // ------------------------------------------------------------------

    public function conciliacao(Request $request)
    {
        $contas = $this->service->listarContas(true);
        $contaId = (int) $request->query('conta_id', $contas ? $contas[0]['id'] : 0);
        $filtros = array(
            'conta_id' => $contaId,
            'importacao_id' => (int) $request->query('importacao_id', 0),
            'status' => (string) $request->query('status', 'pendente'),
            'mes' => (string) $request->query('mes', ''),
        );
        $service = new ConciliacaoService();
        $importacoes = $contaId ? $service->importacoes($contaId) : array();
        if (!$filtros['importacao_id'] && $filtros['mes'] === '' && $importacoes) {
            $filtros['importacao_id'] = (int) $importacoes[0]['id'];
        }

        return $this->view('admin/financeiro/conciliacao/index', array_merge($this->flash('Conciliação bancária'), array(
            'contas' => $contas,
            'filtros' => $filtros,
            'importacoes' => $importacoes,
            'painel' => $contaId ? $service->painel($filtros) : null,
            'opcoes' => $this->service->opcoesFormulario(true),
            'podeGerenciar' => (new RbacService())->userHasPermission((int) Session::get('usuario_id'), 'financeiro.gerenciar'),
        )));
    }

    public function conciliacaoImportar(Request $request)
    {
        $contaId = (int) $request->input('conta_id', 0);
        $arquivo = isset($_FILES['extrato']) ? $_FILES['extrato'] : null;
        if (!$arquivo || empty($arquivo['tmp_name']) || !is_uploaded_file($arquivo['tmp_name']) || (int) $arquivo['error'] !== UPLOAD_ERR_OK) {
            Session::flash('errors', array('Envie o arquivo do extrato (OFX ou CSV).'));
            return $this->redirect('/admin/financeiro/conciliacao?conta_id=' . $contaId);
        }
        $ext = strtolower(pathinfo((string) $arquivo['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, array('ofx', 'csv', 'txt'), true)) {
            Session::flash('errors', array('Formato não aceito: use OFX ou CSV.'));
            return $this->redirect('/admin/financeiro/conciliacao?conta_id=' . $contaId);
        }
        $result = (new ConciliacaoService())->importarArquivo($contaId, $arquivo['tmp_name'], basename((string) $arquivo['name']), Session::get('usuario_id'), $request->ip(), $request->userAgent());
        if (empty($result['ok'])) {
            Session::flash('errors', $result['errors']);
            return $this->redirect('/admin/financeiro/conciliacao?conta_id=' . $contaId);
        }
        $msg = $result['novas'] . ' linha(s) nova(s) importada(s)' . ($result['repetidas'] ? ', ' . $result['repetidas'] . ' já importada(s) antes' : '') . '.';
        if ($result['invalidas']) {
            $msg .= ' ' . $result['invalidas'] . ' linha(s) inválida(s) ignorada(s): ' . implode(' ', $result['erros']);
        }
        Session::flash('success', $msg);

        return $this->redirect('/admin/financeiro/conciliacao?conta_id=' . $contaId . '&importacao_id=' . (int) $result['importacao_id']);
    }

    public function conciliacaoAcao(Request $request)
    {
        $service = new ConciliacaoService();
        $acao = (string) $request->input('acao', '');
        $linhaId = (int) $request->input('linha_id', 0);
        $u = Session::get('usuario_id');
        $ip = $request->ip();
        $ua = $request->userAgent();
        $contaId = (int) $request->input('conta_id', 0);
        $importacaoId = (int) $request->input('importacao_id', 0) ?: null;
        switch ($acao) {
            case 'conciliar':
                $lancs = $request->input('lancamentos', array());
                $this->flashResultado($service->conciliar($linhaId, is_array($lancs) ? $lancs : array($lancs), $u, $ip, $ua), 'Linha conciliada.');
                break;
            case 'automatico':
                $r = $service->conciliarAutomatico($contaId, $importacaoId, $u, $ip, $ua);
                $this->flashResultado($r, (int) $r['quantidade'] === 1 ? '1 linha conciliada automaticamente.' : (int) $r['quantidade'] . ' linhas conciliadas automaticamente.');
                break;
            case 'lancar':
                $this->flashResultado($service->lancarDaLinha($linhaId, $request->all(), $u, $ip, $ua), 'Lançamento criado e conciliado com a linha.');
                break;
            case 'lancar_regras':
                $r = $service->lancarPelasRegras($contaId, $importacaoId, $u, $ip, $ua);
                $this->flashResultado($r, (int) $r['quantidade'] === 1 ? '1 linha lançada pelas regras.' : (int) $r['quantidade'] . ' linhas lançadas pelas regras.');
                break;
            case 'ignorar':
                $this->flashResultado($service->ignorar($linhaId, (string) $request->input('motivo', ''), $u, $ip, $ua), 'Linha ignorada.');
                break;
            case 'desfazer':
                $this->flashResultado($service->desfazer($linhaId, $u, $ip, $ua), 'Conciliação desfeita: a linha voltou a pendente.');
                break;
            default:
                Session::flash('errors', array('Ação desconhecida.'));
        }
        $volta = (string) $request->input('voltar', '');

        return $this->redirect(strpos($volta, '/admin/financeiro/conciliacao') === 0 ? $volta : '/admin/financeiro/conciliacao?conta_id=' . $contaId);
    }

    public function conciliacaoRegras(Request $request)
    {
        $service = new ConciliacaoService();
        $id = (int) $request->query('id', 0);

        return $this->view('admin/financeiro/conciliacao/regras', array_merge($this->flash('Regras de conciliação'), array(
            'regras' => $service->listarRegras(),
            'regra' => $id ? $service->buscarRegra($id) : null,
            'opcoes' => $this->service->opcoesFormulario(true),
            'podeGerenciar' => (new RbacService())->userHasPermission((int) Session::get('usuario_id'), 'financeiro.gerenciar'),
        )));
    }

    public function conciliacaoRegraSalvar(Request $request)
    {
        $input = $request->all();
        $result = (new ConciliacaoService())->salvarRegra($input, Session::get('usuario_id'), $request->ip(), $request->userAgent());
        if (empty($result['ok'])) {
            Session::flash('errors', $result['errors']);
            Session::flash('old_input', $input);
            return $this->redirect('/admin/financeiro/conciliacao/regras' . (!empty($input['id']) ? '?id=' . (int) $input['id'] : ''));
        }
        Session::flash('success', 'Regra salva.');

        return $this->redirect('/admin/financeiro/conciliacao/regras');
    }

    public function conciliacaoRegraExcluir(Request $request)
    {
        $result = (new ConciliacaoService())->excluirRegra((int) $request->input('id', 0), (string) $request->input('justificativa', ''), Session::get('usuario_id'), $request->ip(), $request->userAgent());
        $this->flashResultado($result, 'Regra excluída. Ela está na lixeira.');

        return $this->redirect('/admin/financeiro/conciliacao/regras');
    }

    // ------------------------------------------------------------------
    // Retenções e RPA (openspec/changes/financeiro-rpa-retencoes)
    // ------------------------------------------------------------------

    public function retencoes(Request $request)
    {
        $service = new RetencaoService();
        $relatorio = $service->relatorio((string) $request->query('competencia', date('Y-m', strtotime('first day of last month'))));
        if ($request->query('formato') === 'csv') {
            return new StreamedResponse($service->relatorioCsv($relatorio), 200, array(
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="retencoes-' . $relatorio['competencia'] . '.csv"',
                'Cache-Control' => 'no-store',
            ));
        }

        return $this->view('admin/financeiro/retencoes/index', array_merge($this->flash('Retenções e RPA'), array(
            'relatorio' => $relatorio,
            'podeGerenciar' => (new RbacService())->userHasPermission((int) Session::get('usuario_id'), 'financeiro.gerenciar'),
        )));
    }

    public function retencoesRegerar(Request $request)
    {
        $competencia = (string) $request->input('competencia', '');
        $result = (new RetencaoService())->regerarEspelhosDaCompetencia($competencia, Session::get('usuario_id'), $request->ip(), $request->userAgent());
        $this->flashResultado($result, !empty($result['ok']) ? ((int) $result['quantidade'] === 1 ? '1 espelho de RPA regerado.' : (int) $result['quantidade'] . ' espelhos de RPA regerados.') : '');

        return $this->redirect('/admin/financeiro/retencoes?competencia=' . urlencode($competencia));
    }

    public function retencoesTabelas(Request $request)
    {
        $service = new RetencaoService();
        $vigencia = (string) $request->query('vigencia', '');
        $tabelas = $service->listarTabelas();
        $editando = $vigencia !== '' ? $service->buscarTabela($vigencia) : null;
        if (!$editando && $vigencia === '' && $tabelas) {
            // Nova vigência: parte da mais recente.
            $editando = $tabelas[0];
            $editando['vigencia_inicio'] = '';
        }

        return $this->view('admin/financeiro/retencoes/tabelas', array_merge($this->flash('Tabelas de retenção'), array(
            'tabelas' => $tabelas,
            'editando' => $editando,
            'vigenciaEditada' => $vigencia,
            'podeGerenciar' => (new RbacService())->userHasPermission((int) Session::get('usuario_id'), 'financeiro.gerenciar'),
        )));
    }

    public function retencoesTabelaSalvar(Request $request)
    {
        $input = $request->all();
        $result = (new RetencaoService())->salvarTabela($input, Session::get('usuario_id'), $request->ip(), $request->userAgent());
        if (empty($result['ok'])) {
            Session::flash('errors', $result['errors']);
            Session::flash('old_input', $input);
            return $this->redirect('/admin/financeiro/retencoes/tabelas?vigencia=' . urlencode((string) $request->input('vigencia_original', '')));
        }
        Session::flash('success', 'Tabela de retenção salva. Para atualizar espelhos já gerados, use "Regerar espelhos" no relatório do mês.');

        return $this->redirect('/admin/financeiro/retencoes/tabelas?vigencia=' . urlencode((string) $request->input('vigencia_inicio', '')));
    }

    // ------------------------------------------------------------------
    // Fechamento de período (openspec/changes/financeiro-fechamento)
    // ------------------------------------------------------------------

    public function fechamento(Request $request)
    {
        return $this->view('admin/financeiro/fechamento', array_merge($this->flash('Fechamento de período'), array(
            'meses' => (new FechamentoService())->listarMeses(12),
            'podeGerenciar' => (new RbacService())->userHasPermission((int) Session::get('usuario_id'), 'financeiro.gerenciar'),
            'zipDisponivel' => class_exists('ZipArchive'),
        )));
    }

    public function fechamentoFechar(Request $request)
    {
        $competencia = (string) $request->input('competencia', '');
        $result = (new FechamentoService())->fechar($competencia, (string) $request->input('observacao', ''), Session::get('usuario_id'), $request->ip(), $request->userAgent());
        $this->flashResultado($result, 'Mês ' . substr($competencia, 5, 2) . '/' . substr($competencia, 0, 4) . ' fechado. Os lançamentos realizados dele não podem mais ser alterados.');

        return $this->redirect('/admin/financeiro/fechamento');
    }

    public function fechamentoReabrir(Request $request)
    {
        $competencia = (string) $request->input('competencia', '');
        $result = (new FechamentoService())->reabrir($competencia, (string) $request->input('justificativa', ''), Session::get('usuario_id'), $request->ip(), $request->userAgent());
        $this->flashResultado($result, 'Mês ' . substr($competencia, 5, 2) . '/' . substr($competencia, 0, 4) . ' reaberto.');

        return $this->redirect('/admin/financeiro/fechamento');
    }

    public function fechamentoPacote(Request $request)
    {
        $result = (new FechamentoService())->gerarPacote((string) $request->query('competencia', ''));
        if (empty($result['ok'])) {
            Session::flash('errors', $result['errors']);
            return $this->redirect('/admin/financeiro/fechamento');
        }
        $caminho = $result['caminho'];
        $partes = (function () use ($caminho) {
            $h = fopen($caminho, 'rb');
            try {
                while ($h && !feof($h)) {
                    yield fread($h, 65536);
                }
            } finally {
                if ($h) {
                    fclose($h);
                }
                @unlink($caminho);
            }
        })();

        return new StreamedResponse($partes, 200, array(
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="' . $result['nome'] . '"',
            'Content-Length' => (string) filesize($caminho),
            'Cache-Control' => 'no-store',
        ));
    }

    // ------------------------------------------------------------------

    private function flash($title)
    {
        return array(
            'title' => $title,
            'success' => Session::pullFlash('success'),
            'errors' => Session::pullFlash('errors', array()),
        );
    }

    private function flashResultado(array $result, $mensagemOk)
    {
        if (!empty($result['ok'])) {
            Session::flash('success', $mensagemOk);
            return;
        }
        $erros = !empty($result['errors']) ? array_values((array) $result['errors']) : array(isset($result['message']) ? $result['message'] : 'Não foi possível concluir a operação.');
        Session::flash('errors', $erros);
    }

    private function depoisDeSalvar(Request $request, array $result, $listUrl, $createUrl, $editPattern, $mensagem)
    {
        if (empty($result['ok'])) {
            $this->flashResultado($result, '');
            Session::flash('old_input', $request->all());
            $id = isset($result['id']) ? (int) $result['id'] : (int) $request->input('id', 0);

            return $this->redirect($id > 0 ? $this->buildActionUrl($editPattern, $id) : $createUrl);
        }

        $destino = $this->redirectAfterCrudSave($request, $result, array(
            'list_url' => $listUrl,
            'create_url' => $createUrl,
            'edit_url_pattern' => $editPattern,
            'success_messages' => array('default' => $mensagem),
        ));
        Session::flash('success', $destino['message']);

        return $this->redirect($destino['url']);
    }
}
