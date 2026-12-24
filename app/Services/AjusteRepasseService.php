<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\FinAjusteRepasse;
use PDO;

/**
 * Ajuste de repasse por reembolso depois da apuração (openspec/changes/financeiro-estornos-repasse).
 *
 * D1: o ajuste nasce quando o pedido reembolsado estava numa apuração que já gerou repasses.
 * D2: valor = valor líquido do participante × base do item ÷ base do rateio, limitado ao líquido.
 * D3: descontado na próxima geração de repasses do professor, sem deixar o líquido negativo.
 * D4: o admin pode dispensar um ajuste pendente, com justificativa.
 */
class AjusteRepasseService
{
    const STATUS = array('pendente' => 'Pendente', 'descontado' => 'Descontado', 'dispensado' => 'Dispensado');

    private $model;

    public function __construct()
    {
        $this->model = new FinAjusteRepasse();
    }

    /** Nunca lança: chamada depois do commit de um reembolso. */
    public static function gerarParaPedidoComSeguranca($pedidoId)
    {
        try {
            return (new self())->gerarParaPedido($pedidoId);
        } catch (\Throwable $e) {
            Logger::error('financeiro.ajuste_repasse.falha', array('pedido_id' => (int) $pedidoId, 'message' => $e->getMessage()));

            return 0;
        }
    }

