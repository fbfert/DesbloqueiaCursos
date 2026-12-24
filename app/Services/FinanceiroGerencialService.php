<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\FinCategoria;
use App\Models\FinCentroCusto;
use App\Models\FinConta;
use App\Models\FinFavorecido;
use App\Models\FinLancamento;
use App\Models\FinTaxaMeio;
use PDO;

/**
 * Financeiro gerencial (openspec/changes/financeiro-gerencial-base): contas, plano de contas,
 * centros de custo, taxas dos meios de pagamento e lançamentos manuais.
 *
 * Lançamentos automáticos (vendas, taxas, estornos, repasses) ficam em LancamentoAutomaticoService;
 * aqui eles só podem ser reclassificados (categoria e centro de custo).
 */
class FinanceiroGerencialService
{
    const TIPOS_CONTA = array('banco' => 'Banco', 'gateway' => 'Gateway de pagamento', 'caixa' => 'Caixa');

    const GRUPOS_DRE = array(
        'receita_bruta' => 'Receita bruta',
        'deducoes' => 'Deduções da receita',
        'custos_diretos' => 'Custos diretos',
        'despesas_operacionais' => 'Despesas operacionais',
        'resultado_financeiro' => 'Resultado financeiro',
        'impostos_lucro' => 'Impostos sobre o lucro',
    );

    const MEIOS = array(
        'abacatepay_pix' => 'AbacatePay — PIX',
        'abacatepay_cartao' => 'AbacatePay — cartão',
        'pix_manual' => 'PIX manual',
        'outro' => 'Outro meio',
    );

    const TIPOS_LANCAMENTO = array('receita' => 'Receita', 'despesa' => 'Despesa', 'transferencia' => 'Transferência');

    const ORIGENS = array(
        'manual' => 'Manual',
        'venda' => 'Venda',
        'taxa_venda' => 'Taxa da venda',
        'estorno_venda' => 'Estorno da venda',
        'repasse' => 'Repasse',
        'baixa' => 'Baixa de conta',
    );

    const STATUS = array(
        'previsto' => 'Em aberto',
        'quitado' => 'Quitada',
        'realizado' => 'Realizado',
        'cancelado' => 'Cancelada',
    );

    const MAX_PARCELAS = 60;

    private $contaModel;
    private $categoriaModel;
    private $centroModel;
    private $taxaModel;
    private $lancamentoModel;
    private $auditService;
    private $trashService;
    private $fileStorageService;

    public function __construct()
    {
        $this->contaModel = new FinConta();
        $this->categoriaModel = new FinCategoria();
        $this->centroModel = new FinCentroCusto();
        $this->taxaModel = new FinTaxaMeio();
        $this->lancamentoModel = new FinLancamento();
        $this->auditService = new AuditService();
        $this->trashService = new TrashService();
        $this->fileStorageService = new FileStorageService();
    }

    // ------------------------------------------------------------------
    // Contas
    // ------------------------------------------------------------------

    /** Contas com o saldo atual calculado. */
    public function listarContas($somenteAtivas = false)
    {
        $saldos = $this->contaModel->saldos();
        $contas = $this->contaModel->all($somenteAtivas);
        foreach ($contas as &$conta) {
            $conta['saldo_atual'] = isset($saldos[(int) $conta['id']]) ? $saldos[(int) $conta['id']] : (float) $conta['saldo_inicial'];
        }
        unset($conta);

        return $contas;
    }

    public function buscarConta($id)
    {
        return $this->contaModel->findById($id);
    }

    public function salvarConta(array $data, $actorUserId = null, $ip = null, $ua = null)
    {
        $id = isset($data['id']) ? (int) $data['id'] : 0;
        $atual = $id > 0 ? $this->contaModel->findById($id) : null;
        if ($id > 0 && !$atual) {
            return array('ok' => false, 'message' => 'Conta não encontrada.');
        }

        $payload = array(
            'nome' => trim((string) (isset($data['nome']) ? $data['nome'] : '')),
            'tipo' => isset($data['tipo']) ? (string) $data['tipo'] : '',
            'banco' => trim((string) (isset($data['banco']) ? $data['banco'] : '')),
            'agencia' => trim((string) (isset($data['agencia']) ? $data['agencia'] : '')),
            'numero' => trim((string) (isset($data['numero']) ? $data['numero'] : '')),
            'saldo_inicial' => self::parseValor(isset($data['saldo_inicial']) && $data['saldo_inicial'] !== '' ? $data['saldo_inicial'] : '0'),
            'data_abertura' => trim((string) (isset($data['data_abertura']) ? $data['data_abertura'] : '')),
        );

        $erros = array();
        if ($payload['nome'] === '') {
            $erros[] = 'Informe o nome da conta.';
        }
        if (!isset(self::TIPOS_CONTA[$payload['tipo']])) {
            $erros[] = 'Escolha o tipo da conta.';
        }
        if ($payload['saldo_inicial'] === null) {
            $erros[] = 'Informe um saldo inicial válido.';
        }
        if ($payload['data_abertura'] !== '' && !self::dataValida($payload['data_abertura'])) {
            $erros[] = 'Informe uma data de abertura válida.';
        }
        if ($erros) {
            return array('ok' => false, 'errors' => $erros, 'id' => $id);
        }

        if ($atual) {
            $this->contaModel->update($id, $payload);
            $this->auditService->record('financeiro.conta.atualizada', 'fin_conta', $id, array('antes' => $atual, 'depois' => $payload), $actorUserId, $ip, $ua);
        } else {
            $id = $this->contaModel->create($payload);
            $this->auditService->record('financeiro.conta.criada', 'fin_conta', $id, $payload, $actorUserId, $ip, $ua);
        }

        return array('ok' => true, 'id' => $id);
    }

