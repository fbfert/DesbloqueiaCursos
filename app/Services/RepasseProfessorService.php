<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Helpers;
use App\Core\Logger;
use App\Models\ApuracaoMensal;
use App\Models\ConfiguracaoGlobal;
use App\Models\CursoRateioParticipante;
use App\Models\PagamentoProfessor;
use App\Models\ProfessorFiscal;
use App\Models\RepasseDocumento;
use App\Models\RepasseProfessor;
use App\Models\RpaEspelho;
use App\Models\CursoRateio;
use App\Models\FinConta;
use Exception;

class RepasseProfessorService
{
    private $apuracaoModel;
    private $rateioModel;
    private $rateioParticipanteModel;
    private $professorFiscalModel;
    private $repasseModel;
    private $documentoModel;
    private $pagamentoModel;
    private $rpaModel;
    private $fileStorageService;
    private $auditService;
    private $configuracaoGlobalService;

    public function __construct()
    {
        $this->apuracaoModel = new ApuracaoMensal();
        $this->rateioModel = new CursoRateio();
        $this->rateioParticipanteModel = new CursoRateioParticipante();
        $this->professorFiscalModel = new ProfessorFiscal();
        $this->repasseModel = new RepasseProfessor();
        $this->documentoModel = new RepasseDocumento();
        $this->pagamentoModel = new PagamentoProfessor();
        $this->rpaModel = new RpaEspelho();
        $this->fileStorageService = new FileStorageService();
        $this->auditService = new AuditService();
        $this->configuracaoGlobalService = new ConfiguracaoGlobalService();
    }

