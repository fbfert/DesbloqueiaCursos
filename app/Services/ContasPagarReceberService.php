<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\FinCategoria;
use App\Models\FinCentroCusto;
use App\Models\FinConta;
use App\Models\FinFavorecido;
use App\Models\FinLancamento;
use App\Models\FinRecorrencia;

/**
 * Contas a pagar e a receber (openspec/changes/financeiro-contas-pagar-receber).
 *
 * A obrigação é um lançamento com status previsto (data_caixa = vencimento, valor = em aberto,
 * valor_original = total). Cada baixa cria um lançamento realizado (origem "baixa") e, se houver
 * juros/multa, outro na categoria financeira do sistema. Saldo e resultado só leem "realizado".
 */
class ContasPagarReceberService
{
    const SITUACOES = array(
        'vencidas' => 'Vencidas',
        'semana' => 'Vencem em 7 dias',
        'abertas' => 'Em aberto',
        'quitadas' => 'Quitadas',
        'canceladas' => 'Canceladas',
    );

    private $lancamentoModel;
    private $recorrenciaModel;
    private $contaModel;
    private $categoriaModel;
    private $auditService;
    private $trashService;

    public function __construct()
    {
        $this->lancamentoModel = new FinLancamento();
        $this->recorrenciaModel = new FinRecorrencia();
        $this->contaModel = new FinConta();
        $this->categoriaModel = new FinCategoria();
        $this->auditService = new AuditService();
        $this->trashService = new TrashService();
    }

    // ------------------------------------------------------------------
    // Agenda e alertas
    // ------------------------------------------------------------------

    public function painelAgenda(array $q)
    {
        $this->gerarRecorrenciasComSeguranca();

        $f = array(
            'tipo' => isset($q['tipo']) && $q['tipo'] === 'receita' ? 'receita' : 'despesa',
            'situacao' => isset($q['situacao']) && isset(self::SITUACOES[$q['situacao']]) ? $q['situacao'] : 'abertas',
            'data_inicio' => isset($q['data_inicio']) && FinanceiroGerencialService::dataValida($q['data_inicio']) ? $q['data_inicio'] : '',
            'data_fim' => isset($q['data_fim']) && FinanceiroGerencialService::dataValida($q['data_fim']) ? $q['data_fim'] : '',
            'favorecido_id' => isset($q['favorecido_id']) ? (int) $q['favorecido_id'] : 0,
            'busca' => isset($q['busca']) ? trim((string) $q['busca']) : '',
        );

        $resumo = array();
        foreach (array('vencidas', 'semana', 'abertas') as $s) {
            $resumo[$s] = $this->lancamentoModel->totaisAgenda(array('tipo' => $f['tipo'], 'situacao' => $s));
        }

        return array(
            'filtros' => $f,
            'itens' => $this->lancamentoModel->listarAgenda($f, 500),
            'totais' => $this->lancamentoModel->totaisAgenda($f),
            'resumo' => $resumo,
            'favorecidos' => (new FinFavorecido())->all(false),
        );
    }

    /** Para o painel: vencidas e próximos 7 dias, a pagar e a receber. */
    public function alertas()
    {
        $this->gerarRecorrenciasComSeguranca();
        $saida = array();
        foreach (array('despesa', 'receita') as $tipo) {
            foreach (array('vencidas', 'semana') as $s) {
                $saida[$tipo][$s] = $this->lancamentoModel->totaisAgenda(array('tipo' => $tipo, 'situacao' => $s));
            }
        }

        return $saida;
    }

    // ------------------------------------------------------------------
    // Baixa
    // ------------------------------------------------------------------

    public function dadosBaixa($id)
    {
        $obrigacao = $this->lancamentoModel->findById($id);
        if (!$obrigacao || $obrigacao['origem'] !== 'manual' || $obrigacao['status'] === 'realizado') {
            return null;
        }
        $baixas = $this->lancamentoModel->baixasDe($id);
        foreach ($baixas as &$b) {
            $juros = $this->lancamentoModel->jurosDaBaixa($b['id']);
            $b['juros'] = $juros ? round(array_sum(array_map(function ($j) { return (float) $j['valor']; }, $juros)), 2) : 0.0;
        }
        unset($b);

        return array(
            'obrigacao' => $obrigacao,
            'baixas' => $baixas,
            'contas' => $this->contaModel->all(true),
        );
    }