    public function arquivarConta($id, $arquivar, $actorUserId = null, $ip = null, $ua = null)
    {
        $conta = $this->contaModel->findById($id);
        if (!$conta) {
            return array('ok' => false, 'message' => 'Conta não encontrada.');
        }
        if ($arquivar && in_array((int) $id, $this->contasEmUsoNasConfiguracoes(), true)) {
            return array('ok' => false, 'message' => 'Esta conta é a conta padrão nas configurações financeiras. Troque a conta padrão antes de arquivá-la.');
        }

        $this->contaModel->setArquivada($id, $arquivar);
        $this->auditService->record($arquivar ? 'financeiro.conta.arquivada' : 'financeiro.conta.reativada', 'fin_conta', $id, array(), $actorUserId, $ip, $ua);

        return array('ok' => true);
    }

    public function excluirConta($id, $justificativa, $actorUserId = null, $ip = null, $ua = null)
    {
        $conta = $this->contaModel->findById($id);
        if (!$conta) {
            return array('ok' => false, 'message' => 'Conta não encontrada.');
        }
        if ($this->contaModel->contarLancamentos($id) > 0) {
            return array('ok' => false, 'message' => 'Esta conta tem lançamentos e não pode ser excluída. Arquive-a para que não apareça em novos lançamentos.', 'oferecer_arquivar' => true);
        }
        if (in_array((int) $id, $this->contasEmUsoNasConfiguracoes(), true)) {
            return array('ok' => false, 'message' => 'Esta conta é a conta padrão nas configurações financeiras e não pode ser excluída.');
        }
        try {
            $this->trashService->record('fin_conta', $id, $justificativa, $conta, $actorUserId, $ip, $ua);
        } catch (\InvalidArgumentException $e) {
            return array('ok' => false, 'message' => 'Informe a justificativa da exclusão.');
        }

        $this->contaModel->softDelete($id);
        $this->auditService->record('financeiro.conta.excluida', 'fin_conta', $id, array('justificativa' => $justificativa), $actorUserId, $ip, $ua);

        return array('ok' => true);
    }