    public function gerarRepassesDaApuracao($apuracaoId, $actorUserId = null, $ipAddress = null, $userAgent = null)
    {
        $apuracao = $this->apuracaoModel->findById($apuracaoId);
        if (!$apuracao) {
            return array('ok' => false, 'message' => 'Apuração não encontrada.');
        }

        $rateios = $this->rateioModel->findByApuracao($apuracaoId);
        if (empty($rateios)) {
            return array('ok' => false, 'message' => 'Apuração sem rateios.');
        }

        $participantes = array();
        foreach ($rateios as $rateio) {
            $itens = $this->rateioParticipanteModel->findByRateio($rateio['id']);
            foreach ($itens as $item) {
                $usuarioId = (int) $item['usuario_id'];
                if (!isset($participantes[$usuarioId])) {
                    $participantes[$usuarioId] = array(
                        'usuario_id' => $usuarioId,
                        'tipo_fiscal' => $item['tipo_fiscal'],
                        'percentual' => 0.00,
                        'base_liquida' => 0.00,
                        'valor_bruto' => 0.00,
                        'retencao_percentual' => 0.00,
                        'valor_retenido' => 0.00,
                        'valor_liquido' => 0.00,
                    );
                }

                $participantes[$usuarioId]['percentual'] += (float) $item['percentual'];
                $participantes[$usuarioId]['base_liquida'] += (float) $item['valor_base'];
                $participantes[$usuarioId]['valor_bruto'] += (float) $item['valor_rateado'];
                $participantes[$usuarioId]['retencao_percentual'] = max($participantes[$usuarioId]['retencao_percentual'], (float) $item['retencao_percentual']);
                $participantes[$usuarioId]['valor_retenido'] += (float) $item['valor_retenido'];
                $participantes[$usuarioId]['valor_liquido'] += (float) $item['valor_liquido'];
            }
        }

        $pdo = Database::connection();
        $propria = !$pdo->inTransaction();
        if ($propria) {
            $pdo->beginTransaction();
        }

        try {
            // Trava a linha da apuração: duas gerações simultâneas ficam em fila e a segunda
            // encontra os repasses criados pela primeira.
            $trava = $pdo->prepare('SELECT id FROM apuracoes_mensais WHERE id = :id FOR UPDATE');
            $trava->execute(array('id' => $apuracaoId));

            if ($this->repasseModel->countAtivosPorApuracao($apuracaoId) > 0) {
                if ($propria) {
                    $pdo->rollBack();
                }

                return array('ok' => false, 'message' => 'Os repasses desta apuração já foram gerados.');
            }

            $repasses = array();
            foreach ($participantes as $participante) {
                $perfilFiscal = $this->professorFiscalModel->findByUsuarioId($participante['usuario_id']);
                $tipoFiscal = $perfilFiscal ? $perfilFiscal['tipo_pessoa'] : $participante['tipo_fiscal'];
                $exigeNota = $perfilFiscal && !empty($perfilFiscal['exige_nota_fiscal']);
                $documentoObrigatorio = ($tipoFiscal === 'pj' || $exigeNota) ? 1 : 0;
                $status = $documentoObrigatorio ? 'aguardando_documento' : 'pendente';

                $repasseId = $this->repasseModel->create(array(
                    'apuracao_id' => $apuracaoId,
                    'usuario_id' => $participante['usuario_id'],
                    'tipo_fiscal' => $tipoFiscal,
                    'percentual' => round($participante['percentual'], 2),
                    'base_liquida' => round($participante['base_liquida'], 2),
                    'valor_bruto' => round($participante['valor_bruto'], 2),
                    'retencao_percentual' => $perfilFiscal ? (float) $perfilFiscal['aliquota_retencao'] : (float) $participante['retencao_percentual'],
                    'valor_retenido' => round($participante['valor_retenido'], 2),
                    'valor_liquido' => round($participante['valor_liquido'], 2),
                    'documento_obrigatorio' => $documentoObrigatorio,
                    'status' => $status,
                    'competencia' => $apuracao['competencia'],
                ));

                $repasses[] = $repasseId;

                // Ajustes de reembolsos anteriores (openspec/changes/financeiro-estornos-repasse, D3).
                $ajustes = (new AjusteRepasseService())->aplicarNoRepasse($participante['usuario_id'], $repasseId, round($participante['valor_liquido'], 2));
                if ($ajustes > 0) {
                    $pdo->prepare('UPDATE repasses_professores SET valor_liquido = :liquido, valor_ajustes = :ajustes, updated_at = NOW() WHERE id = :id')
                        ->execute(array('liquido' => round($participante['valor_liquido'] - $ajustes, 2), 'ajustes' => $ajustes, 'id' => $repasseId));
                    $participante['valor_ajustes'] = $ajustes;
                }

                if ($tipoFiscal === 'pf') {
                    $this->gerarEspelhoRpa($repasseId, $apuracao, $participante, $actorUserId, $ipAddress, $userAgent);
                }

                $this->auditService->record(
                    'financeiro.repasse.gerado',
                    'repasse_professor',
                    $repasseId,
                    $participante,
                    $actorUserId,
                    $ipAddress,
                    $userAgent
                );
            }

            $this->auditService->record(
                'financeiro.repasses.gerados',
                'apuracao_mensal',
                $apuracaoId,
                array('repasses' => $repasses),
                $actorUserId,
                $ipAddress,
                $userAgent
            );

            Logger::info('financeiro.repasses.gerados', array(
                'apuracao_id' => $apuracaoId,
                'total' => count($repasses),
            ));

            if ($propria) {
                $pdo->commit();
            }

            return array('ok' => true, 'repasses_ids' => $repasses);
        } catch (Exception $exception) {
            if ($propria && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('financeiro.repasses.falhou', array(
                'apuracao_id' => $apuracaoId,
                'message' => $exception->getMessage(),
            ));

            throw $exception;
        }
    }

    public function anexarDocumento($repasseId, array $file, $tipoDocumento = 'outro', $numeroDocumento = null, $observacao = null, $actorUserId = null, $ipAddress = null, $userAgent = null)
    {
        $repasse = $this->repasseModel->findById($repasseId);
        if (!$repasse) {
            return array('ok' => false, 'message' => 'Repasse não encontrado.');
        }

        $stored = $this->fileStorageService->storeUploadedFile($file, 'financeiro/documentos', 'documento', array(
            'max_size_bytes' => 20 * 1024 * 1024,
            'allowed_extensions' => array('pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx'),
            'allowed_mime_types' => array(
                'application/pdf',
                'image/jpeg',
                'image/png',
                'image/webp',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ),
        ));

        $documentoId = $this->documentoModel->create(array(
            'repasse_professor_id' => $repasseId,
            'tipo_documento' => $tipoDocumento,
            'numero_documento' => $numeroDocumento,
            'arquivo_caminho' => $stored['relative_path'],
            'arquivo_nome_original' => $stored['original_name'],
            'arquivo_tipo' => $stored['mime_type'],
            'status' => 'recebido',
            'observacao' => $observacao,
            'enviado_por_usuario_id' => $actorUserId,
        ));

        // Só o repasse que exige documento muda de status, e só até "documento recebido": a
        // aprovação depende da validação do documento (validarDocumento).
        $statusNovo = $repasse['status'];
        if (!empty($repasse['documento_obrigatorio']) && in_array($repasse['status'], array('aguardando_documento', 'documento_recebido'), true)) {
            $statusNovo = 'documento_recebido';
            $this->repasseModel->updateStatus($repasseId, $statusNovo);
        }

        $this->auditService->record(
            'financeiro.documento.anexado',
            'repasse_documento',
            $documentoId,
            array(
                'repasse_professor_id' => $repasseId,
                'tipo_documento' => $tipoDocumento,
                'arquivo_caminho' => $stored['relative_path'],
            ),
            $actorUserId,
            $ipAddress,
            $userAgent
        );

        Logger::info('financeiro.documento.anexado', array(
            'repasse_id' => $repasseId,
            'documento_id' => $documentoId,
        ));

        return array('ok' => true, 'documento_id' => $documentoId);
    }

    public function registrarPagamento($repasseId, array $dados, ?array $arquivo = null, $actorUserId = null, $ipAddress = null, $userAgent = null)
    {
        $repasse = $this->repasseModel->findById($repasseId);
        if (!$repasse) {
            return array('ok' => false, 'message' => 'Repasse não encontrado.');
        }

        $bloqueio = $this->motivoBloqueioPagamento($repasse);
        if ($bloqueio !== null) {
            return array('ok' => false, 'message' => $bloqueio);
        }

        $valorLiquido = round((float) $repasse['valor_liquido'], 2);
        $valorInformado = isset($dados['valor']) && trim((string) $dados['valor']) !== ''
            ? $this->parseValor($dados['valor'])
            : $valorLiquido;
        if ($valorInformado === null || abs($valorInformado - $valorLiquido) >= 0.005) {
            return array(
                'ok' => false,
                'message' => 'O valor pago precisa ser igual ao valor líquido do repasse: R$ ' . number_format($valorLiquido, 2, ',', '.') . '.',
            );
        }

        $metodo = isset($dados['metodo']) ? (string) $dados['metodo'] : 'pix';
        if (!in_array($metodo, array('pix', 'ted', 'transferencia', 'boleto', 'outro'), true)) {
            $metodo = 'outro';
        }

        // Financeiro gerencial: o pagamento sai de uma conta financeira ativa.
        $contaId = isset($dados['conta_id']) ? (int) $dados['conta_id'] : 0;
        if ($contaId <= 0) {
            return array('ok' => false, 'message' => 'Escolha a conta de onde saiu o pagamento.');
        }
        $conta = (new FinConta())->findById($contaId);
        if (!$conta || !empty($conta['arquivada'])) {
            return array('ok' => false, 'message' => 'A conta de saída escolhida não está ativa. Escolha outra conta.');
        }

        $dataPagamento = !empty($dados['data_pagamento']) ? (string) $dados['data_pagamento'] : date('Y-m-d');
        if (!FinanceiroGerencialService::dataValida($dataPagamento)) {
            return array('ok' => false, 'message' => 'Informe uma data de pagamento válida.');
        }

        $stored = null;
        if (!empty($arquivo) && !empty($arquivo['tmp_name'])) {
            $stored = $this->fileStorageService->storeUploadedFile($arquivo, 'financeiro/pagamentos', 'comprovante', array(
                'max_size_bytes' => 20 * 1024 * 1024,
                'allowed_extensions' => array('pdf', 'jpg', 'jpeg', 'png', 'webp'),
                'allowed_mime_types' => array('application/pdf', 'image/jpeg', 'image/png', 'image/webp'),
            ));
        }

        // Pagamento, status do repasse e despesa do financeiro gerencial são gravados juntos.
        $pdo = Database::connection();
        $propria = !$pdo->inTransaction();
        if ($propria) {
            $pdo->beginTransaction();
        }
        try {
            $pagamentoId = $this->pagamentoModel->create(array(
                'repasse_professor_id' => $repasseId,
                'conta_id' => $contaId,
                'data_pagamento' => $dataPagamento,
                'valor' => $valorLiquido,
                'metodo' => $metodo,
                'comprovante_caminho' => $stored ? $stored['relative_path'] : null,
                'comprovante_nome_original' => $stored ? $stored['original_name'] : null,
                'referencia_bancaria' => isset($dados['referencia_bancaria']) ? $dados['referencia_bancaria'] : null,
                'status' => 'pago',
            ));

            $this->repasseModel->updateStatus($repasseId, 'pago', array('pago_em' => date('Y-m-d H:i:s')));

            (new LancamentoAutomaticoService())->lancarPagamentoRepasse($pagamentoId);

            if ($propria) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($propria && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('financeiro.pagamento.falhou', array('repasse_id' => $repasseId, 'message' => $e->getMessage()));

            return array('ok' => false, 'message' => 'Não foi possível registrar o pagamento. Nada foi gravado; tente de novo.');
        }

        $this->auditService->record(
            'financeiro.pagamento.registrado',
            'pagamento_professor',
            $pagamentoId,
            array('repasse_professor_id' => $repasseId, 'valor' => $valorLiquido, 'metodo' => $metodo),
            $actorUserId,
            $ipAddress,
            $userAgent
        );

        Logger::info('financeiro.pagamento.registrado', array(
            'repasse_id' => $repasseId,
            'pagamento_id' => $pagamentoId,
        ));

        return array('ok' => true, 'pagamento_id' => $pagamentoId);
    }

    /**
     * Devolve por que o repasse ainda não pode ser pago, ou null quando está liberado:
     * "aprovado", ou "pendente" quando não exige documento.
     */
    public function motivoBloqueioPagamento(array $repasse)
    {
        $status = (string) $repasse['status'];

        if ($status === 'pago') {
            return 'Este repasse já foi pago.';
        }

        if ($status === 'cancelado') {
            return 'Este repasse foi cancelado e não pode ser pago.';
        }

        if ($status === 'aprovado') {
            return null;
        }

        if ($status === 'pendente' && empty($repasse['documento_obrigatorio'])) {
            return null;
        }

        return 'Este repasse exige documento fiscal validado antes do pagamento.';
    }

    public function validarDocumento($documentoId, $actorUserId = null, $ipAddress = null, $userAgent = null)
    {
        $documento = $this->documentoModel->findById($documentoId);
        if (!$documento) {
            return array('ok' => false, 'message' => 'Documento não encontrado.');
        }

        $repasse = $this->repasseModel->findById((int) $documento['repasse_professor_id']);
        if (!$repasse) {
            return array('ok' => false, 'message' => 'Repasse não encontrado.');
        }

        if (in_array($repasse['status'], array('pago', 'cancelado'), true)) {
            return array('ok' => false, 'message' => 'Repasse pago ou cancelado não tem documento a validar.');
        }

        if ($documento['status'] === 'validado') {
            return array('ok' => false, 'message' => 'Este documento já foi validado.');
        }

        $agora = date('Y-m-d H:i:s');
        $this->documentoModel->validar($documentoId, $actorUserId, $agora);
        $this->repasseModel->updateStatus((int) $repasse['id'], 'aprovado', array('documento_validado_em' => $agora));

        $this->auditService->record(
            'financeiro.documento.validado',
            'repasse_documento',
            $documentoId,
            array('repasse_professor_id' => (int) $repasse['id'], 'status_anterior' => $repasse['status']),
            $actorUserId,
            $ipAddress,
            $userAgent
        );

        Logger::info('financeiro.documento.validado', array(
            'repasse_id' => (int) $repasse['id'],
            'documento_id' => $documentoId,
        ));

        return array('ok' => true);
    }

    public function rejeitarDocumento($documentoId, $motivo, $actorUserId = null, $ipAddress = null, $userAgent = null)
    {
        $motivo = trim((string) $motivo);
        if ($motivo === '') {
            return array('ok' => false, 'message' => 'Informe o motivo da rejeição do documento.');
        }

        $documento = $this->documentoModel->findById($documentoId);
        if (!$documento) {
            return array('ok' => false, 'message' => 'Documento não encontrado.');
        }

        $repasse = $this->repasseModel->findById((int) $documento['repasse_professor_id']);
        if (!$repasse) {
            return array('ok' => false, 'message' => 'Repasse não encontrado.');
        }

        if (in_array($repasse['status'], array('pago', 'cancelado'), true)) {
            return array('ok' => false, 'message' => 'Repasse pago ou cancelado não tem documento a rejeitar.');
        }

        $this->documentoModel->rejeitar($documentoId, $actorUserId, $motivo, date('Y-m-d H:i:s'));

        $statusNovo = !empty($repasse['documento_obrigatorio']) ? 'aguardando_documento' : $repasse['status'];
        $this->repasseModel->updateStatus((int) $repasse['id'], $statusNovo, array('documento_validado_em' => null));

        $this->auditService->record(
            'financeiro.documento.rejeitado',
            'repasse_documento',
            $documentoId,
            array('repasse_professor_id' => (int) $repasse['id'], 'motivo' => $motivo, 'status_anterior' => $repasse['status']),
            $actorUserId,
            $ipAddress,
            $userAgent
        );

        Logger::info('financeiro.documento.rejeitado', array(
            'repasse_id' => (int) $repasse['id'],
            'documento_id' => $documentoId,
        ));

        return array('ok' => true);
    }

    public function buscarDocumento($documentoId)
    {
        return $this->documentoModel->findById((int) $documentoId);
    }

    public function buscarPagamento($pagamentoId)
    {
        return $this->pagamentoModel->findById((int) $pagamentoId);
    }

    public function buscarEspelhoRpa($rpaId)
    {
        return $this->rpaModel->findById((int) $rpaId);
    }

    public function buscarRepasse($repasseId)
    {
        return $this->repasseModel->findById((int) $repasseId);
    }

    public function documentosDoRepasse($repasseId)
    {
        return $this->documentoModel->forRepasse((int) $repasseId);
    }

    public function pagamentosDoRepasse($repasseId)
    {
        return $this->pagamentoModel->forRepasse((int) $repasseId);
    }

    /** Aceita "750", "750.5", "750,50" e "1.234,56". */
    private function parseValor($valor)
    {
        $texto = preg_replace('/[^0-9,.\-]/', '', (string) $valor);
        if ($texto === '' || $texto === '-') {
            return null;
        }

        if (strpos($texto, ',') !== false) {
            $texto = str_replace('.', '', $texto);
            $texto = str_replace(',', '.', $texto);
        }

        return is_numeric($texto) ? round((float) $texto, 2) : null;
    }

    public function listarPorProfessor($usuarioId)
    {
        return array(
            'repasses' => $this->repasseModel->forProfessor($usuarioId),
            'espelhos' => $this->rpaModel->forProfessor($usuarioId),
            'fiscal' => $this->professorFiscalModel->findByUsuarioId($usuarioId),
        );
    }

    public function gerarEspelhoRpa($repasseId, ?array $apuracao = null, array $dados = array(), $actorUserId = null, $ipAddress = null, $userAgent = null)
    {
        $repasse = $this->repasseModel->findById($repasseId);
        if (!$repasse) {
            return null;
        }

        $fiscal = $this->professorFiscalModel->findByUsuarioId((int) $repasse['usuario_id']);
        $nome = $fiscal && !empty($fiscal['razao_social']) ? $fiscal['razao_social'] : $repasse['usuario_nome'];
        $cpf = $fiscal && !empty($fiscal['cpf']) ? $fiscal['cpf'] : null;
        $competencia = $apuracao ? $apuracao['competencia'] : $repasse['competencia'];
        // Fase 9 (financeiro-rpa-retencoes, D3): cálculo informativo. Sem a migration 092, o
        // espelho sai como antes.
        $calculo = null;
        try {
            $calculo = (new RetencaoService())->calcular((float) $repasse['valor_bruto'], $fiscal, $competencia);
        } catch (\Throwable $e) {
            Logger::warning('financeiro.rpa.calculo_indisponivel', array('repasse_id' => $repasseId, 'message' => $e->getMessage()));
        }
        $html = $this->renderRpaEspelho($repasse, $nome, $cpf, $competencia, $calculo, $fiscal);

        $relative = 'rpa_espelhos/' . $competencia . '/repasse-' . $repasseId . '.html';
        $absolute = BASE_PATH . '/storage/private_uploads/' . $relative;
        $directory = dirname($absolute);
        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }
        file_put_contents($absolute, $html);

        $existente = $this->rpaModel->findByRepasse($repasseId);
        $rpaId = $existente ? (int) $existente['id'] : $this->rpaModel->create(array(
            'repasse_professor_id' => $repasseId,
            'usuario_id' => (int) $repasse['usuario_id'],
            'competencia' => $competencia,
            'valor_bruto' => (float) $repasse['valor_bruto'],
            'valor_retenido' => (float) $repasse['valor_retenido'],
            'valor_liquido' => (float) $repasse['valor_liquido'],
            'cpf' => $cpf,
            'nome' => $nome,
            'arquivo_caminho' => $relative,
            'arquivo_nome_original' => 'espelho-rpa-' . $competencia . '.html',
            'status' => 'gerado',
        ));

        if ($calculo !== null) {
            try {
                $this->rpaModel->atualizarCalculo($rpaId, array(
                    'valor_bruto' => (float) $repasse['valor_bruto'],
                    'valor_retenido' => (float) $repasse['valor_retenido'],
                    'valor_liquido' => (float) $repasse['valor_liquido'],
                    'cpf' => $cpf,
                    'nome' => $nome,
                    'inss' => $calculo['aplicavel'] ? $calculo['inss'] : null,
                    'patronal' => $calculo['aplicavel'] ? $calculo['inss_patronal'] : null,
                    'irrf' => $calculo['aplicavel'] ? $calculo['irrf'] : null,
                    'iss' => $calculo['aplicavel'] ? $calculo['iss'] : null,
                    'liquido' => $calculo['aplicavel'] ? $calculo['liquido'] : null,
                    'json' => json_encode($calculo, JSON_UNESCAPED_UNICODE),
                ));
            } catch (\PDOException $e) {
                Logger::warning('financeiro.rpa.calculo_nao_gravado', array('rpa_id' => $rpaId, 'message' => $e->getMessage()));
            }
        }

        $this->auditService->record(
            $existente ? 'financeiro.rpa.regerado' : 'financeiro.rpa.gerado',
            'rpa_espelho',
            $rpaId,
            array('repasse_professor_id' => $repasseId),
            $actorUserId,
            $ipAddress,
            $userAgent
        );

        return $rpaId;
    }

    public function listarRepassesAdmin()
    {
        return $this->repasseModel->allAdmin();
    }

    public function listarApuracoesAdmin()
    {
        return $this->apuracaoModel->allAdmin();
    }

    public function salvarProfessorFiscal(array $data, $actorUserId = null, $ipAddress = null, $userAgent = null)
    {
        try {
            $id = $this->professorFiscalModel->save($data);

            $this->auditService->record(
                'financeiro.professor_fiscal.salvo',
                'professores_fiscal',
                $id,
                $data,
                $actorUserId,
                $ipAddress,
                $userAgent
            );

            Logger::info('financeiro.professor_fiscal.salvo', array('professor_fiscal_id' => $id));

            return array('ok' => true, 'id' => $id);
        } catch (\Throwable $exception) {
            Logger::error('financeiro.professor_fiscal.salvar_falha', array(
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'data_keys' => array_keys($data),
            ));

            return array(
                'ok' => false,
                'message' => $exception->getMessage() ?: 'Não foi possível salvar o perfil fiscal.',
            );
        }
    }

    private function renderRpaEspelho(array $repasse, $nome, $cpf, $competencia, ?array $calculo = null, ?array $fiscal = null)
    {
        $e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
        $brl = function ($v) { return 'R$ ' . number_format((float) $v, 2, ',', '.'); };
        $mes = substr($competencia, 5, 2) . '/' . substr($competencia, 0, 4);
        $h = '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Espelho de RPA — ' . $e($mes) . '</title>'
            . '<style>body{font-family:Arial,sans-serif;max-width:760px;margin:24px auto;color:#222;line-height:1.45}h1{font-size:22px;margin:0 0 4px}'
            . 'table{border-collapse:collapse;width:100%;margin:12px 0}th,td{border:1px solid #bbb;padding:6px 8px;text-align:left}td.v{text-align:right;white-space:nowrap}'
            . '.aviso{border:2px solid #444;padding:10px;margin:16px 0;font-size:14px}ol{font-size:14px}.pago td{font-weight:bold}@media print{.aviso{border-width:1px}}</style></head><body>'
            . '<h1>Espelho de RPA — recibo de pagamento autônomo</h1><p>Competência: <strong>' . $e($mes) . '</strong></p>'
            . '<table><tr><th>Prestador</th><td>' . $e($nome) . '</td></tr><tr><th>CPF</th><td>' . $e($cpf) . '</td></tr>'
            . ($fiscal && !empty($fiscal['nit_pis']) ? '<tr><th>NIT/PIS</th><td>' . $e($fiscal['nit_pis']) . '</td></tr>' : '')
            . '<tr><th>Serviço</th><td>Aulas e conteúdo de cursos (repasse da competência)</td></tr></table>';

        if ($calculo && !empty($calculo['aplicavel'])) {
            $h .= '<h2>Retenções estimadas</h2><table><tr><th>Item</th><th>Valor</th></tr>'
                . '<tr><td>Valor bruto do serviço</td><td class="v">' . $brl($calculo['bruto']) . '</td></tr>'
                . '<tr><td>(−) INSS do contribuinte individual</td><td class="v">' . $brl($calculo['inss']) . '</td></tr>'
                . '<tr><td>(−) IRRF</td><td class="v">' . $brl($calculo['irrf']) . '</td></tr>'
                . ($calculo['iss'] > 0 ? '<tr><td>(−) ISS</td><td class="v">' . $brl($calculo['iss']) . '</td></tr>' : '')
                . '<tr><th>Líquido estimado</th><th class="v">' . $brl($calculo['liquido']) . '</th></tr>'
                . '<tr><td>Cota patronal do INSS (custo da empresa, não desconta do prestador)</td><td class="v">' . $brl($calculo['inss_patronal']) . '</td></tr></table>'
                . '<h3>Como foi calculado</h3><ol>';
            foreach ($calculo['passos'] as $p) {
                $h .= '<li>' . $e($p) . '</li>';
            }
            $h .= '</ol><p><small>Tabela de retenção vigente desde ' . $e(substr($calculo['tabela']['vigencia_inicio'], 5, 2) . '/' . substr($calculo['tabela']['vigencia_inicio'], 0, 4))
                . ($calculo['tabela']['fonte'] ? '. Fonte: ' . $e($calculo['tabela']['fonte']) : '') . '.</small></p>';
        } elseif ($calculo && !empty($calculo['motivo'])) {
            $h .= '<p><strong>Retenções:</strong> ' . $e($calculo['motivo']) . '</p>';
        }

        $h .= '<h2>Valor efetivamente pago</h2><table>'
            . '<tr><td>Valor bruto</td><td class="v">' . $brl($repasse['valor_bruto']) . '</td></tr>'
            . '<tr><td>(−) Retenção aplicada no repasse</td><td class="v">' . $brl($repasse['valor_retenido']) . '</td></tr>'
            . (isset($repasse['valor_ajustes']) && (float) $repasse['valor_ajustes'] > 0 ? '<tr><td>(−) Ajustes descontados</td><td class="v">' . $brl($repasse['valor_ajustes']) . '</td></tr>' : '')
            . '<tr class="pago"><td>Líquido do repasse</td><td class="v">' . $brl($repasse['valor_liquido']) . '</td></tr></table>';
        if ($calculo && !empty($calculo['aplicavel'])) {
            $h .= '<div class="aviso"><strong>Atenção:</strong> ' . $e(RetencaoService::AVISO) . '</div>';
        }

        return $h . '<p><small>Gerado em ' . date('d/m/Y H:i') . '.</small></p></body></html>';
    }
}