    /**
     * Baixa total ou parcial (D2). $data: data_pagamento, conta_id, valor (principal quitado),
     * juros (juros + multa), desconto, descricao.
     */
    public function baixar($id, array $data, ?array $arquivo = null, $actorUserId = null, $ip = null, $ua = null)
    {
        $dataPagamento = trim((string) (isset($data['data_pagamento']) ? $data['data_pagamento'] : ''));
        $contaId = isset($data['conta_id']) ? (int) $data['conta_id'] : 0;
        $principal = FinanceiroGerencialService::parseValor(isset($data['valor']) ? $data['valor'] : '');
        $juros = FinanceiroGerencialService::parseValor(isset($data['juros']) && $data['juros'] !== '' ? $data['juros'] : '0');
        $desconto = FinanceiroGerencialService::parseValor(isset($data['desconto']) && $data['desconto'] !== '' ? $data['desconto'] : '0');

        $erros = array();
        if (!FinanceiroGerencialService::dataValida($dataPagamento)) {
            $erros[] = 'Informe a data do pagamento.';
        }
        $conta = $contaId > 0 ? $this->contaModel->findById($contaId) : null;
        if (!$conta || !empty($conta['arquivada'])) {
            $erros[] = 'Escolha uma conta ativa para a baixa.';
        }
        if ($principal === null || $principal <= 0) {
            $erros[] = 'Informe o valor quitado, maior que zero.';
        }
        if ($juros === null || $juros < 0) {
            $erros[] = 'Juros e multa não podem ser negativos.';
        }
        if ($desconto === null || $desconto < 0) {
            $erros[] = 'O desconto não pode ser negativo.';
        } elseif ($principal !== null && $desconto > $principal) {
            $erros[] = 'O desconto não pode ser maior que o valor quitado.';
        }
        if ($erros) {
            return array('ok' => false, 'errors' => $erros);
        }

        $anexo = null;
        if (!empty($arquivo) && !empty($arquivo['tmp_name'])) {
            try {
                $anexo = (new FileStorageService())->storeUploadedFile($arquivo, 'financeiro/lancamentos', 'baixa', array(
                    'max_size_bytes' => 20 * 1024 * 1024,
                    'allowed_extensions' => array('pdf', 'jpg', 'jpeg', 'png', 'webp', 'xml'),
                    'allowed_mime_types' => array('application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'text/xml', 'application/xml'),
                ));
            } catch (\Throwable $e) {
                return array('ok' => false, 'errors' => array('Não foi possível anexar o comprovante: ' . $e->getMessage()));
            }
        }

        $pdo = Database::connection();
        $propria = !$pdo->inTransaction();
        if ($propria) {
            $pdo->beginTransaction();
        }

        try {
            $p = $this->lancamentoModel->lockForUpdate($id);
            if (!$p || $p['origem'] !== 'manual' || $p['status'] !== 'previsto') {
                throw new \DomainException(!$p ? 'Conta não encontrada.' : 'Só contas em aberto podem ser baixadas.');
            }
            $aberto = round((float) $p['valor'], 2);
            if (round($principal, 2) > $aberto) {
                throw new \DomainException('O valor quitado (R$ ' . number_format($principal, 2, ',', '.') . ') é maior que o valor em aberto (R$ ' . number_format($aberto, 2, ',', '.') . ').');
            }

            $comum = array(
                'tipo' => $p['tipo'],
                'status' => 'realizado',
                'data_caixa' => $dataPagamento,
                'conta_id' => $contaId,
                'favorecido_id' => $p['favorecido_id'],
                'origem' => 'baixa',
                'numero_documento' => $p['numero_documento'],
                'criado_por_usuario_id' => $actorUserId ? (int) $actorUserId : null,
            );
            $descricaoBase = trim((string) $p['descricao']) !== '' ? $p['descricao'] : ($p['tipo'] === 'despesa' ? 'Conta a pagar' : 'Conta a receber');
            $obs = trim((string) (isset($data['descricao']) ? $data['descricao'] : ''));

            $baixaId = $this->lancamentoModel->create(array_merge($comum, array(
                // Competência fechada: a baixa vai para o mês do pagamento (financeiro-fechamento, D4).
                'competencia' => FechamentoService::competenciaDestino($p['competencia'], $dataPagamento),
                'valor' => round($principal - $desconto, 2),
                'desconto' => $desconto > 0 ? $desconto : null,
                'categoria_id' => $p['categoria_id'],
                'centro_custo_id' => $p['centro_custo_id'],
                'curso_evento_id' => $p['curso_evento_id'],
                'turma_id' => $p['turma_id'],
                'origem_tipo' => 'baixa',
                'origem_id' => (int) $p['id'],
                'descricao' => mb_substr('Baixa: ' . $descricaoBase . ($obs !== '' ? ' — ' . $obs : ''), 0, 255),
                'anexo_caminho' => $anexo ? $anexo['relative_path'] : null,
                'anexo_nome_original' => $anexo ? $anexo['original_name'] : null,
            )));

            $jurosId = null;
            if ($juros > 0) {
                $chave = $p['tipo'] === 'despesa' ? 'juros_pagos' : 'juros_recebidos';
                $categoriaJuros = $this->categoriaModel->findByChaveSistema($chave);
                if (!$categoriaJuros) {
                    throw new \DomainException('A categoria de juros do sistema não foi encontrada. Aplique a migration 087.');
                }
                $jurosId = $this->lancamentoModel->create(array_merge($comum, array(
                    'competencia' => substr($dataPagamento, 0, 7),
                    'valor' => $juros,
                    'categoria_id' => (int) $categoriaJuros['id'],
                    'origem_tipo' => 'baixa_juros',
                    'origem_id' => $baixaId,
                    'descricao' => mb_substr('Juros e multa: ' . $descricaoBase, 0, 255),
                )));
            }

            $restante = round($aberto - $principal, 2);
            $this->lancamentoModel->update($p['id'], array('valor' => $restante, 'status' => $restante <= 0 ? 'quitado' : 'previsto'));

            $this->auditService->record('financeiro.conta.baixada', 'fin_lancamento', (int) $p['id'], array(
                'baixa_id' => $baixaId,
                'juros_id' => $jurosId,
                'principal' => $principal,
                'desconto' => $desconto,
                'juros' => $juros,
                'restante' => $restante,
                'conta_id' => $contaId,
                'data' => $dataPagamento,
            ), $actorUserId, $ip, $ua);

            if ($propria) {
                $pdo->commit();
            }
        } catch (\DomainException $e) {
            if ($propria && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            return array('ok' => false, 'errors' => array($e->getMessage()));
        } catch (\Throwable $e) {
            if ($propria && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('financeiro.baixa_falhou', array('id' => $id, 'message' => $e->getMessage()));

            return array('ok' => false, 'errors' => array('Não foi possível registrar a baixa. Nada foi gravado; tente de novo.'));
        }

        return array('ok' => true, 'id' => (int) $id, 'baixa_id' => $baixaId, 'restante' => $restante);
    }

    /** Desfaz uma baixa (D1): baixa e juros vão para a lixeira e o valor volta a ficar em aberto. */
    public function desfazerBaixa($baixaId, $justificativa, $actorUserId = null, $ip = null, $ua = null)
    {
        if (trim((string) $justificativa) === '') {
            return array('ok' => false, 'message' => 'Informe a justificativa para desfazer a baixa.');
        }

        $pdo = Database::connection();
        $propria = !$pdo->inTransaction();
        if ($propria) {
            $pdo->beginTransaction();
        }

        try {
            $r = $this->lancamentoModel->findById($baixaId);
            if (!$r || $r['origem_tipo'] !== 'baixa') {
                throw new \DomainException('Baixa não encontrada.');
            }
            $p = $this->lancamentoModel->lockForUpdate($r['origem_id']);
            if (!$p) {
                throw new \DomainException('A conta desta baixa não foi encontrada.');
            }
            if ($p['status'] === 'cancelado') {
                throw new \DomainException('A conta desta baixa foi cancelada; a baixa não pode ser desfeita.');
            }

            $principal = round((float) $r['valor'] + (float) $r['desconto'], 2);
            foreach ($this->lancamentoModel->jurosDaBaixa($r['id']) as $j) {
                $this->trashService->record('fin_lancamento', (int) $j['id'], $justificativa, $j, $actorUserId, $ip, $ua);
                $this->lancamentoModel->softDelete($j['id']);
            }
            $this->trashService->record('fin_lancamento', (int) $r['id'], $justificativa, $r, $actorUserId, $ip, $ua);
            $this->lancamentoModel->softDelete($r['id']);

            $novoAberto = round((float) $p['valor'] + $principal, 2);
            $this->lancamentoModel->update($p['id'], array('valor' => $novoAberto, 'status' => 'previsto'));
            $this->auditService->record('financeiro.conta.baixa_desfeita', 'fin_lancamento', (int) $p['id'], array(
                'baixa_id' => (int) $r['id'],
                'principal' => $principal,
                'em_aberto' => $novoAberto,
                'justificativa' => $justificativa,
            ), $actorUserId, $ip, $ua);

            if ($propria) {
                $pdo->commit();
            }
        } catch (\DomainException $e) {
            if ($propria && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            return array('ok' => false, 'message' => $e->getMessage());
        } catch (\Throwable $e) {
            if ($propria && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('financeiro.desfazer_baixa_falhou', array('id' => $baixaId, 'message' => $e->getMessage()));

            return array('ok' => false, 'message' => 'Não foi possível desfazer a baixa. Nada foi alterado.');
        }

        return array('ok' => true, 'id' => (int) $p['id']);
    }

    /** Cancela o que ainda está em aberto numa conta; as baixas já feitas continuam. */
    public function cancelar($id, $justificativa, $actorUserId = null, $ip = null, $ua = null)
    {
        $p = $this->lancamentoModel->findById($id);
        if (!$p || $p['origem'] !== 'manual' || $p['status'] !== 'previsto') {
            return array('ok' => false, 'message' => 'Só contas em aberto podem ser canceladas.');
        }
        if (trim((string) $justificativa) === '') {
            return array('ok' => false, 'message' => 'Informe a justificativa do cancelamento.');
        }

        $this->lancamentoModel->update($id, array('status' => 'cancelado'));
        $this->auditService->record('financeiro.conta.cancelada', 'fin_lancamento', (int) $id, array(
            'em_aberto' => (float) $p['valor'],
            'justificativa' => $justificativa,
        ), $actorUserId, $ip, $ua);

        return array('ok' => true);
    }

    // ------------------------------------------------------------------
    // Recorrências (D5)
    // ------------------------------------------------------------------

    public function listarRecorrencias()
    {
        $this->gerarRecorrenciasComSeguranca();

        return $this->recorrenciaModel->all(false);
    }

    public function buscarRecorrencia($id)
    {
        return $this->recorrenciaModel->findById($id);
    }

    public function salvarRecorrencia(array $data, $actorUserId = null, $ip = null, $ua = null)
    {
        $id = isset($data['id']) ? (int) $data['id'] : 0;
        $atual = $id > 0 ? $this->recorrenciaModel->findById($id) : null;
        if ($id > 0 && !$atual) {
            return array('ok' => false, 'message' => 'Recorrência não encontrada.');
        }

        $payload = array(
            'tipo' => isset($data['tipo']) ? (string) $data['tipo'] : '',
            'descricao' => trim((string) (isset($data['descricao']) ? $data['descricao'] : '')),
            'valor' => FinanceiroGerencialService::parseValor(isset($data['valor']) ? $data['valor'] : ''),
            'conta_id' => isset($data['conta_id']) ? (int) $data['conta_id'] : 0,
            'categoria_id' => isset($data['categoria_id']) ? (int) $data['categoria_id'] : 0,
            'centro_custo_id' => !empty($data['centro_custo_id']) ? (int) $data['centro_custo_id'] : null,
            'favorecido_id' => !empty($data['favorecido_id']) ? (int) $data['favorecido_id'] : null,
            'dia_vencimento' => isset($data['dia_vencimento']) ? (int) $data['dia_vencimento'] : 0,
            'inicio' => trim((string) (isset($data['inicio']) ? $data['inicio'] : '')),
            'fim' => trim((string) (isset($data['fim']) ? $data['fim'] : '')),
            'ativa' => !empty($data['ativa']) ? 1 : 0,
        );
        if ($payload['fim'] === '') {
            $payload['fim'] = null;
        }

        $erros = array();
        if (!in_array($payload['tipo'], array('receita', 'despesa'), true)) {
            $erros[] = 'Escolha se é uma despesa ou uma receita recorrente.';
        }
        if ($payload['descricao'] === '') {
            $erros[] = 'Informe a descrição (ex.: Aluguel da sala).';
        }
        if ($payload['valor'] === null || $payload['valor'] <= 0) {
            $erros[] = 'O valor precisa ser maior que zero.';
        }
        $conta = $payload['conta_id'] > 0 ? $this->contaModel->findById($payload['conta_id']) : null;
        if (!$conta || (!empty($conta['arquivada']) && (!$atual || (int) $atual['conta_id'] !== $payload['conta_id']))) {
            $erros[] = 'Escolha uma conta ativa.';
        }
        $categoria = $payload['categoria_id'] > 0 ? $this->categoriaModel->findById($payload['categoria_id']) : null;
        if (!$categoria) {
            $erros[] = 'Escolha a categoria.';
        } elseif ($categoria['tipo'] !== $payload['tipo']) {
            $erros[] = 'A categoria "' . $categoria['nome'] . '" não é do mesmo tipo da recorrência.';
        } elseif (empty($categoria['ativa']) && (!$atual || (int) $atual['categoria_id'] !== $payload['categoria_id'])) {
            $erros[] = 'A categoria "' . $categoria['nome'] . '" está desativada.';
        }
        if ($payload['centro_custo_id'] && !(new FinCentroCusto())->findById($payload['centro_custo_id'])) {
            $erros[] = 'Centro de custo não encontrado.';
        }
        if ($payload['favorecido_id']) {
            $fav = (new FinFavorecido())->findById($payload['favorecido_id']);
            if (!$fav) {
                $erros[] = 'Favorecido não encontrado.';
            } elseif (empty($fav['ativo']) && (!$atual || (int) $atual['favorecido_id'] !== $payload['favorecido_id'])) {
                $erros[] = 'O favorecido "' . $fav['nome'] . '" está desativado.';
            }
        }
        if ($payload['dia_vencimento'] < 1 || $payload['dia_vencimento'] > 31) {
            $erros[] = 'O dia de vencimento precisa ficar entre 1 e 31.';
        }
        if (!FinanceiroGerencialService::competenciaValida($payload['inicio'])) {
            $erros[] = 'Informe o mês de início (AAAA-MM).';
        }
        if ($payload['fim'] !== null && (!FinanceiroGerencialService::competenciaValida($payload['fim']) || $payload['fim'] < $payload['inicio'])) {
            $erros[] = 'O mês final precisa ser igual ou posterior ao de início.';
        }
        if ($erros) {
            return array('ok' => false, 'errors' => $erros, 'id' => $id);
        }

        $pdo = Database::connection();
        $propria = !$pdo->inTransaction();
        if ($propria) {
            $pdo->beginTransaction();
        }
        try {
            $atualizadas = 0;
            $canceladas = 0;
            if ($atual) {
                $this->recorrenciaModel->update($id, $payload);
                $hoje = date('Y-m-d');
                foreach ($this->lancamentoModel->abertosDaRecorrencia($id, $hoje) as $l) {
                    $encerrada = !$payload['ativa'] || ($payload['fim'] !== null && $l['competencia'] > $payload['fim']) || $l['competencia'] < $payload['inicio'];
                    if ($encerrada) {
                        $this->lancamentoModel->update($l['id'], array('status' => 'cancelado'));
                        $canceladas++;
                        continue;
                    }
                    $this->lancamentoModel->update($l['id'], array_merge(
                        $this->camposDaRecorrencia($payload, $l['competencia']),
                        array('valor' => $payload['valor'], 'valor_original' => $payload['valor'])
                    ));
                    $atualizadas++;
                }
                $this->auditService->record('financeiro.recorrencia.atualizada', 'fin_recorrencia', $id, array(
                    'antes' => $atual, 'depois' => $payload, 'contas_atualizadas' => $atualizadas, 'contas_canceladas' => $canceladas,
                ), $actorUserId, $ip, $ua);
            } else {
                $payload['criado_por_usuario_id'] = $actorUserId ? (int) $actorUserId : null;
                $id = $this->recorrenciaModel->create($payload);
                $this->auditService->record('financeiro.recorrencia.criada', 'fin_recorrencia', $id, $payload, $actorUserId, $ip, $ua);
            }
            $geradas = $this->gerarRecorrencias($id);
            if ($propria) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($propria && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('financeiro.recorrencia_falhou', array('id' => $id, 'message' => $e->getMessage()));

            return array('ok' => false, 'errors' => array('Não foi possível salvar a recorrência. Nada foi gravado; tente de novo.'), 'id' => $id);
        }

        return array('ok' => true, 'id' => $id, 'geradas' => $geradas, 'atualizadas' => $atualizadas, 'canceladas' => $canceladas);
    }

    public function excluirRecorrencia($id, $justificativa, $actorUserId = null, $ip = null, $ua = null)
    {
        $rec = $this->recorrenciaModel->findById($id);
        if (!$rec) {
            return array('ok' => false, 'message' => 'Recorrência não encontrada.');
        }
        if ($this->lancamentoModel->contarPorRecorrencia($id, true) > 0) {
            return array('ok' => false, 'message' => 'Esta recorrência já tem contas baixadas e não pode ser excluída. Desative-a para parar de gerar novas contas.');
        }
        if (trim((string) $justificativa) === '') {
            return array('ok' => false, 'message' => 'Informe a justificativa da exclusão.');
        }

        $canceladas = 0;
        foreach ($this->lancamentoModel->abertosDaRecorrencia($id, '1900-01-01') as $l) {
            $this->lancamentoModel->update($l['id'], array('status' => 'cancelado'));
            $canceladas++;
        }
        $this->trashService->record('fin_recorrencia', $id, $justificativa, $rec, $actorUserId, $ip, $ua);
        $this->recorrenciaModel->softDelete($id);
        $this->auditService->record('financeiro.recorrencia.excluida', 'fin_recorrencia', $id, array('justificativa' => $justificativa, 'contas_canceladas' => $canceladas), $actorUserId, $ip, $ua);

        return array('ok' => true, 'canceladas' => $canceladas);
    }

    /**
     * Gera as contas previstas das recorrências ativas até o mês atual + 2, sem duplicar (chave
     * recorrencia:{id}:{AAAA-MM}). Devolve quantas criou. $somenteId limita a uma recorrência.
     */
    public function gerarRecorrencias($somenteId = 0)
    {
        $horizonte = date('Y-m', strtotime(date('Y-m-01') . ' +2 months'));
        $criadas = 0;
        $lista = $somenteId ? array_filter(array($this->recorrenciaModel->findById($somenteId))) : $this->recorrenciaModel->all(true);

        foreach ($lista as $rec) {
            if (empty($rec['ativa'])) {
                continue;
            }
            $inicio = $rec['inicio'];
            if (!empty($rec['ultima_gerada']) && $rec['ultima_gerada'] >= $inicio) {
                $inicio = date('Y-m', strtotime($rec['ultima_gerada'] . '-01 +1 month'));
            }
            $fim = $rec['fim'] !== null && $rec['fim'] < $horizonte ? $rec['fim'] : $horizonte;
            if ($inicio > $fim) {
                continue;
            }

            for ($mes = $inicio; $mes <= $fim; $mes = date('Y-m', strtotime($mes . '-01 +1 month'))) {
                $novo = $this->lancamentoModel->createIdempotente(array_merge($this->camposDaRecorrencia($rec, $mes), array(
                    'tipo' => $rec['tipo'],
                    'status' => 'previsto',
                    'competencia' => $mes,
                    'valor' => $rec['valor'],
                    'valor_original' => $rec['valor'],
                    'origem' => 'manual',
                    'recorrencia_id' => (int) $rec['id'],
                    'chave_idempotencia' => 'recorrencia:' . (int) $rec['id'] . ':' . $mes,
                    'criado_por_usuario_id' => $rec['criado_por_usuario_id'],
                )));
                if ($novo > 0) {
                    $criadas++;
                }
            }
            $this->recorrenciaModel->update($rec['id'], array('ultima_gerada' => $fim));
        }

        return $criadas;
    }

    private function gerarRecorrenciasComSeguranca()
    {
        try {
            $this->gerarRecorrencias();
        } catch (\Throwable $e) {
            Logger::error('financeiro.recorrencias_geracao_falhou', array('message' => $e->getMessage()));
        }
    }

    /** Campos copiados da recorrência para a conta do mês $mes. */
    private function camposDaRecorrencia(array $rec, $mes)
    {
        $ultimoDia = (int) date('t', strtotime($mes . '-01'));
        $mesTexto = substr($mes, 5, 2) . '/' . substr($mes, 0, 4);

        return array(
            'data_caixa' => $mes . '-' . str_pad((string) min((int) $rec['dia_vencimento'], $ultimoDia), 2, '0', STR_PAD_LEFT),
            'conta_id' => (int) $rec['conta_id'],
            'categoria_id' => (int) $rec['categoria_id'],
            'centro_custo_id' => $rec['centro_custo_id'] ? (int) $rec['centro_custo_id'] : null,
            'favorecido_id' => $rec['favorecido_id'] ? (int) $rec['favorecido_id'] : null,
            'descricao' => mb_substr($rec['descricao'] . ' (' . $mesTexto . ')', 0, 255),
        );
    }
}
