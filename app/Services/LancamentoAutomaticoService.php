<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\FinCategoria;
use App\Models\FinConta;
use App\Models\FinLancamento;
use App\Models\FinTaxaMeio;
use PDO;

/**
 * Lançamentos automáticos do financeiro gerencial (design D3/D4/D5 de
 * openspec/changes/financeiro-gerencial-base).
 *
 * A sincronização olha o ESTADO atual do pedido e completa o que falta, com chave de
 * idempotência por item:
 *   pedido:{id}:item:{itemId}:receita | :taxa | :estorno
 * Por isso pode ser chamada quantas vezes for preciso: depois de cada confirmação ou reembolso,
 * pelo botão "Sincronizar" e pela importação de vendas antigas.
 */
class LancamentoAutomaticoService
{
    private $lancamentoModel;
    private $categoriaModel;
    private $contaModel;
    private $taxaModel;

    public function __construct()
    {
        $this->lancamentoModel = new FinLancamento();
        $this->categoriaModel = new FinCategoria();
        $this->contaModel = new FinConta();
        $this->taxaModel = new FinTaxaMeio();
    }

    /**
     * Chamada segura depois do commit de um pagamento ou reembolso: uma falha aqui só vai para o
     * log e nunca desfaz o pagamento. O indicador "pedidos sem lançamento" mostra o que faltou.
     */
    public static function sincronizarPedidoComSeguranca($pedidoId)
    {
        try {
            return (new self())->sincronizarPedido($pedidoId);
        } catch (\Throwable $e) {
            Logger::error('financeiro.sincronizacao_pedido_falhou', array(
                'pedido_id' => (int) $pedidoId,
                'message' => $e->getMessage(),
            ));

            return array('ok' => false, 'message' => $e->getMessage());
        }
    }