    private function contasEmUsoNasConfiguracoes()
    {
        try {
            $row = Database::connection()->query(
                'SELECT conta_pix_manual_id, conta_abacatepay_id, conta_repasse_padrao_id
                 FROM configuracoes_financeiras WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 1'
            )->fetch(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return array();
        }

        return $row ? array_values(array_filter(array_map('intval', $row))) : array();
    }

    // ------------------------------------------------------------------
    // Plano de contas
    // ------------------------------------------------------------------

    public function listarCategorias($somenteAtivas = false)
    {
        return $this->categoriaModel->all($somenteAtivas);
    }

    public function buscarCategoria($id)
    {
        return $this->categoriaModel->findById($id);
    }

    public function salvarCategoria(array $data, $actorUserId = null, $ip = null, $ua = null)
    {
        $id = isset($data['id']) ? (int) $data['id'] : 0;
        $atual = $id > 0 ? $this->categoriaModel->findById($id) : null;
        if ($id > 0 && !$atual) {
            return array('ok' => false, 'message' => 'Categoria não encontrada.');
        }

        $payload = array(
            'parent_id' => !empty($data['parent_id']) ? (int) $data['parent_id'] : null,
            'nome' => trim((string) (isset($data['nome']) ? $data['nome'] : '')),
            'tipo' => isset($data['tipo']) ? (string) $data['tipo'] : '',
            'grupo_dre' => isset($data['grupo_dre']) ? (string) $data['grupo_dre'] : '',
            'codigo_contabil' => trim((string) (isset($data['codigo_contabil']) ? $data['codigo_contabil'] : '')),
            'ativa' => !empty($data['ativa']) ? 1 : 0,
            'ordem' => isset($data['ordem']) && $data['ordem'] !== '' ? (int) $data['ordem'] : 0,
        );

        $erros = array();
        if ($payload['nome'] === '') {
            $erros[] = 'Informe o nome da categoria.';
        }
        if (!in_array($payload['tipo'], array('receita', 'despesa'), true)) {
            $erros[] = 'Escolha se a categoria é de receita ou de despesa.';
        }
        if (!isset(self::GRUPOS_DRE[$payload['grupo_dre']])) {
            $erros[] = 'Escolha o grupo da DRE.';
        }
        if (strlen($payload['codigo_contabil']) > 40) {
            $erros[] = 'O código contábil pode ter até 40 caracteres.';
        }

        if ($payload['parent_id'] !== null) {
            $pai = $this->categoriaModel->findById($payload['parent_id']);
            if (!$pai) {
                $erros[] = 'Categoria superior não encontrada.';
            } elseif (!empty($pai['parent_id'])) {
                $erros[] = 'O plano de contas tem no máximo dois níveis: escolha uma categoria de primeiro nível como superior.';
            } elseif ($pai['tipo'] !== $payload['tipo']) {
                $erros[] = 'A subcategoria precisa ser do mesmo tipo (receita ou despesa) da categoria superior.';
            } elseif ($id > 0 && (int) $pai['id'] === $id) {
                $erros[] = 'Uma categoria não pode ser superior a si mesma.';
            }
            if ($id > 0 && $this->categoriaModel->contarFilhos($id) > 0) {
                $erros[] = 'Esta categoria tem subcategorias e por isso precisa continuar no primeiro nível.';
            }
        }

        if ($atual && !empty($atual['chave_sistema'])) {
            if (!$payload['ativa']) {
                $erros[] = 'Esta categoria é usada pelos lançamentos automáticos e não pode ser desativada.';
            }
            if ($payload['tipo'] !== $atual['tipo']) {
                $erros[] = 'O tipo de uma categoria usada pelos lançamentos automáticos não pode mudar.';
            }
        }
        if ($atual && $payload['tipo'] !== $atual['tipo'] && $this->categoriaModel->contarLancamentos($id) > 0) {
            $erros[] = 'Esta categoria já tem lançamentos e não pode mudar de tipo.';
        }
        if ($atual && $payload['tipo'] !== $atual['tipo'] && $this->categoriaModel->contarFilhos($id) > 0) {
            $erros[] = 'Esta categoria tem subcategorias e não pode mudar de tipo.';
        }

        if ($erros) {
            return array('ok' => false, 'errors' => array_values(array_unique($erros)), 'id' => $id);
        }

        if ($atual) {
            $this->categoriaModel->update($id, $payload);
            $this->auditService->record('financeiro.categoria.atualizada', 'fin_categoria', $id, array('antes' => $atual, 'depois' => $payload), $actorUserId, $ip, $ua);
        } else {
            $id = $this->categoriaModel->create($payload);
            $this->auditService->record('financeiro.categoria.criada', 'fin_categoria', $id, $payload, $actorUserId, $ip, $ua);
        }

        return array('ok' => true, 'id' => $id);
    }

    public function excluirCategoria($id, $justificativa, $actorUserId = null, $ip = null, $ua = null)
    {
        $categoria = $this->categoriaModel->findById($id);
        if (!$categoria) {
            return array('ok' => false, 'message' => 'Categoria não encontrada.');
        }
        if (!empty($categoria['chave_sistema'])) {
            return array('ok' => false, 'message' => 'Esta categoria é usada pelos lançamentos automáticos e não pode ser excluída.');
        }
        if ($this->categoriaModel->contarLancamentos($id) > 0) {
            return array('ok' => false, 'message' => 'Esta categoria tem lançamentos e não pode ser excluída. Desative-a para que não apareça em novos lançamentos.');
        }
        if ($this->categoriaModel->contarFilhos($id) > 0) {
            return array('ok' => false, 'message' => 'Exclua ou mova as subcategorias antes de excluir esta categoria.');
        }
        try {
            $this->trashService->record('fin_categoria', $id, $justificativa, $categoria, $actorUserId, $ip, $ua);
        } catch (\InvalidArgumentException $e) {
            return array('ok' => false, 'message' => 'Informe a justificativa da exclusão.');
        }

        $this->categoriaModel->delete($id);
        $this->auditService->record('financeiro.categoria.excluida', 'fin_categoria', $id, array('justificativa' => $justificativa), $actorUserId, $ip, $ua);

        return array('ok' => true);
    }

    // ------------------------------------------------------------------
    // Centros de custo
    // ------------------------------------------------------------------

    public function listarCentrosCusto($somenteAtivos = false)
    {
        return $this->centroModel->all($somenteAtivos);
    }

    public function buscarCentroCusto($id)
    {
        return $this->centroModel->findById($id);
    }

    public function salvarCentroCusto(array $data, $actorUserId = null, $ip = null, $ua = null)
    {
        $id = isset($data['id']) ? (int) $data['id'] : 0;
        $atual = $id > 0 ? $this->centroModel->findById($id) : null;
        if ($id > 0 && !$atual) {
            return array('ok' => false, 'message' => 'Centro de custo não encontrado.');
        }

        $payload = array(
            'nome' => trim((string) (isset($data['nome']) ? $data['nome'] : '')),
            'ativo' => !empty($data['ativo']) ? 1 : 0,
        );
        if ($payload['nome'] === '') {
            return array('ok' => false, 'errors' => array('Informe o nome do centro de custo.'), 'id' => $id);
        }

        if ($atual) {
            $this->centroModel->update($id, $payload);
            $this->auditService->record('financeiro.centro_custo.atualizado', 'fin_centro_custo', $id, array('antes' => $atual, 'depois' => $payload), $actorUserId, $ip, $ua);
        } else {
            $id = $this->centroModel->create($payload);
            $this->auditService->record('financeiro.centro_custo.criado', 'fin_centro_custo', $id, $payload, $actorUserId, $ip, $ua);
        }

        return array('ok' => true, 'id' => $id);
    }

    // ------------------------------------------------------------------
    // Taxas dos meios de pagamento
    // ------------------------------------------------------------------

    public function listarTaxas()
    {
        return $this->taxaModel->all();
    }

    public function buscarTaxa($id)
    {
        return $this->taxaModel->findById($id);
    }

    public function salvarTaxa(array $data, $actorUserId = null, $ip = null, $ua = null)
    {
        $id = isset($data['id']) ? (int) $data['id'] : 0;
        $atual = $id > 0 ? $this->taxaModel->findById($id) : null;
        if ($id > 0 && !$atual) {
            return array('ok' => false, 'message' => 'Taxa não encontrada.');
        }

        $payload = array(
            'meio' => isset($data['meio']) ? (string) $data['meio'] : '',
            'percentual' => self::parseValor(isset($data['percentual']) && $data['percentual'] !== '' ? $data['percentual'] : '0', 4),
            'valor_fixo' => self::parseValor(isset($data['valor_fixo']) && $data['valor_fixo'] !== '' ? $data['valor_fixo'] : '0'),
            'vigente_desde' => trim((string) (isset($data['vigente_desde']) ? $data['vigente_desde'] : '')),
        );

        $erros = array();
        if (!isset(self::MEIOS[$payload['meio']])) {
            $erros[] = 'Escolha o meio de pagamento.';
        }
        if ($payload['percentual'] === null || $payload['percentual'] < 0 || $payload['percentual'] >= 100) {
            $erros[] = 'Informe um percentual entre 0 e 99,9999.';
        }
        if ($payload['valor_fixo'] === null || $payload['valor_fixo'] < 0) {
            $erros[] = 'Informe um valor fixo igual ou maior que zero.';
        }
        if (!self::dataValida($payload['vigente_desde'])) {
            $erros[] = 'Informe a data de início da vigência.';
        }
        if (!$erros && $this->taxaModel->existeVigencia($payload['meio'], $payload['vigente_desde'], $id)) {
            $erros[] = 'Já existe uma taxa deste meio com vigência a partir desta data.';
        }
        if ($erros) {
            return array('ok' => false, 'errors' => $erros, 'id' => $id);
        }

        if ($atual) {
            $this->taxaModel->update($id, $payload);
            $this->auditService->record('financeiro.taxa.atualizada', 'fin_taxa_meio', $id, array('antes' => $atual, 'depois' => $payload), $actorUserId, $ip, $ua);
        } else {
            $id = $this->taxaModel->create($payload);
            $this->auditService->record('financeiro.taxa.criada', 'fin_taxa_meio', $id, $payload, $actorUserId, $ip, $ua);
        }

        return array('ok' => true, 'id' => $id);
    }

    // ------------------------------------------------------------------
    // Lançamentos
    // ------------------------------------------------------------------

    public function buscarLancamento($id)
    {
        return $this->lancamentoModel->findById($id);
    }

    public function normalizarFiltros(array $q)
    {
        $f = array(
            'periodo_por' => isset($q['periodo_por']) && $q['periodo_por'] === 'competencia' ? 'competencia' : 'caixa',
            'data_inicio' => isset($q['data_inicio']) && self::dataValida($q['data_inicio']) ? $q['data_inicio'] : date('Y-m-01'),
            'data_fim' => isset($q['data_fim']) && self::dataValida($q['data_fim']) ? $q['data_fim'] : date('Y-m-t'),
            'competencia_inicio' => isset($q['competencia_inicio']) && self::competenciaValida($q['competencia_inicio']) ? $q['competencia_inicio'] : date('Y-m'),
            'competencia_fim' => isset($q['competencia_fim']) && self::competenciaValida($q['competencia_fim']) ? $q['competencia_fim'] : '',
            'tipo' => isset($q['tipo']) && isset(self::TIPOS_LANCAMENTO[$q['tipo']]) ? $q['tipo'] : '',
            'conta_id' => isset($q['conta_id']) ? (int) $q['conta_id'] : 0,
            'categoria_id' => isset($q['categoria_id']) ? (int) $q['categoria_id'] : 0,
            'centro_custo_id' => isset($q['centro_custo_id']) ? (int) $q['centro_custo_id'] : 0,
            'curso_evento_id' => isset($q['curso_evento_id']) ? (int) $q['curso_evento_id'] : 0,
            'turma_id' => isset($q['turma_id']) ? (int) $q['turma_id'] : 0,
            'favorecido_id' => isset($q['favorecido_id']) ? (int) $q['favorecido_id'] : 0,
            'origem' => isset($q['origem']) && in_array($q['origem'], array('manual', 'automatico'), true) ? $q['origem'] : '',
        );
        if ($f['competencia_fim'] === '') {
            $f['competencia_fim'] = $f['competencia_inicio'];
        }

        return $f;
    }

    public function painelLancamentos(array $query)
    {
        $filtros = $this->normalizarFiltros($query);

        return array(
            'filtros' => $filtros,
            'lancamentos' => $this->lancamentoModel->listar($filtros, 1000),
            'totais' => $this->lancamentoModel->totais($filtros),
            'por_categoria' => $this->lancamentoModel->somaPorCategoria($filtros),
            'opcoes' => $this->opcoesFormulario(false),
        );
    }

    /** Contas, categorias, centros, cursos e turmas para formulários e filtros. */
    public function opcoesFormulario($somenteAtivos = true)
    {
        $pdo = Database::connection();

        return array(
            'contas' => $this->listarContas($somenteAtivos),
            'categorias' => $this->categoriaModel->all($somenteAtivos),
            'centros' => $this->centroModel->all($somenteAtivos),
            'cursos' => $pdo->query('SELECT id, nome, tipo FROM cursos_eventos WHERE deleted_at IS NULL ORDER BY nome ASC')->fetchAll(PDO::FETCH_ASSOC),
            'turmas' => $pdo->query('SELECT t.id, t.nome, t.curso_evento_id FROM turmas t WHERE t.deleted_at IS NULL ORDER BY t.nome ASC')->fetchAll(PDO::FETCH_ASSOC),
            'favorecidos' => (new FinFavorecido())->all($somenteAtivos),
        );
    }

    /**
     * Cria ou edita um lançamento. Lançamento manual: todos os campos, com auditoria.
     * Lançamento automático: só categoria e centro de custo (reclassificação).
     */
    public function salvarLancamento(array $data, ?array $arquivo = null, $actorUserId = null, $ip = null, $ua = null)
    {
        $id = isset($data['id']) ? (int) $data['id'] : 0;
        $atual = $id > 0 ? $this->lancamentoModel->findById($id) : null;
        if ($id > 0 && !$atual) {
            return array('ok' => false, 'message' => 'Lançamento não encontrado.');
        }

        if ($atual && $atual['origem'] !== 'manual') {
            return $this->reclassificar($atual, $data, $actorUserId, $ip, $ua);
        }

        // Fase 3: conta a pagar/receber. A situação só é escolhida na criação.
        $previsto = $atual
            ? $atual['status'] !== 'realizado'
            : (isset($data['situacao']) && $data['situacao'] === 'previsto');
        if ($atual && in_array($atual['status'], array('quitado', 'cancelado'), true)) {
            return array('ok' => false, 'errors' => array(
                $atual['status'] === 'quitado'
                    ? 'Esta conta já foi quitada e não pode ser editada. Para corrigi-la, desfaça a baixa em Contas a pagar e a receber.'
                    : 'Esta conta foi cancelada e não pode ser editada.',
            ), 'id' => $id);
        }
        $comBaixa = $atual && $previsto && $this->lancamentoModel->temBaixa($atual);
        $parcelas = !$atual && $previsto ? (int) (isset($data['parcelas']) && $data['parcelas'] !== '' ? $data['parcelas'] : 1) : 1;

        $tipo = isset($data['tipo']) ? (string) $data['tipo'] : '';
        $dataCaixa = trim((string) (isset($data['data_caixa']) ? $data['data_caixa'] : ''));
        $competencia = trim((string) (isset($data['competencia']) ? $data['competencia'] : ''));
        if ($competencia === '' && self::dataValida($dataCaixa)) {
            $competencia = substr($dataCaixa, 0, 7);
        }

        $payload = array(
            'tipo' => $tipo,
            'data_caixa' => $dataCaixa,
            'competencia' => $competencia,
            'valor' => self::parseValor(isset($data['valor']) ? $data['valor'] : ''),
            'conta_id' => isset($data['conta_id']) ? (int) $data['conta_id'] : 0,
            'conta_destino_id' => !empty($data['conta_destino_id']) ? (int) $data['conta_destino_id'] : null,
            'categoria_id' => !empty($data['categoria_id']) ? (int) $data['categoria_id'] : null,
            'centro_custo_id' => !empty($data['centro_custo_id']) ? (int) $data['centro_custo_id'] : null,
            'curso_evento_id' => !empty($data['curso_evento_id']) ? (int) $data['curso_evento_id'] : null,
            'turma_id' => !empty($data['turma_id']) ? (int) $data['turma_id'] : null,
            'favorecido_id' => !empty($data['favorecido_id']) ? (int) $data['favorecido_id'] : null,
            'numero_documento' => self::textoOuNull(isset($data['numero_documento']) ? $data['numero_documento'] : '', 80),
            'descricao' => self::textoOuNull(isset($data['descricao']) ? $data['descricao'] : '', 255),
        );

        $erros = $this->validarLancamento($payload, $atual);
        if ($previsto) {
            $erros = str_replace('Informe a data de caixa (quando o dinheiro entrou ou saiu).', 'Informe a data de vencimento.', $erros);
            if ($tipo === 'transferencia') {
                $erros[] = 'Transferência entre contas não pode ficar prevista: lance-a quando o dinheiro for movimentado.';
            }
            if ($parcelas < 1 || $parcelas > self::MAX_PARCELAS) {
                $erros[] = 'O número de parcelas precisa ficar entre 1 e ' . self::MAX_PARCELAS . '.';
            }
            if ($comBaixa) {
                foreach (array('tipo' => 'o tipo', 'conta_id' => 'a conta') as $campo => $rotulo) {
                    if ((string) $payload[$campo] !== (string) $atual[$campo]) {
                        $erros[] = 'Esta conta já tem baixa: não dá para mudar ' . $rotulo . '. Desfaça as baixas antes.';
                    }
                }
                if ($payload['valor'] !== null && round($payload['valor'], 2) !== round((float) $atual['valor'], 2)) {
                    $erros[] = 'Esta conta já tem baixa: o valor em aberto não pode ser alterado aqui. Desfaça as baixas antes ou cancele o restante.';
                }
            }
        }
        if ($erros) {
            return array('ok' => false, 'errors' => array_values(array_unique($erros)), 'id' => $id);
        }
        if (!$previsto) {
            // Fechamento de período (financeiro-fechamento, D3): mensagem antes de gravar.
            $fechado = $atual ? FechamentoService::mesFechadoDaLinha($atual) : null;
            if ($fechado === null) {
                $fechado = FechamentoService::mesFechadoDaLinha(array('status' => 'realizado') + $payload);
            }
            if ($fechado !== null) {
                return array('ok' => false, 'errors' => array(PeriodoFechadoException::para($fechado)->getMessage()), 'id' => $id);
            }
        }

        if ($previsto && !$comBaixa) {
            $payload['valor_original'] = $payload['valor'];
        }
        if (!$atual && $previsto) {
            $payload['status'] = 'previsto';
        }

        if ($tipo === 'transferencia') {
            $payload['categoria_id'] = null;
        } else {
            $payload['conta_destino_id'] = null;
        }

        if (!empty($arquivo) && !empty($arquivo['tmp_name'])) {
            try {
                $stored = $this->fileStorageService->storeUploadedFile($arquivo, 'financeiro/lancamentos', 'lancamento', array(
                    'max_size_bytes' => 20 * 1024 * 1024,
                    'allowed_extensions' => array('pdf', 'jpg', 'jpeg', 'png', 'webp', 'xml'),
                    'allowed_mime_types' => array('application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'text/xml', 'application/xml'),
                ));
                $payload['anexo_caminho'] = $stored['relative_path'];
                $payload['anexo_nome_original'] = $stored['original_name'];
            } catch (\Throwable $e) {
                return array('ok' => false, 'errors' => array('Não foi possível anexar o arquivo: ' . $e->getMessage()), 'id' => $id);
            }
        }

        if ($atual) {
            $this->lancamentoModel->update($id, $payload);
            $this->auditService->record('financeiro.lancamento.atualizado', 'fin_lancamento', $id, array('antes' => $atual, 'depois' => $payload), $actorUserId, $ip, $ua);
        } elseif ($parcelas > 1) {
            $ids = $this->criarParcelas($payload, $parcelas, $actorUserId, $ip, $ua);
            $id = $ids[0];
            Logger::info('financeiro.lancamento.parcelado', array('primeiro_id' => $id, 'parcelas' => $parcelas, 'usuario_id' => $actorUserId));

            return array('ok' => true, 'id' => $id, 'ids' => $ids);
        } else {
            $payload['origem'] = 'manual';
            $payload['criado_por_usuario_id'] = $actorUserId ? (int) $actorUserId : null;
            $id = $this->lancamentoModel->create($payload);
            $this->auditService->record('financeiro.lancamento.criado', 'fin_lancamento', $id, $payload, $actorUserId, $ip, $ua);
        }

        Logger::info('financeiro.lancamento.salvo', array('id' => $id, 'tipo' => $tipo, 'usuario_id' => $actorUserId));

        return array('ok' => true, 'id' => $id);
    }

    /**
     * Divide um previsto em N parcelas mensais (D4 de financeiro-contas-pagar-receber): mesmo
     * grupo, vencimento mês a mês (limitado ao fim do mês), resto dos centavos na última e anexo só
     * na primeira. Tudo numa transação.
     */
    private function criarParcelas(array $payload, $n, $actorUserId, $ip, $ua)
    {
        $total = (float) $payload['valor'];
        $centavos = (int) round($total * 100);
        $parte = intdiv($centavos, $n) / 100;
        $grupo = 'p' . str_replace('.', '', uniqid('', true));
        $descricao = (string) $payload['descricao'];
        $pdo = Database::connection();
        $propria = !$pdo->inTransaction();
        if ($propria) {
            $pdo->beginTransaction();
        }

        try {
            $ids = array();
            for ($i = 1; $i <= $n; $i++) {
                $p = $payload;
                $p['valor'] = $i < $n ? $parte : ($centavos - intdiv($centavos, $n) * ($n - 1)) / 100;
                $p['valor_original'] = $p['valor'];
                $p['data_caixa'] = self::somarMeses($payload['data_caixa'], $i - 1);
                $p['descricao'] = trim($descricao . ' (parcela ' . $i . '/' . $n . ')');
                $p['parcela_grupo'] = $grupo;
                $p['parcela_numero'] = $i;
                $p['parcela_total'] = $n;
                $p['origem'] = 'manual';
                $p['criado_por_usuario_id'] = $actorUserId ? (int) $actorUserId : null;
                if ($i > 1) {
                    unset($p['anexo_caminho'], $p['anexo_nome_original']);
                }
                $ids[] = $this->lancamentoModel->create($p);
            }
            $this->auditService->record('financeiro.lancamento.parcelado', 'fin_lancamento', $ids[0], array('parcelas' => $n, 'grupo' => $grupo, 'ids' => $ids, 'total' => $total), $actorUserId, $ip, $ua);
            if ($propria) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($propria && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return $ids;
    }

    /** Soma meses a uma data AAAA-MM-DD mantendo o dia, limitado ao último dia do mês. */
    public static function somarMeses($data, $meses)
    {
        $dia = (int) substr($data, 8, 2);
        $primeiro = strtotime(substr($data, 0, 7) . '-01 +' . (int) $meses . ' months');
        $ultimo = (int) date('t', $primeiro);

        return date('Y-m-', $primeiro) . str_pad((string) min($dia, $ultimo), 2, '0', STR_PAD_LEFT);
    }

    private function validarLancamento(array $p, ?array $atual)
    {
        $erros = array();

        if (!isset(self::TIPOS_LANCAMENTO[$p['tipo']])) {
            $erros[] = 'Escolha o tipo do lançamento: receita, despesa ou transferência.';
        }
        if (!self::dataValida($p['data_caixa'])) {
            $erros[] = 'Informe a data de caixa (quando o dinheiro entrou ou saiu).';
        }
        if (!self::competenciaValida($p['competencia'])) {
            $erros[] = 'Informe a competência no formato AAAA-MM.';
        }
        if ($p['valor'] === null || $p['valor'] <= 0) {
            $erros[] = 'O valor precisa ser maior que zero.';
        }

        $erros = array_merge($erros, $this->validarContaAtiva($p['conta_id'], $atual ? (int) $atual['conta_id'] : 0, 'a conta'));

        if ($p['tipo'] === 'transferencia') {
            if (empty($p['conta_destino_id'])) {
                $erros[] = 'Escolha a conta de destino da transferência.';
            } elseif ((int) $p['conta_destino_id'] === (int) $p['conta_id']) {
                $erros[] = 'A conta de origem e a de destino precisam ser diferentes.';
            } else {
                $erros = array_merge($erros, $this->validarContaAtiva($p['conta_destino_id'], $atual ? (int) $atual['conta_destino_id'] : 0, 'a conta de destino'));
            }
        } elseif (isset(self::TIPOS_LANCAMENTO[$p['tipo']])) {
            if (empty($p['categoria_id'])) {
                $erros[] = 'Escolha a categoria do lançamento.';
            } else {
                $categoria = $this->categoriaModel->findById($p['categoria_id']);
                if (!$categoria) {
                    $erros[] = 'Categoria não encontrada.';
                } elseif ($categoria['tipo'] !== $p['tipo']) {
                    $erros[] = 'A categoria "' . $categoria['nome'] . '" é de ' . ($categoria['tipo'] === 'receita' ? 'receita' : 'despesa')
                        . ' e não pode ser usada num lançamento de ' . ($p['tipo'] === 'receita' ? 'receita' : 'despesa') . '.';
                } elseif (empty($categoria['ativa']) && (!$atual || (int) $atual['categoria_id'] !== (int) $categoria['id'])) {
                    $erros[] = 'A categoria "' . $categoria['nome'] . '" está desativada.';
                }
            }
        }

        if (!empty($p['centro_custo_id'])) {
            $centro = $this->centroModel->findById($p['centro_custo_id']);
            if (!$centro) {
                $erros[] = 'Centro de custo não encontrado.';
            } elseif (empty($centro['ativo']) && (!$atual || (int) $atual['centro_custo_id'] !== (int) $centro['id'])) {
                $erros[] = 'O centro de custo "' . $centro['nome'] . '" está desativado.';
            }
        }

        if (!empty($p['favorecido_id'])) {
            $favorecido = (new FinFavorecido())->findById($p['favorecido_id']);
            if (!$favorecido) {
                $erros[] = 'Favorecido não encontrado.';
            } elseif (empty($favorecido['ativo']) && (!$atual || (int) $atual['favorecido_id'] !== (int) $favorecido['id'])) {
                $erros[] = 'O favorecido "' . $favorecido['nome'] . '" está desativado.';
            }
        }

        if (!empty($p['turma_id'])) {
            $stmt = Database::connection()->prepare('SELECT curso_evento_id FROM turmas WHERE id = :id AND deleted_at IS NULL');
            $stmt->execute(array('id' => (int) $p['turma_id']));
            $cursoDaTurma = $stmt->fetchColumn();
            if ($cursoDaTurma === false) {
                $erros[] = 'Turma não encontrada.';
            } elseif (!empty($p['curso_evento_id']) && (int) $cursoDaTurma !== (int) $p['curso_evento_id']) {
                $erros[] = 'A turma escolhida não pertence ao curso/evento escolhido.';
            }
        }

        return $erros;
    }

    private function validarContaAtiva($contaId, $contaAtualId, $rotulo)
    {
        if (empty($contaId)) {
            return array('Escolha ' . $rotulo . '.');
        }
        $conta = $this->contaModel->findById($contaId);
        if (!$conta) {
            return array(ucfirst($rotulo) . ' não foi encontrada.');
        }
        if (!empty($conta['arquivada']) && (int) $contaId !== (int) $contaAtualId) {
            return array('A conta "' . $conta['nome'] . '" está arquivada e não recebe novos lançamentos.');
        }

        return array();
    }

    /** Lançamento automático: só categoria e centro de custo mudam. */
    private function reclassificar(array $atual, array $data, $actorUserId, $ip, $ua)
    {
        $id = (int) $atual['id'];
        $fechado = FechamentoService::mesFechadoDaLinha($atual);
        if ($fechado !== null) {
            return array('ok' => false, 'errors' => array(PeriodoFechadoException::para($fechado)->getMessage()), 'id' => $id);
        }

        foreach (array('valor', 'data_caixa', 'competencia', 'conta_id', 'tipo') as $campo) {
            if (!array_key_exists($campo, $data) || $data[$campo] === '' || $data[$campo] === null) {
                continue;
            }
            $informado = $campo === 'valor' ? self::parseValor($data[$campo]) : (string) $data[$campo];
            $original = $campo === 'valor' ? round((float) $atual[$campo], 2) : (string) $atual[$campo];
            if ($informado != $original) {
                return array(
                    'ok' => false,
                    'errors' => array('Lançamentos gerados pelo sistema não podem ter valor, data, conta ou tipo alterados. Você pode apenas trocar a categoria ou o centro de custo; para corrigir o valor, faça um lançamento de ajuste.'),
                    'id' => $id,
                );
            }
        }

        $payload = array(
            'categoria_id' => !empty($data['categoria_id']) ? (int) $data['categoria_id'] : (int) $atual['categoria_id'],
            'centro_custo_id' => !empty($data['centro_custo_id']) ? (int) $data['centro_custo_id'] : null,
        );

        $categoria = $this->categoriaModel->findById($payload['categoria_id']);
        if (!$categoria || $categoria['tipo'] !== $atual['tipo']) {
            return array('ok' => false, 'errors' => array('Escolha uma categoria de ' . ($atual['tipo'] === 'receita' ? 'receita' : 'despesa') . '.'), 'id' => $id);
        }
        if (empty($categoria['ativa']) && (int) $categoria['id'] !== (int) $atual['categoria_id']) {
            return array('ok' => false, 'errors' => array('A categoria "' . $categoria['nome'] . '" está desativada.'), 'id' => $id);
        }
        if (!empty($payload['centro_custo_id']) && !$this->centroModel->findById($payload['centro_custo_id'])) {
            return array('ok' => false, 'errors' => array('Centro de custo não encontrado.'), 'id' => $id);
        }

        $this->lancamentoModel->update($id, $payload);
        $this->auditService->record('financeiro.lancamento.reclassificado', 'fin_lancamento', $id, array(
            'antes' => array('categoria_id' => $atual['categoria_id'], 'centro_custo_id' => $atual['centro_custo_id']),
            'depois' => $payload,
        ), $actorUserId, $ip, $ua);

        return array('ok' => true, 'id' => $id);
    }

    public function excluirLancamento($id, $justificativa, $actorUserId = null, $ip = null, $ua = null)
    {
        $lancamento = $this->lancamentoModel->findById($id);
        if (!$lancamento) {
            return array('ok' => false, 'message' => 'Lançamento não encontrado.');
        }
        if ($lancamento['origem'] === 'baixa') {
            return array('ok' => false, 'message' => 'Este lançamento é a baixa de uma conta a pagar ou a receber. Para removê-lo, use "Desfazer baixa" em Contas a pagar e a receber.');
        }
        if ($lancamento['origem'] !== 'manual') {
            return array('ok' => false, 'message' => 'Lançamentos gerados pelo sistema não podem ser excluídos. Para corrigir, faça um lançamento de ajuste.');
        }
        if ($lancamento['status'] !== 'realizado' && $this->lancamentoModel->temBaixa($lancamento)) {
            return array('ok' => false, 'message' => 'Esta conta já tem baixa e não pode ser excluída. Desfaça as baixas antes, ou cancele o valor que ainda está em aberto.');
        }
        if (trim((string) $justificativa) === '') {
            return array('ok' => false, 'message' => 'Informe a justificativa da exclusão.');
        }
        $fechado = FechamentoService::mesFechadoDaLinha($lancamento);
        if ($fechado !== null) {
            return array('ok' => false, 'message' => PeriodoFechadoException::para($fechado)->getMessage());
        }

        $this->trashService->record('fin_lancamento', $id, $justificativa, $lancamento, $actorUserId, $ip, $ua);
        $this->lancamentoModel->softDelete($id);
        $this->auditService->record('financeiro.lancamento.excluido', 'fin_lancamento', $id, array('justificativa' => $justificativa), $actorUserId, $ip, $ua);

        return array('ok' => true);
    }

    /** Anexo de um lançamento, para a rota protegida. */
    public function anexoLancamento($id)
    {
        $lancamento = $this->lancamentoModel->findById($id);
        if (!$lancamento || empty($lancamento['anexo_caminho'])) {
            return null;
        }
        $caminho = $this->fileStorageService->privatePath($lancamento['anexo_caminho']);
        if (!is_file($caminho)) {
            return null;
        }
        $tipo = function_exists('mime_content_type') ? (string) @mime_content_type($caminho) : '';

        return array(
            'caminho' => $caminho,
            'nome' => $lancamento['anexo_nome_original'] ?: basename($caminho),
            'tipo' => $tipo !== '' ? $tipo : 'application/octet-stream',
        );
    }

    // ------------------------------------------------------------------
    // Exportação para o contador
    // ------------------------------------------------------------------

    /**
     * Linhas do CSV mensal para o contador (separador ";", UTF-8 com BOM, como no resto do
     * projeto). $por = "competencia" ou "caixa"; $mes = AAAA-MM.
     *
     * @return array{ok: bool, message?: string, filename?: string, linhas?: \Generator}
     */
    public function exportarContador($por, $mes)
    {
        if (!self::competenciaValida($mes)) {
            return array('ok' => false, 'message' => 'Informe o mês no formato AAAA-MM.');
        }
        $por = $por === 'caixa' ? 'caixa' : 'competencia';
        $filtros = $por === 'competencia'
            ? array('periodo_por' => 'competencia', 'competencia_inicio' => $mes, 'competencia_fim' => $mes)
            : array('periodo_por' => 'caixa', 'data_inicio' => $mes . '-01', 'data_fim' => date('Y-m-t', strtotime($mes . '-01')));

        $model = $this->lancamentoModel;
        $gerador = function () use ($model, $filtros, $por, $mes) {
            yield "\xEF\xBB\xBF" . self::csvRow(array('Lançamentos — ' . ($por === 'competencia' ? 'competência ' : 'caixa de ') . $mes));
            yield self::csvRow(array('Data de caixa', 'Competência', 'Tipo', 'Valor', 'Conta', 'Conta de destino', 'Categoria', 'Código contábil', 'Grupo da DRE', 'Centro de custo', 'Favorecido', 'CPF/CNPJ', 'Curso/evento', 'Turma', 'Documento', 'Descrição', 'Origem', 'ID'));
            foreach ($model->listar($filtros, 0) as $l) {
                $sinal = $l['tipo'] === 'receita' ? 1 : -1;
                yield self::csvRow(array(
                    date('d/m/Y', strtotime($l['data_caixa'])),
                    $l['competencia'],
                    self::TIPOS_LANCAMENTO[$l['tipo']],
                    number_format($sinal * (float) $l['valor'], 2, ',', ''),
                    $l['conta_nome'],
                    (string) $l['conta_destino_nome'],
                    (string) $l['categoria_nome'],
                    (string) $l['codigo_contabil'],
                    $l['grupo_dre'] !== null && isset(self::GRUPOS_DRE[$l['grupo_dre']]) ? self::GRUPOS_DRE[$l['grupo_dre']] : '',
                    (string) $l['centro_custo_nome'],
                    (string) $l['favorecido_nome'],
                    $l['favorecido_documento'] ? FinFavorecidoService::formatarDocumento($l['favorecido_documento']) : '',
                    (string) $l['curso_nome'],
                    (string) $l['turma_nome'],
                    (string) $l['numero_documento'],
                    (string) $l['descricao'],
                    isset(self::ORIGENS[$l['origem']]) ? self::ORIGENS[$l['origem']] : $l['origem'],
                    $l['id'],
                ));
            }

            yield "\r\n";
            yield self::csvRow(array('Resumo por categoria'));
            yield self::csvRow(array('Tipo', 'Categoria', 'Código contábil', 'Grupo da DRE', 'Lançamentos', 'Total'));
            $totais = $model->totais($filtros);
            foreach ($model->somaPorCategoria($filtros) as $c) {
                yield self::csvRow(array(
                    self::TIPOS_LANCAMENTO[$c['tipo']],
                    (string) $c['categoria_nome'],
                    (string) $c['codigo_contabil'],
                    $c['grupo_dre'] !== null && isset(self::GRUPOS_DRE[$c['grupo_dre']]) ? self::GRUPOS_DRE[$c['grupo_dre']] : '',
                    $c['quantidade'],
                    number_format(($c['tipo'] === 'receita' ? 1 : -1) * (float) $c['total'], 2, ',', ''),
                ));
            }
            yield self::csvRow(array('', 'Total de receitas', '', '', '', number_format($totais['receitas'], 2, ',', '')));
            yield self::csvRow(array('', 'Total de despesas', '', '', '', number_format(-$totais['despesas'], 2, ',', '')));
            yield self::csvRow(array('', 'Resultado', '', '', '', number_format($totais['resultado'], 2, ',', '')));
        };

        return array(
            'ok' => true,
            'filename' => 'financeiro-' . $por . '-' . $mes . '.csv',
            'linhas' => $gerador(),
        );
    }

    // ------------------------------------------------------------------
    // Utilitários
    // ------------------------------------------------------------------

    /** Aceita "1.234,56", "1234,56" e "1234.56". Devolve float ou null. */
    public static function parseValor($valor, $casas = 2)
    {
        $texto = preg_replace('/[^0-9,.\-]/', '', (string) $valor);
        if ($texto === '' || $texto === '-') {
            return null;
        }
        if (strpos($texto, ',') !== false) {
            $texto = str_replace('.', '', $texto);
            $texto = str_replace(',', '.', $texto);
        }

        return is_numeric($texto) ? round((float) $texto, $casas) : null;
    }

    public static function dataValida($data)
    {
        $data = (string) $data;
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data, $m)) {
            return false;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    public static function competenciaValida($competencia)
    {
        return (bool) preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $competencia);
    }

    public static function csvRow(array $valores)
    {
        $saida = array();
        foreach ($valores as $valor) {
            $texto = str_replace('"', '""', (string) $valor);
            if (strpbrk($texto, ";\"\r\n") !== false) {
                $texto = '"' . $texto . '"';
            }
            $saida[] = $texto;
        }

        return implode(';', $saida) . "\r\n";
    }

    private static function textoOuNull($texto, $max)
    {
        $texto = trim((string) $texto);
        if ($texto === '') {
            return null;
        }

        return function_exists('mb_substr') ? mb_substr($texto, 0, $max) : substr($texto, 0, $max);
    }
}
