<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\ComprovantePix;
use App\Models\Inscricao;
use App\Models\Pedido;
use App\Services\FileStorageService;
use App\Services\ComprovantePixNotificationService;
use Exception;

class ComprovantePixService
{
    private $comprovanteModel;
    private $pedidoModel;
    private $inscricaoModel;
    private $fileStorage;
    private $emailService;
    private $notificationService;
    private $auditService;
    private $rbacService;

    public function __construct()
    {
        $this->comprovanteModel = new ComprovantePix();
        $this->pedidoModel = new Pedido();
        $this->inscricaoModel = new Inscricao();
        $this->fileStorage = new FileStorageService();
        $this->emailService = new EmailService();
        $this->notificationService = new ComprovantePixNotificationService();
        $this->auditService = new AuditService();
        $this->rbacService = new RbacService();
    }

    public function enviarUpload($pedidoId, array $arquivo, array $dados = array(), $actorUserId = null, $ipAddress = null, $userAgent = null)
    {
        $pedido = $this->pedidoModel->findById($pedidoId);

        if (!$pedido) {
            return array('ok' => false, 'message' => 'Pedido não encontrado.');
        }

        if (!$this->pedidoAutorizadoParaUpload($pedido, $actorUserId)) {
            $this->registrarAcessoNegado('comprovante_pix.upload_negado', $pedidoId, $actorUserId, $ipAddress, $userAgent);
            return array('ok' => false, 'message' => 'Você não tem permissão para enviar comprovante neste pedido.');
        }

        if (!$this->pedidoPodeReceberComprovante($pedido)) {
            $this->registrarAcessoNegado(
                'comprovante_pix.upload_estado_invalido',
                $pedidoId,
                $actorUserId,
                $ipAddress,
                $userAgent,
                array('status_atual' => $pedido['status'])
            );

            return array('ok' => false, 'message' => 'Pedido não aceita comprovante neste status.');
        }

        if (empty($arquivo['tmp_name']) || empty($arquivo['name'])) {
            return array('ok' => false, 'message' => 'Selecione um comprovante válido.');
        }

        $stored = $this->fileStorage->storeUploadedFile($arquivo, 'comprovantes_pix/' . $pedidoId, 'pix', array(
            'max_size_bytes' => 10 * 1024 * 1024,
            'allowed_extensions' => array('pdf', 'jpg', 'jpeg', 'png', 'webp'),
            'allowed_mime_types' => array('application/pdf', 'image/jpeg', 'image/png', 'image/webp'),
        ));

        $payload = array(
            'pedido_id' => $pedidoId,
            'usuario_id' => $actorUserId,
            'arquivo_caminho' => $stored['relative_path'],
            'arquivo_nome_original' => $stored['original_name'],
            'arquivo_mime_type' => $stored['mime_type'],
            'arquivo_tamanho_bytes' => $stored['size'],
            'valor_informado' => isset($dados['valor_informado']) ? $dados['valor_informado'] : null,
            'enviado_em' => date('Y-m-d H:i:s'),
            'status' => 'pendente',
            'analise_observacao' => null,
            'analisado_por_usuario_id' => null,
            'analisado_em' => null,
            'motivo_reenvio' => isset($dados['motivo_reenvio']) ? $dados['motivo_reenvio'] : null,
        );

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $existente = $this->comprovanteModel->findCurrentByPedido($pedidoId);
            $motivoReenvio = trim((string) (isset($dados['motivo_reenvio']) ? $dados['motivo_reenvio'] : ''));

            if ($existente && $motivoReenvio === '') {
                $pdo->rollBack();
                return array('ok' => false, 'message' => 'Informe o motivo do reenvio.');
            }

            if (!$existente) {
                $motivoReenvio = null;
            }

            $payload['motivo_reenvio'] = $motivoReenvio;

            if ($existente) {
                $comprovanteId = $this->comprovanteModel->createVersion($pedidoId, $payload);
            } else {
                $comprovanteId = $this->comprovanteModel->create($payload);
            }

            $this->pedidoModel->updateStatus($pedidoId, 'comprovante_enviado');
            $this->pedidoModel->addStatusHistory($pedidoId, $pedido['status'], 'comprovante_enviado', 'Comprovante PIX enviado', $actorUserId);

            $this->auditService->record(
                'comprovante_pix.enviado',
                'comprovante_pix',
                $comprovanteId,
                array(
                    'pedido_id' => $pedidoId,
                    'arquivo' => $stored,
                    'motivo_reenvio' => isset($dados['motivo_reenvio']) ? $dados['motivo_reenvio'] : null,
                ),
                $actorUserId,
                $ipAddress,
                $userAgent
            );

            Logger::info('comprovante_pix.enviado', array(
                'comprovante_pix_id' => $comprovanteId,
                'pedido_id' => $pedidoId,
                'usuario_id' => $actorUserId,
            ));

            $pdo->commit();

            $this->emailService->comprovanteEnviado($this->pedidoModel->findById($pedidoId), $actorUserId, $ipAddress, $userAgent);

            // Notifica o financeiro sem bloquear o fluxo do aluno.
            $this->notificationService->notificarNovoComprovantePix($comprovanteId, $actorUserId, $ipAddress, $userAgent);

            return array('ok' => true, 'comprovante_pix_id' => $comprovanteId);
        } catch (Exception $exception) {
            $pdo->rollBack();
            Logger::error('comprovante_pix.enviar_falhou', array(
                'pedido_id' => $pedidoId,
                'message' => $exception->getMessage(),
            ));

            throw $exception;
        }
    }

    public function listarBackoffice($usuarioId)
    {
        $canSeePix = $this->rbacService->userHasPermission($usuarioId, 'pedidos.ver')
            || $this->rbacService->userHasPermission($usuarioId, 'financeiro.ver');

        if (!$canSeePix) {
            return array(
                'comprovantes_pix' => array(),
                'comprovantes_pendentes' => array(),
            );
        }

        return array(
            'comprovantes_pix' => $this->comprovanteModel->allForBackoffice(),
            'comprovantes_pendentes' => $this->comprovanteModel->pendentesForBackoffice(),
        );
    }

    public function aprovar($comprovanteId, $observacao = null, $actorUserId = null, $ipAddress = null, $userAgent = null)
    {
        $comprovante = $this->comprovanteModel->findById($comprovanteId);

        if (!$comprovante) {
            return array('ok' => false, 'message' => 'Comprovante não encontrado.');
        }

        $pedido = $this->pedidoModel->findById($comprovante['pedido_id']);

        if (!$pedido) {
            return array('ok' => false, 'message' => 'Pedido do comprovante não encontrado.');
        }

        if (!$this->podeGerirFinanceiro($actorUserId)) {
            $this->registrarAcessoNegado('comprovante_pix.aprovar_negado', $pedido['id'], $actorUserId, $ipAddress, $userAgent);
            return array('ok' => false, 'message' => 'Acesso negado.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $agora = date('Y-m-d H:i:s');

            $this->comprovanteModel->updateStatus(
                $comprovanteId,
                'aprovado',
                $observacao,
                $actorUserId,
                $agora
            );

            $this->pedidoModel->markPaid($pedido['id'], $actorUserId);
            $this->pedidoModel->addStatusHistory(
                $pedido['id'],
                $pedido['status'],
                'pago',
                $observacao,
                $actorUserId
            );

            $inscricoes = $this->inscricaoModel->forPedido((int) $pedido['id']);
            $statusBloqueados = array('cancelada', 'reprovada');
            $inscricoesAtivadas = array();

            foreach ($inscricoes as $inscricao) {
                $statusAtualInscricao = isset($inscricao['status']) ? (string) $inscricao['status'] : '';

                if ($statusAtualInscricao === 'ativa' || in_array($statusAtualInscricao, $statusBloqueados, true)) {
                    continue;
                }

                $inscricaoId = (int) $inscricao['id'];
                $this->inscricaoModel->updateStatus($inscricaoId, 'ativa', date('Y-m-d H:i:s'));
                $this->inscricaoModel->addStatusHistory(
                    $inscricaoId,
                    $statusAtualInscricao,
                    'ativa',
                    'Inscrição ativada automaticamente após aprovação do comprovante PIX.',
                    $actorUserId
                );

                $inscricoesAtivadas[] = $inscricaoId;
            }

            $this->auditService->record(
                'comprovante_pix.aprovado',
                'comprovante_pix',
                $comprovanteId,
                array(
                    'pedido_id' => $pedido['id'],
                    'status_anterior_comprovante' => $comprovante['status'],
                    'status_novo_comprovante' => 'aprovado',
                    'status_anterior_pedido' => $pedido['status'],
                    'status_novo_pedido' => 'pago',
                    'inscricoes_ativadas_ids' => $inscricoesAtivadas,
                    'observacao' => $observacao,
                ),
                $actorUserId,
                $ipAddress,
                $userAgent
            );

            Logger::info('comprovante_pix.aprovado', array(
                'comprovante_pix_id' => $comprovanteId,
                'pedido_id' => $pedido['id'],
                'usuario_id' => $actorUserId,
            ));

            $pdo->commit();

            // Financeiro gerencial: receita e taxa da venda (nunca lança; falha só vai para o log).
            LancamentoAutomaticoService::sincronizarPedidoComSeguranca((int) $pedido['id']);

            // Push para o app do aluno (nunca lança; falha só vai para o log).
            (new PushEventosService())->pedidoAprovado((int) $pedido['id']);

            $this->emailService->pedidoAprovado($this->pedidoModel->findById($pedido['id']), $observacao, $actorUserId, $ipAddress, $userAgent);

            return array('ok' => true);
        } catch (Exception $exception) {
            $pdo->rollBack();
            Logger::error('comprovante_pix.aprovar_falhou', array(
                'comprovante_pix_id' => $comprovanteId,
                'message' => $exception->getMessage(),
            ));

            throw $exception;
        }
    }

    public function reprovar($comprovanteId, $observacao = null, $actorUserId = null, $ipAddress = null, $userAgent = null)
    {
        $comprovante = $this->comprovanteModel->findById($comprovanteId);

        if (!$comprovante) {
            return array('ok' => false, 'message' => 'Comprovante não encontrado.');
        }

        $pedido = $this->pedidoModel->findById($comprovante['pedido_id']);

        if (!$pedido) {
            return array('ok' => false, 'message' => 'Pedido do comprovante não encontrado.');
        }

        if (!$this->podeGerirFinanceiro($actorUserId)) {
            $this->registrarAcessoNegado('comprovante_pix.reprovar_negado', $pedido['id'], $actorUserId, $ipAddress, $userAgent);
            return array('ok' => false, 'message' => 'Acesso negado.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $agora = date('Y-m-d H:i:s');

            $this->comprovanteModel->updateStatus(
                $comprovanteId,
                'reprovado',
                $observacao,
                $actorUserId,
                $agora
            );

            $this->pedidoModel->updateStatus($pedido['id'], 'aguardando_reenvio');
            $this->pedidoModel->addStatusHistory(
                $pedido['id'],
                $pedido['status'],
                'aguardando_reenvio',
                $observacao,
                $actorUserId
            );

            $this->auditService->record(
                'comprovante_pix.reprovado',
                'comprovante_pix',
                $comprovanteId,
                array(
                    'pedido_id' => $pedido['id'],
                    'status_anterior_comprovante' => $comprovante['status'],
                    'status_novo_comprovante' => 'reprovado',
                    'status_anterior_pedido' => $pedido['status'],
                    'status_novo_pedido' => 'aguardando_reenvio',
                    'observacao' => $observacao,
                ),
                $actorUserId,
                $ipAddress,
                $userAgent
            );

            Logger::info('comprovante_pix.reprovado', array(
                'comprovante_pix_id' => $comprovanteId,
                'pedido_id' => $pedido['id'],
                'usuario_id' => $actorUserId,
            ));

            $pdo->commit();

            // Push para o app do aluno (nunca lança; falha só vai para o log).
            (new PushEventosService())->comprovanteReprovado((int) $pedido['id']);

            $this->emailService->pendencia($this->pedidoModel->findById($pedido['id']), $observacao, $actorUserId, $ipAddress, $userAgent);

            return array('ok' => true);
        } catch (Exception $exception) {
            $pdo->rollBack();
            Logger::error('comprovante_pix.reprovar_falhou', array(
                'comprovante_pix_id' => $comprovanteId,
                'message' => $exception->getMessage(),
            ));

            throw $exception;
        }
    }

    private function pedidoAutorizadoParaUpload(array $pedido, $usuarioId)
    {
        if (!$usuarioId) {
            return false;
        }

        if ($this->podeAtenderPedidos($usuarioId)) {
            return true;
        }

        return ((int) $pedido['comprador_usuario_id'] === (int) $usuarioId)
            || ((int) $pedido['pagador_usuario_id'] === (int) $usuarioId);
    }

    /** Aprovar ou reprovar comprovante altera o pedido: exige permissão de gestão. */
    private function podeGerirFinanceiro($usuarioId)
    {
        if (!$usuarioId) {
            return false;
        }

        return $this->rbacService->userHasPermission($usuarioId, 'pedidos.gerenciar')
            || $this->rbacService->userHasPermission($usuarioId, 'financeiro.gerenciar');
    }

    /** Equipe que atende pedidos pode enviar comprovante em nome do aluno (comportamento anterior). */
    private function podeAtenderPedidos($usuarioId)
    {
        if (!$usuarioId) {
            return false;
        }

        return $this->rbacService->userHasPermission($usuarioId, 'pedidos.ver')
            || $this->rbacService->userHasPermission($usuarioId, 'pedidos.gerenciar')
            || $this->rbacService->userHasPermission($usuarioId, 'financeiro.ver');
    }

    private function pedidoPodeReceberComprovante(array $pedido)
    {
        return in_array($pedido['status'], array('aguardando_pagamento', 'comprovante_enviado', 'pendencia', 'aguardando_reenvio'), true);
    }

    private function registrarAcessoNegado($evento, $pedidoId, $usuarioId, $ipAddress, $userAgent)
    {
        $payload = array(
            'pedido_id' => $pedidoId,
            'usuario_id' => $usuarioId,
            'ip_address' => $ipAddress,
        );

        $this->auditService->record($evento, 'pedido', $pedidoId, $payload, $usuarioId, $ipAddress, $userAgent);
        Logger::error($evento, $payload);
    }
}