    public function sincronizarPedido($pedidoId)
    {
        $pedido = $this->carregarPedido($pedidoId);
        if (!$pedido) {
            return array('ok' => false, 'message' => 'Pedido não encontrado.');
        }

        $status = (string) $pedido['status'];
        $confirmado = in_array($status, array('aprovado', 'pago'), true);
        // Reembolsado só tem receita se chegou a ser confirmado antes.
        $reembolsado = $status === 'reembolsado' && !empty($pedido['confirmado_historico']);
        $elegivel = empty($pedido['deleted_at']) && empty($pedido['is_presente']) && (float) $pedido['total'] > 0;

        if (!$elegivel || (!$confirmado && !$reembolsado)) {
            return array('ok' => true, 'criados' => 0, 'ignorado' => true);
        }

        $itens = $this->carregarItens($pedidoId);
        if (!$itens) {
            return array('ok' => true, 'criados' => 0, 'ignorado' => true);
        }

        $pdo = Database::connection();
        $propria = !$pdo->inTransaction();
        if ($propria) {
            $pdo->beginTransaction();
        }

        try {
            $criados = $this->lancarReceitasETaxas($pedido, $itens);
            if ($reembolsado) {
                $criados += $this->lancarEstornos($pedido, $itens);
            }
            if ($propria) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($propria && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        if ($criados > 0) {
            Logger::info('financeiro.pedido_sincronizado', array('pedido_id' => (int) $pedidoId, 'lancamentos_criados' => $criados));
        }

        return array('ok' => true, 'criados' => $criados);
    }

    private function lancarReceitasETaxas(array $pedido, array $itens)
    {
        $total = round((float) $pedido['total'], 2);
        $dataConfirmacao = substr((string) $pedido['data_confirmacao'], 0, 10);
        $competencia = substr($dataConfirmacao, 0, 7);
        $meio = $this->meioDoPedido($pedido);
        $contaId = $this->contaDoMeio($meio);
        $taxa = $this->taxaModel->vigente($meio, $dataConfirmacao);
        $percentual = $taxa ? (float) $taxa['percentual'] : 0.0;
        $valorFixo = $taxa ? (float) $taxa['valor_fixo'] : 0.0;
        $categoriaTaxa = $this->categoriaSistema('taxas_meio');

        $receitas = self::ratearPorItem($total, $itens);
        $criados = 0;
        $primeiro = true;

        foreach ($itens as $item) {
            $itemId = (int) $item['id'];
            $valor = $receitas[$itemId];
            $base = 'pedido:' . (int) $pedido['id'] . ':item:' . $itemId;
            $comum = array(
                'status' => 'realizado',
                'data_caixa' => $dataConfirmacao,
                'competencia' => $competencia,
                'conta_id' => $contaId,
                'curso_evento_id' => (int) $item['curso_evento_id'],
                'turma_id' => !empty($item['turma_id']) ? (int) $item['turma_id'] : null,
                'origem_tipo' => 'pedido_item',
                'origem_id' => $itemId,
                'numero_documento' => (string) $pedido['codigo'],
            );

            if ($valor > 0) {
                $categoria = $this->categoriaSistema($item['curso_tipo'] === 'evento' ? 'venda_eventos' : 'venda_cursos');
                if ($this->lancamentoModel->createIdempotente(array_merge($comum, array(
                    'tipo' => 'receita',
                    'valor' => $valor,
                    'categoria_id' => $categoria,
                    'origem' => 'venda',
                    'chave_idempotencia' => $base . ':receita',
                    'descricao' => 'Venda — pedido ' . $pedido['codigo'],
                ))) > 0) {
                    $criados++;
                }
            }

            $valorTaxa = round($valor * $percentual / 100, 2) + ($primeiro ? $valorFixo : 0);
            $valorTaxa = round($valorTaxa, 2);
            if ($valorTaxa > 0) {
                if ($this->lancamentoModel->createIdempotente(array_merge($comum, array(
                    'tipo' => 'despesa',
                    'valor' => $valorTaxa,
                    'categoria_id' => $categoriaTaxa,
                    'origem' => 'taxa_venda',
                    'chave_idempotencia' => $base . ':taxa',
                    'descricao' => 'Taxa ' . FinanceiroGerencialService::MEIOS[$meio] . ' — pedido ' . $pedido['codigo'],
                ))) > 0) {
                    $criados++;
                }
            }
            $primeiro = false;
        }

        return $criados;
    }

    private function lancarEstornos(array $pedido, array $itens)
    {
        $dataReembolso = substr((string) ($pedido['reembolsado_em'] ?: $pedido['updated_at']), 0, 10);
        $categoriaEstorno = $this->categoriaSistema('estornos');
        $criados = 0;

        foreach ($itens as $item) {
            $base = 'pedido:' . (int) $pedido['id'] . ':item:' . (int) $item['id'];
            $receita = $this->lancamentoModel->findByChave($base . ':receita');
            if (!$receita || !empty($receita['deleted_at'])) {
                continue;
            }

            if ($this->lancamentoModel->createIdempotente(array(
                'tipo' => 'despesa',
                'status' => 'realizado',
                'data_caixa' => $dataReembolso,
                'competencia' => substr($dataReembolso, 0, 7),
                'valor' => (float) $receita['valor'],
                'conta_id' => (int) $receita['conta_id'],
                'categoria_id' => $categoriaEstorno,
                'curso_evento_id' => $receita['curso_evento_id'],
                'turma_id' => $receita['turma_id'],
                'origem' => 'estorno_venda',
                'origem_tipo' => 'pedido_item',
                'origem_id' => (int) $item['id'],
                'chave_idempotencia' => $base . ':estorno',
                'estorno_de_id' => (int) $receita['id'],
                'numero_documento' => (string) $pedido['codigo'],
                'descricao' => 'Estorno — pedido ' . $pedido['codigo'],
            )) > 0) {
                $criados++;
            }
        }

        return $criados;
    }

    /**
     * Despesa "Repasse a professores" do pagamento registrado, na conta de saída, com a
     * competência da apuração e a data do pagamento.
     */
    public function lancarPagamentoRepasse($pagamentoId)
    {
        $stmt = Database::connection()->prepare(
            'SELECT pg.id, pg.valor, pg.data_pagamento, pg.conta_id, pg.status,
                    rp.id AS repasse_id, rp.usuario_id, u.nome AS professor_nome, ap.competencia
             FROM pagamentos_professores pg
             INNER JOIN repasses_professores rp ON rp.id = pg.repasse_professor_id
             LEFT JOIN apuracoes_mensais ap ON ap.id = rp.apuracao_id
             LEFT JOIN usuarios u ON u.id = rp.usuario_id
             WHERE pg.id = :id AND pg.deleted_at IS NULL'
        );
        $stmt->execute(array('id' => (int) $pagamentoId));
        $pg = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$pg || $pg['status'] !== 'pago' || empty($pg['conta_id']) || (float) $pg['valor'] <= 0) {
            return 0;
        }

        $dataPagamento = substr((string) ($pg['data_pagamento'] ?: date('Y-m-d')), 0, 10);
        $competencia = !empty($pg['competencia']) ? (string) $pg['competencia'] : substr($dataPagamento, 0, 7);
        // Apuração de mês fechado: o pagamento entra no mês em que foi feito (financeiro-fechamento, D4).
        $competencia = FechamentoService::competenciaDestino($competencia, $dataPagamento);

        return $this->lancamentoModel->createIdempotente(array(
            'tipo' => 'despesa',
            'status' => 'realizado',
            'data_caixa' => $dataPagamento,
            'competencia' => $competencia,
            'valor' => round((float) $pg['valor'], 2),
            'conta_id' => (int) $pg['conta_id'],
            'categoria_id' => $this->categoriaSistema('repasse_professores'),
            'origem' => 'repasse',
            'origem_tipo' => 'pagamento_professor',
            'origem_id' => (int) $pg['id'],
            'chave_idempotencia' => 'repasse_pagamento:' . (int) $pg['id'],
            'descricao' => 'Repasse ' . $competencia . ' — ' . (string) $pg['professor_nome'],
        ));
    }

    // ------------------------------------------------------------------
    // Pendências, importação e base do rateio
    // ------------------------------------------------------------------

    /**
     * Pedidos que deveriam ter lançamento e não têm: confirmados sem receita e reembolsados com
     * receita mas sem estorno. Conta a partir da primeira venda já lançada (antes disso é papel
     * da importação de vendas antigas); se nenhuma venda foi lançada, conta todos.
     */
    public function contarPedidosPendentes()
    {
        $desde = Database::connection()->query("SELECT MIN(data_caixa) FROM fin_lancamentos WHERE origem = 'venda' AND deleted_at IS NULL")->fetchColumn();

        return array(
            'quantidade' => count($this->idsPendentes($desde ?: null, 0, 100000)),
            'desde' => $desde ?: null,
        );
    }

    /** IDs de pedidos pendentes de sincronização com id > $aposId. */
    public function idsPendentes($desde = null, $aposId = 0, $limite = 50)
    {
        $params = array('apos' => (int) $aposId);
        $sql = 'SELECT p.id
                FROM pedidos p
                ' . self::sqlJoinsConfirmacao() . '
                WHERE p.deleted_at IS NULL
                  AND COALESCE(p.is_presente, 0) = 0
                  AND p.total > 0
                  AND p.id > :apos
                  AND (
                        (p.status IN ("aprovado", "pago")
                         AND NOT EXISTS (SELECT 1 FROM fin_lancamentos l
                                         WHERE l.origem = "venda" AND l.deleted_at IS NULL
                                           AND l.chave_idempotencia LIKE CONCAT("pedido:", p.id, ":item:%")))
                     OR (p.status = "reembolsado"
                         AND EXISTS (SELECT 1 FROM fin_lancamentos l
                                     WHERE l.origem = "venda" AND l.deleted_at IS NULL
                                       AND l.chave_idempotencia LIKE CONCAT("pedido:", p.id, ":item:%"))
                         AND NOT EXISTS (SELECT 1 FROM fin_lancamentos l
                                         WHERE l.origem = "estorno_venda" AND l.deleted_at IS NULL
                                           AND l.chave_idempotencia LIKE CONCAT("pedido:", p.id, ":item:%")))
                  )';
        if ($desde) {
            $sql .= ' AND ' . self::sqlDataConfirmacao() . ' >= :desde';
            $params['desde'] = substr((string) $desde, 0, 10) . ' 00:00:00';
        }
        $sql .= ' ORDER BY p.id ASC LIMIT ' . max(1, (int) $limite);

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Um lote da importação de vendas antigas (D8): até $limite pedidos confirmados ou
     * reembolsados, confirmados a partir de $dataInicio, com id > $ultimoId. Sem estado no
     * servidor: retomar é recomeçar, e a idempotência evita duplicar.
     */
    public function importarLote($dataInicio, $ultimoId = 0, $limite = 50)
    {
        $stmt = Database::connection()->prepare(
            'SELECT p.id
             FROM pedidos p
             ' . self::sqlJoinsConfirmacao() . '
             WHERE p.deleted_at IS NULL
               AND COALESCE(p.is_presente, 0) = 0
               AND p.total > 0
               AND p.status IN ("aprovado", "pago", "reembolsado")
               AND p.id > :ultimo
               AND ' . self::sqlDataConfirmacao() . ' >= :desde
             ORDER BY p.id ASC
             LIMIT ' . max(1, (int) $limite)
        );
        $stmt->execute(array('ultimo' => (int) $ultimoId, 'desde' => substr((string) $dataInicio, 0, 10) . ' 00:00:00'));
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        return $this->processarIds($ids, $limite, $ultimoId);
    }

    /** Um lote do botão "Sincronizar": só os pedidos pendentes. */
    public function sincronizarPendentesLote($ultimoId = 0, $limite = 50)
    {
        $pendentes = $this->contarPedidosPendentes();

        return $this->processarIds($this->idsPendentes($pendentes['desde'], $ultimoId, $limite), $limite, $ultimoId);
    }

    private function processarIds(array $ids, $limite, $ultimoId)
    {
        $criados = 0;
        $erros = array();
        foreach ($ids as $id) {
            try {
                $r = $this->sincronizarPedido($id);
                $criados += isset($r['criados']) ? (int) $r['criados'] : 0;
            } catch (\Throwable $e) {
                $erros[] = 'Pedido ' . $id . ': ' . $e->getMessage();
                Logger::error('financeiro.importacao_pedido_falhou', array('pedido_id' => $id, 'message' => $e->getMessage()));
            }
        }

        return array(
            'ok' => true,
            'processados' => count($ids),
            'criados' => $criados,
            'ultimo_id' => $ids ? max($ids) : (int) $ultimoId,
            'terminou' => count($ids) < (int) $limite,
            'erros' => $erros,
        );
    }

    /**
     * Pedidos confirmados na competência (mesma data de confirmação do rateio) que ainda não têm
     * receita lançada. Usado para recusar a apuração com base líquida de taxas.
     */
    public function contarNaoSincronizadosNaCompetencia($dataInicio, $dataFim)
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*)
             FROM pedidos p
             ' . self::sqlJoinsConfirmacao() . '
             WHERE p.deleted_at IS NULL
               AND COALESCE(p.is_presente, 0) = 0
               AND p.total > 0
               AND p.status IN ("aprovado", "pago")
               AND ' . self::sqlDataConfirmacao() . ' BETWEEN :ini AND :fim
               AND NOT EXISTS (SELECT 1 FROM fin_lancamentos l
                               WHERE l.origem = "venda" AND l.deleted_at IS NULL
                                 AND l.chave_idempotencia LIKE CONCAT("pedido:", p.id, ":item:%"))'
        );
        $stmt->execute(array('ini' => $dataInicio, 'fim' => $dataFim));