    /**
     * Cria os ajustes de um pedido reembolsado (idempotente). Retorna quantos criou.
     */
    public function gerarParaPedido($pedidoId)
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT p.id, p.status, DATE_FORMAT(COALESCE(p.aprovado_em, cp.pix_aprovado_em, sh.confirmado_em, p.created_at), "%Y-%m") AS competencia
             FROM pedidos p
             LEFT JOIN (SELECT pedido_id, MAX(analisado_em) AS pix_aprovado_em FROM comprovantes_pix
                        WHERE deleted_at IS NULL AND status = "aprovado" GROUP BY pedido_id) cp ON cp.pedido_id = p.id
             LEFT JOIN (SELECT pedido_id, MAX(created_at) AS confirmado_em FROM status_pedidos_historico
                        WHERE status_novo IN ("aprovado", "pago") GROUP BY pedido_id) sh ON sh.pedido_id = p.id
             WHERE p.id = :id AND p.deleted_at IS NULL'
        );
        $stmt->execute(array('id' => (int) $pedidoId));
        $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$pedido || $pedido['status'] !== 'reembolsado' || empty($pedido['competencia'])) {
            return 0;
        }

        $stmt = $pdo->prepare(
            'SELECT ap.id FROM apuracoes_mensais ap
             WHERE ap.deleted_at IS NULL AND ap.competencia = :c
               AND EXISTS (SELECT 1 FROM repasses_professores rp WHERE rp.apuracao_id = ap.id AND rp.deleted_at IS NULL AND rp.status <> "cancelado")
             ORDER BY ap.id DESC LIMIT 1'
        );
        $stmt->execute(array('c' => $pedido['competencia']));
        $apuracaoId = (int) $stmt->fetchColumn();
        if ($apuracaoId <= 0) {
            return 0;
        }

        $itens = $pdo->prepare('SELECT id, curso_evento_id, turma_id FROM pedido_itens WHERE pedido_id = :p AND deleted_at IS NULL');
        $itens->execute(array('p' => (int) $pedidoId));
        $rateioService = new RateioService();
        $criados = 0;

        foreach ($itens->fetchAll(PDO::FETCH_ASSOC) as $item) {
            $stmt = $pdo->prepare(
                'SELECT id, base_liquida FROM cursos_rateio
                 WHERE apuracao_id = :a AND curso_evento_id = :c AND deleted_at IS NULL AND status <> "cancelado"
                   AND ' . (empty($item['turma_id']) ? 'turma_id IS NULL' : 'turma_id = :t') . '
                 ORDER BY id DESC LIMIT 1'
            );
            $params = array('a' => $apuracaoId, 'c' => (int) $item['curso_evento_id']);
            if (!empty($item['turma_id'])) {
                $params['t'] = (int) $item['turma_id'];
            }
            $stmt->execute($params);
            $rateio = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$rateio || (float) $rateio['base_liquida'] <= 0) {
                continue;
            }

            $baseItem = $rateioService->baseLiquidaDoItem((int) $pedidoId, (int) $item['id'], $pedido['competencia']);
            if ($baseItem === null || $baseItem <= 0) {
                continue;
            }
            $proporcao = min(1, $baseItem / (float) $rateio['base_liquida']);

            $parts = $pdo->prepare(
                'SELECT id, usuario_id, valor_liquido FROM cursos_rateio_participantes
                 WHERE curso_rateio_id = :r AND deleted_at IS NULL AND valor_liquido > 0'
            );
            $parts->execute(array('r' => (int) $rateio['id']));
            foreach ($parts->fetchAll(PDO::FETCH_ASSOC) as $part) {
                $chave = 'pedido:' . (int) $pedidoId . ':item:' . (int) $item['id'] . ':participante:' . (int) $part['id'];
                if ($this->model->existeChave($chave)) {
                    continue;
                }
                $disponivel = round((float) $part['valor_liquido'] - $this->model->somaDoParticipante((int) $part['id']), 2);
                $valor = min(round((float) $part['valor_liquido'] * $proporcao, 2), $disponivel);
                if ($valor <= 0) {
                    continue;
                }
                try {
                    $id = $this->model->create(array(
                        'usuario_id' => (int) $part['usuario_id'],
                        'pedido_id' => (int) $pedidoId,
                        'pedido_item_id' => (int) $item['id'],
                        'apuracao_origem_id' => $apuracaoId,
                        'curso_rateio_participante_id' => (int) $part['id'],
                        'competencia_origem' => $pedido['competencia'],
                        'valor' => $valor,
                        'chave' => $chave,
                    ));
                } catch (\PDOException $e) {
                    if ((string) $e->getCode() === '23000') {
                        continue; // corrida: outra chamada já criou
                    }
                    throw $e;
                }
                $criados++;
                (new AuditService())->record('financeiro.ajuste_repasse.criado', 'fin_ajuste_repasse', $id, array(
                    'pedido_id' => (int) $pedidoId, 'usuario_id' => (int) $part['usuario_id'], 'valor' => $valor,
                ), null, null, null);
            }
        }

        if ($criados > 0) {
            Logger::info('financeiro.ajuste_repasse.criados', array('pedido_id' => (int) $pedidoId, 'quantidade' => $criados));
        }

        return $criados;
    }

    /** "Verificar reembolsos": gera os ajustes de todos os pedidos reembolsados (até 500). */
    public function verificarReembolsos()
    {
        $ids = Database::connection()->query(
            'SELECT id FROM pedidos WHERE status = "reembolsado" AND deleted_at IS NULL ORDER BY id DESC LIMIT 500'
        )->fetchAll(PDO::FETCH_COLUMN);
        $criados = 0;
        foreach ($ids as $id) {
            $criados += $this->gerarParaPedido((int) $id);
        }

        return array('pedidos' => count($ids), 'criados' => $criados);
    }

    /**
     * Desconta os pendentes do professor de um repasse em criação (D3). Deve rodar dentro da
     * transação da geração. Retorna o total descontado (≤ $valorLiquido).
     */
    public function aplicarNoRepasse($usuarioId, $repasseId, $valorLiquido)
    {
        $saldo = round(max(0, (float) $valorLiquido), 2);
        $descontado = 0.0;
        foreach ($this->model->pendentesParaDesconto((int) $usuarioId) as $ajuste) {
            if ($saldo <= 0) {
                break;
            }
            $valor = round((float) $ajuste['valor'], 2);
            $parte = min($valor, $saldo);
            $this->model->marcarDescontado((int) $ajuste['id'], (int) $repasseId, $parte);
            $resto = round($valor - $parte, 2);
            if ($resto > 0) {
                $this->model->create(array(
                    'usuario_id' => (int) $ajuste['usuario_id'],
                    'pedido_id' => $ajuste['pedido_id'],
                    'pedido_item_id' => $ajuste['pedido_item_id'],
                    'apuracao_origem_id' => $ajuste['apuracao_origem_id'],
                    'curso_rateio_participante_id' => $ajuste['curso_rateio_participante_id'],
                    'competencia_origem' => $ajuste['competencia_origem'],
                    'valor' => $resto,
                    'ajuste_origem_id' => (int) $ajuste['id'],
                    'chave' => $ajuste['chave'] . ':resto:' . (int) $repasseId,
                ));
            }
            $saldo = round($saldo - $parte, 2);
            $descontado = round($descontado + $parte, 2);
        }

        return $descontado;
    }

    public function dispensar($ajusteId, $justificativa, $actorUserId = null, $ipAddress = null, $userAgent = null)
    {
        $justificativa = trim((string) $justificativa);
        if (mb_strlen($justificativa) < 5) {
            return array('ok' => false, 'errors' => array('Informe a justificativa da dispensa (pelo menos 5 caracteres).'));
        }
        $ajuste = $this->model->findById($ajusteId);
        if (!$ajuste) {
            return array('ok' => false, 'errors' => array('Ajuste não encontrado.'));
        }
        if ($ajuste['status'] !== 'pendente' || !$this->model->marcarDispensado((int) $ajusteId, $justificativa, $actorUserId)) {
            return array('ok' => false, 'errors' => array('Só um ajuste pendente pode ser dispensado.'));
        }
        (new AuditService())->record('financeiro.ajuste_repasse.dispensado', 'fin_ajuste_repasse', (int) $ajusteId, array(
            'valor' => (float) $ajuste['valor'], 'usuario_id' => (int) $ajuste['usuario_id'], 'justificativa' => $justificativa,
        ), $actorUserId, $ipAddress, $userAgent);

        return array('ok' => true);
    }

    public function painel(array $filtros)
    {
        $status = isset($filtros['status']) ? (string) $filtros['status'] : 'pendente';
        if ($status !== '' && !isset(self::STATUS[$status])) {
            $status = 'pendente';
        }
        $usuarioId = isset($filtros['usuario_id']) ? (int) $filtros['usuario_id'] : 0;

        return array(
            'filtros' => array('status' => $status, 'usuario_id' => $usuarioId),
            'ajustes' => $this->model->listar(array('status' => $status, 'usuario_id' => $usuarioId)),
            'totais' => $this->model->totaisPorStatus(),
            'professores' => $this->model->professoresComAjuste(),
        );
    }

    public function somaPorPedido($pedidoId)
    {
        return $this->model->somaPorPedido($pedidoId);
    }
}