        return (int) $stmt->fetchColumn();
    }

    /** Receita − taxa lançadas de um item de pedido (base do rateio líquido de taxas). */
    public function baseLiquidaDeTaxas($pedidoId, $pedidoItemId)
    {
        $base = 'pedido:' . (int) $pedidoId . ':item:' . (int) $pedidoItemId;
        $receita = $this->lancamentoModel->findByChave($base . ':receita');
        if (!$receita || !empty($receita['deleted_at'])) {
            return null;
        }
        $taxa = $this->lancamentoModel->findByChave($base . ':taxa');
        $valorTaxa = $taxa && empty($taxa['deleted_at']) ? (float) $taxa['valor'] : 0.0;

        return round((float) $receita['valor'] - $valorTaxa, 2);
    }

    // ------------------------------------------------------------------
    // Regras de cálculo (públicas para teste)
    // ------------------------------------------------------------------

    /**
     * Divide o total do pedido entre os itens na proporção do valor de cada um. A diferença de
     * arredondamento vai para o último item, para a soma bater exatamente.
     *
     * @return array<int, float> item_id => valor
     */
    public static function ratearPorItem($total, array $itens)
    {
        $total = round((float) $total, 2);
        $soma = 0.0;
        foreach ($itens as $item) {
            $soma += max(0, (float) $item['valor_total']);
        }

        $resultado = array();
        $acumulado = 0.0;
        $n = count($itens);
        $i = 0;
        foreach ($itens as $item) {
            $i++;
            $id = (int) $item['id'];
            if ($i === $n) {
                $resultado[$id] = round($total - $acumulado, 2);
                break;
            }
            $parte = $soma > 0 ? max(0, (float) $item['valor_total']) / $soma : 1 / $n;
            $resultado[$id] = round($total * $parte, 2);
            $acumulado += $resultado[$id];
        }

        return $resultado;
    }

    /** Meio de pagamento da tabela de taxas a partir do gateway e do método do pedido. */
    public function meioDoPedido(array $pedido)
    {
        $gateway = strtolower(trim((string) $pedido['payment_gateway']));
        if ($gateway === 'abacatepay') {
            $metodo = strtoupper((string) $pedido['payment_provider_method']);

            return strpos($metodo, 'CARD') !== false || strpos($metodo, 'CART') !== false || strpos($metodo, 'CREDIT') !== false
                ? 'abacatepay_cartao'
                : 'abacatepay_pix';
        }
        if ($gateway === '' || $gateway === 'pix' || $gateway === 'pix_manual') {
            return 'pix_manual';
        }

        return 'outro';
    }

    private function contaDoMeio($meio)
    {
        $config = Database::connection()->query(
            'SELECT conta_pix_manual_id, conta_abacatepay_id FROM configuracoes_financeiras WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 1'
        )->fetch(PDO::FETCH_ASSOC);

        $contaId = 0;
        if ($config) {
            $contaId = strpos($meio, 'abacatepay') === 0 ? (int) $config['conta_abacatepay_id'] : (int) $config['conta_pix_manual_id'];
        }
        if ($contaId > 0 && $this->contaModel->findById($contaId)) {
            return $contaId;
        }

        $ativas = $this->contaModel->all(true);
        if (!$ativas) {
            throw new \RuntimeException('Nenhuma conta financeira ativa para lançar a venda. Cadastre uma conta em Financeiro > Contas.');
        }

        return (int) $ativas[0]['id'];
    }

    private function categoriaSistema($chave)
    {
        static $cache = array();
        if (!isset($cache[$chave])) {
            $categoria = $this->categoriaModel->findByChaveSistema($chave);
            if (!$categoria) {
                throw new \RuntimeException('Categoria do sistema "' . $chave . '" não encontrada. Aplique a migration 085.');
            }
            $cache[$chave] = (int) $categoria['id'];
        }

        return $cache[$chave];
    }

    private function carregarPedido($pedidoId)
    {
        $stmt = Database::connection()->prepare(
            'SELECT p.id, p.codigo, p.status, p.total, p.is_presente, p.payment_gateway, p.payment_provider_method,
                    p.updated_at, p.deleted_at,
                    ' . self::sqlDataConfirmacao() . ' AS data_confirmacao,
                    COALESCE(p.aprovado_em, cp.pix_aprovado_em, sh.confirmado_em) AS confirmado_historico,
                    (SELECT MAX(h.created_at) FROM status_pedidos_historico h
                     WHERE h.pedido_id = p.id AND h.status_novo = "reembolsado") AS reembolsado_em
             FROM pedidos p
             ' . self::sqlJoinsConfirmacao() . '
             WHERE p.id = :id
             LIMIT 1'
        );
        $stmt->execute(array('id' => (int) $pedidoId));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    private function carregarItens($pedidoId)
    {
        $stmt = Database::connection()->prepare(
            'SELECT pi.id, pi.curso_evento_id, pi.turma_id, pi.valor_total, ce.tipo AS curso_tipo
             FROM pedido_itens pi
             LEFT JOIN cursos_eventos ce ON ce.id = pi.curso_evento_id
             WHERE pi.pedido_id = :id AND pi.deleted_at IS NULL
             ORDER BY pi.id ASC'
        );
        $stmt->execute(array('id' => (int) $pedidoId));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Mesma data de confirmação usada pelas entradas do painel e pela apuração do rateio. */
    private static function sqlJoinsConfirmacao()
    {
        return 'LEFT JOIN (
                    SELECT pedido_id, MAX(analisado_em) AS pix_aprovado_em
                    FROM comprovantes_pix
                    WHERE deleted_at IS NULL AND status = "aprovado"
                    GROUP BY pedido_id
                 ) cp ON cp.pedido_id = p.id
                 LEFT JOIN (
                    SELECT pedido_id, MAX(created_at) AS confirmado_em
                    FROM status_pedidos_historico
                    WHERE status_novo IN ("aprovado", "pago")
                    GROUP BY pedido_id
                 ) sh ON sh.pedido_id = p.id';
    }

    private static function sqlDataConfirmacao()
    {
        return 'COALESCE(p.aprovado_em, cp.pix_aprovado_em, sh.confirmado_em, p.updated_at, p.created_at)';
    }
}
