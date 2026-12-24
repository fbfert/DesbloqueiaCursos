<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Support\NorminhaModelos;
use PDO;

/**
 * Assistente de IA do admin: conversa, ciclo com a OpenAI e confirmação das propostas.
 *
 * - Usa a mesma chave e o mesmo modelo da Norminha (OpenAIService), mas tem
 *   liga/desliga e teto mensal próprios (tutor_configuracoes:
 *   assistente_admin_ativo, assistente_admin_teto_usd). O gasto é somado de
 *   assistente_mensagens.
 * - A IA só lê por ferramentas prontas (AssistenteAdminToolsService). Gravar
 *   exige o clique do usuário em "Confirmar", que chega aqui por POST com CSRF.
 * - O texto do usuário é mascarado (CPF, CNPJ, e-mail, telefone) antes de ir ao
 *   provedor; o histórico fica só no MySQL.
 */
class AssistenteAdminService
{
    const PERMISSAO = 'assistente.usar';
    const MAX_CICLOS = 6;
    const MAX_TEXTO = 2000;
    const HISTORICO = 20;
    const LIMITE_5MIN = 20;

    /** @var PDO */
    private $pdo;
    /** @var RbacService */
    private $rbac;
    /** @var AssistenteAdminToolsService */
    private $tools;
    /** @var object com gerar(array) */
    private $openai;

    public function __construct(?RbacService $rbac = null, $openai = null, ?AssistenteAdminToolsService $tools = null, ?PDO $pdo = null)
    {
        $this->pdo = $pdo ?: Database::connection();
        $this->rbac = $rbac ?: new RbacService();
        $this->tools = $tools ?: new AssistenteAdminToolsService($this->rbac, $this->pdo);
        $this->openai = $openai;
    }

    // =================================================================
    // Acesso e configuração
    // =================================================================

    public function podeUsar($usuarioId)
    {
        $usuarioId = (int) $usuarioId;
        if ($usuarioId <= 0) {
            return false;
        }

        return $this->rbac->isSuperAdmin($usuarioId) || $this->rbac->userHasAnyPermission($usuarioId, array(self::PERMISSAO));
    }

    public function configuracao()
    {
        $ativo = $this->cfg('assistente_admin_ativo');
        $teto = $this->cfg('assistente_admin_teto_usd');

        return array(
            'ativo' => $ativo === null ? true : $ativo === '1',
            'teto_usd' => $teto === null || $teto === '' ? 0.0 : (float) $teto,
        );
    }

    public function salvarConfiguracao($ativo, $tetoUsd)
    {
        $teto = str_replace(',', '.', trim((string) $tetoUsd));
        if ($teto !== '' && (!is_numeric($teto) || (float) $teto < 0 || (float) $teto > 1000)) {
            return array('ok' => false, 'message' => 'Informe um teto entre 0 e 1000 dólares (0 = sem teto).');
        }
        $st = $this->pdo->prepare(
            'INSERT INTO tutor_configuracoes (chave, valor, atualizado_em) VALUES (:c, :v, NOW())
             ON DUPLICATE KEY UPDATE valor = VALUES(valor), atualizado_em = NOW()'
        );
        $st->execute(array('c' => 'assistente_admin_ativo', 'v' => $ativo ? '1' : '0'));
        $st->execute(array('c' => 'assistente_admin_teto_usd', 'v' => $teto === '' ? '0' : (string) round((float) $teto, 2)));

        return array('ok' => true, 'message' => 'Configurações do assistente do admin salvas.');
    }

    public function gastoDoMes()
    {
        $sql = 'SELECT COALESCE(SUM(' . NorminhaModelos::expressaoSqlCusto('modelo_ia', 'input_tokens', 'cached_input_tokens', 'output_tokens') . '), 0)
                  FROM assistente_mensagens
                 WHERE papel = "assistente" AND created_at >= :ini';
        $st = $this->pdo->prepare($sql);
        $st->execute(array('ini' => date('Y-m-01 00:00:00')));

        return round((float) $st->fetchColumn(), 4);
    }

    /** Situação para a tela: ok, motivo e texto para mostrar. */
    public function disponibilidade()
    {
        $cfg = $this->configuracao();
        if (!$cfg['ativo']) {
            return array('ok' => false, 'motivo' => 'desligado', 'mensagem' => 'O assistente está desligado. Ligue em Norminha › Inteligência artificial.');
        }
        $openai = $this->openai();
        if (!$openai->isEnabled() || !$openai->hasApiKey()) {
            return array('ok' => false, 'motivo' => 'sem_ia', 'mensagem' => 'A conexão com a OpenAI não está configurada. Configure a chave em Norminha › Inteligência artificial.');
        }
        if ($cfg['teto_usd'] > 0 && $this->gastoDoMes() >= $cfg['teto_usd']) {
            return array('ok' => false, 'motivo' => 'teto', 'mensagem' => 'O limite mensal de gasto do assistente foi atingido. Ele volta no próximo mês ou quando o teto for aumentado.');
        }

        return array('ok' => true, 'motivo' => 'ok', 'mensagem' => '');
    }

    // =================================================================
    // Conversas
    // =================================================================

    /** Conversa mais recente do usuário (com mensagens e propostas) ou null. */
    public function conversaAtual($usuarioId)
    {
        $st = $this->pdo->prepare('SELECT id FROM assistente_conversas WHERE usuario_id = :u AND deleted_at IS NULL ORDER BY id DESC LIMIT 1');
        $st->execute(array('u' => (int) $usuarioId));
        $id = (int) $st->fetchColumn();

        return $id ? $this->carregar($id, $usuarioId) : array('id' => 0, 'mensagens' => array());
    }

    public function novaConversa($usuarioId)
    {
        $st = $this->pdo->prepare('INSERT INTO assistente_conversas (usuario_id, created_at, updated_at) VALUES (:u, NOW(), NOW())');
        $st->execute(array('u' => (int) $usuarioId));

        return (int) $this->pdo->lastInsertId();
    }

    private function carregar($conversaId, $usuarioId)
    {
        $this->expirarPendentes($usuarioId);
        $st = $this->pdo->prepare(
            'SELECT m.id, m.papel, m.conteudo, m.proposta_id, m.created_at
               FROM assistente_mensagens m
              WHERE m.conversa_id = :c AND m.usuario_id = :u AND m.papel IN ("usuario", "assistente", "sistema")
              ORDER BY m.id DESC LIMIT 60'
        );
        $st->execute(array('c' => (int) $conversaId, 'u' => (int) $usuarioId));
        $mensagens = array_reverse($st->fetchAll(PDO::FETCH_ASSOC));

        $propostas = array();
        $pp = $this->pdo->prepare('SELECT id, acao, resumo_json, status, expira_em, resultado_json FROM assistente_propostas WHERE conversa_id = :c AND usuario_id = :u');
        $pp->execute(array('c' => (int) $conversaId, 'u' => (int) $usuarioId));
        foreach ($pp->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $propostas[(int) $p['id']] = $this->propostaPublica($p);
        }

        $saida = array();
        foreach ($mensagens as $m) {
            $saida[] = $this->mensagemPublica($m, $propostas);
        }

        return array('id' => (int) $conversaId, 'mensagens' => $saida);
    }

    private function mensagemPublica(array $m, array $propostas)
    {
        $ids = $m['proposta_id'] ? array((int) $m['proposta_id']) : array();

        return array(
            'id' => (int) $m['id'],
            'papel' => $m['papel'],
            'texto' => (string) $m['conteudo'],
            'propostas' => array_values(array_filter(array_map(function ($id) use ($propostas) {
                return isset($propostas[$id]) ? $propostas[$id] : null;
            }, $ids))),
            'hora' => substr((string) $m['created_at'], 11, 5),
        );
    }

    private function propostaPublica(array $p)
    {
        $resultado = $p['resultado_json'] ? json_decode($p['resultado_json'], true) : null;

        return array(
            'id' => (int) $p['id'],
            'acao' => $p['acao'],
            'resumo' => json_decode((string) $p['resumo_json'], true),
            'status' => $p['status'],
            'expira_em' => $p['expira_em'],
            'resultado' => is_array($resultado) ? $resultado : null,
        );
    }

    // =================================================================
    // Enviar mensagem
    // =================================================================

    /**
     * @return array ok, message?, conversa_id, mensagem (pública do assistente)
     */
    public function enviar($usuarioId, $texto, $conversaId = 0)
    {
        $usuarioId = (int) $usuarioId;
        if (!$this->podeUsar($usuarioId)) {
            return array('ok' => false, 'message' => 'Sua conta não tem acesso ao assistente.');
        }
        $texto = trim((string) $texto);
        if (!mb_check_encoding($texto, 'UTF-8')) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');
        }
        if ($texto === '') {
            return array('ok' => false, 'message' => 'Escreva sua pergunta.');
        }
        if (mb_strlen($texto, 'UTF-8') > self::MAX_TEXTO) {
            return array('ok' => false, 'message' => 'A mensagem passou de ' . self::MAX_TEXTO . ' caracteres. Resuma o pedido.');
        }
        $disp = $this->disponibilidade();
        if (!$disp['ok']) {
            return array('ok' => false, 'message' => $disp['mensagem']);
        }
        if ($this->mensagensRecentes($usuarioId) >= self::LIMITE_5MIN) {
            return array('ok' => false, 'message' => 'Muitas mensagens em pouco tempo. Aguarde alguns minutos.');
        }

        $conversaId = (int) $conversaId;
        if ($conversaId > 0 && !$this->conversaDoUsuario($conversaId, $usuarioId)) {
            $conversaId = 0;
        }
        if ($conversaId <= 0) {
            $conversaId = $this->novaConversa($usuarioId);
        }
        $historico = $this->historicoParaModelo($conversaId, $usuarioId);
        $this->gravarMensagem($conversaId, $usuarioId, 'usuario', $texto);
        $this->tituloSeVazio($conversaId, $texto);

        $input = $historico;
        $input[] = array('role' => 'user', 'content' => AssistenteAdminToolsService::mascarar($texto));
        $esquemas = $this->tools->esquemas($usuarioId);
        $instrucoes = $this->instrucoes($usuarioId);

        $uso = array('input_tokens' => 0, 'cached_input_tokens' => 0, 'output_tokens' => 0);
        $ferramentas = array();
        $propostas = array();
        $modelo = null;
        $latencia = 0;
        $textoFinal = null;
        $falhou = false;

        for ($ciclo = 1; $ciclo <= self::MAX_CICLOS; $ciclo++) {
            $ultimoCiclo = $ciclo === self::MAX_CICLOS;
            $resp = $this->openai()->gerar(array(
                'instructions' => $instrucoes,
                'input' => $input,
                'tools' => $esquemas,
                'tool_choice' => $ultimoCiclo ? 'none' : 'auto',
                'parallel_tool_calls' => true,
                'max_output_tokens' => 2500,
            ));
            foreach ($uso as $k => $v) {
                if (isset($resp['usage'][$k])) {
                    $uso[$k] += (int) $resp['usage'][$k];
                }
            }
            $modelo = !empty($resp['model']) ? $resp['model'] : $modelo;
            $latencia += isset($resp['latencia_ms']) ? (int) $resp['latencia_ms'] : 0;

            if (empty($resp['ok'])) {
                Logger::warning('assistente.ia.falha', array('error_code' => isset($resp['error_code']) ? $resp['error_code'] : null, 'ciclo' => $ciclo, 'usuario_id' => $usuarioId));
                $falhou = true;
                break;
            }
            if (empty($resp['function_calls'])) {
                $textoFinal = trim((string) $resp['message']);
                break;
            }
            foreach ($resp['function_calls'] as $chamada) {
                $nome = (string) $chamada['name'];
                $resultado = $this->tools->executar($nome, $chamada['arguments'], $usuarioId, $conversaId);
                $ferramentas[] = $nome;
                if (!empty($resultado['proposta_id'])) {
                    $propostas[] = (int) $resultado['proposta_id'];
                }
                $input[] = $chamada['item'];
                $input[] = array(
                    'type' => 'function_call_output',
                    'call_id' => $chamada['call_id'],
                    'output' => json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR),
                );
            }
        }

        if ($textoFinal === null || $textoFinal === '') {
            $textoFinal = $falhou
                ? 'Não consegui falar com a inteligência artificial agora. Tente de novo em instantes.'
                : 'Não consegui concluir a resposta. Tente perguntar de um jeito mais direto.';
        }

        $mensagemId = $this->gravarMensagem($conversaId, $usuarioId, 'assistente', $textoFinal, array(
            'ferramentas' => $ferramentas, 'proposta_id' => $propostas ? end($propostas) : null,
            'modelo' => $modelo, 'uso' => $uso, 'latencia' => $latencia,
        ));
        // Mais de uma proposta numa resposta: as demais ficam em mensagens de sistema, cada uma com seu cartão.
        if (count($propostas) > 1) {
            foreach (array_slice($propostas, 0, -1) as $pid) {
                $this->gravarMensagem($conversaId, $usuarioId, 'sistema', '', array('proposta_id' => $pid));
            }
        }
        $this->pdo->prepare('UPDATE assistente_conversas SET updated_at = NOW() WHERE id = :id')->execute(array('id' => $conversaId));

        Logger::info('assistente.resposta', array(
            'usuario_id' => $usuarioId, 'conversa_id' => $conversaId, 'ferramentas' => $ferramentas,
            'propostas' => $propostas, 'input_tokens' => $uso['input_tokens'], 'output_tokens' => $uso['output_tokens'],
        ));

        $conversa = $this->carregar($conversaId, $usuarioId);
        $novas = array_values(array_filter($conversa['mensagens'], function ($m) use ($mensagemId) {
            return $m['id'] >= $mensagemId;
        }));

        return array('ok' => true, 'conversa_id' => $conversaId, 'mensagens' => $novas);
    }

    private function instrucoes($usuarioId)
    {
        $nomes = $this->tools->nomesPermitidos($usuarioId);
        $escrita = in_array('propor_lancamento', $nomes, true);

        return implode("\n", array(
            'Você é o assistente do painel administrativo do Desbloqueia Cursos, um portal brasileiro de cursos e eventos.',
            'Fale sempre em português do Brasil, com acentuação correta, de forma direta e curta. Use listas e tabelas em Markdown quando ajudarem.',
            'Hoje é ' . date('d/m/Y') . ' (' . date('Y-m-d') . '). Valores em reais no formato R$ 1.234,56.',
            'Use SOMENTE os dados que as ferramentas devolverem. Nunca invente números, nomes ou ids. Se uma ferramenta não trouxer o dado, diga que não encontrou.',
            'Quando o resultado trouxer "link", ofereça o link em Markdown para a tela do admin.',
            'Para perguntas de como usar o sistema, consulte buscar_no_manual e cite o link da seção.',
            'Dados pessoais (CPF, CNPJ, e-mail, telefone, endereço, dados bancários) não estão disponíveis para você. Se pedirem, explique que é preciso abrir a tela correspondente.',
            $escrita
                ? 'Para cadastrar um lançamento ou pagar uma conta, use propor_lancamento ou propor_baixa. Antes, consulte cadastros_financeiros para escolher conta e categoria pelos ids; se a escolha for ambígua, pergunte. Essas ferramentas NÃO gravam: elas mostram um cartão com Confirmar e Cancelar. Nunca diga que algo foi lançado ou pago; diga que o cartão está pronto para conferir e confirmar.'
                : 'Você não pode cadastrar nem alterar nada para este usuário: a conta dele não tem permissão para gerenciar o financeiro.',
            'Se pedirem algo que nenhuma ferramenta faz (excluir, enviar e-mail, aprovar pedido, mudar configurações), diga que ainda não faz isso e indique a tela.',
            'Ferramentas disponíveis para este usuário: ' . implode(', ', $nomes) . '.',
        ));
    }

    private function historicoParaModelo($conversaId, $usuarioId)
    {
        $st = $this->pdo->prepare(
            'SELECT papel, conteudo FROM assistente_mensagens
              WHERE conversa_id = :c AND usuario_id = :u AND papel IN ("usuario", "assistente", "sistema") AND conteudo <> ""
              ORDER BY id DESC LIMIT ' . self::HISTORICO
        );
        $st->execute(array('c' => (int) $conversaId, 'u' => (int) $usuarioId));
        $saida = array();
        foreach (array_reverse($st->fetchAll(PDO::FETCH_ASSOC)) as $m) {
            $saida[] = array(
                'role' => $m['papel'] === 'usuario' ? 'user' : 'assistant',
                'content' => ($m['papel'] === 'sistema' ? '(Registro do sistema, após clique do usuário) ' : '')
                    . AssistenteAdminToolsService::mascarar($m['conteudo']),
            );
        }

        return $saida;
    }

    private function gravarMensagem($conversaId, $usuarioId, $papel, $conteudo, array $extra = array())
    {
        $uso = isset($extra['uso']) ? $extra['uso'] : array();
        $st = $this->pdo->prepare(
            'INSERT INTO assistente_mensagens (conversa_id, usuario_id, papel, conteudo, ferramentas_json, proposta_id, modelo_ia,
                    input_tokens, cached_input_tokens, output_tokens, latencia_ms, created_at)
             VALUES (:c, :u, :p, :t, :f, :pr, :m, :it, :ct, :ot, :l, NOW())'
        );
        $st->execute(array(
            'c' => (int) $conversaId, 'u' => (int) $usuarioId, 'p' => $papel, 't' => (string) $conteudo,
            'f' => !empty($extra['ferramentas']) ? json_encode($extra['ferramentas']) : null,
            'pr' => !empty($extra['proposta_id']) ? (int) $extra['proposta_id'] : null,
            'm' => isset($extra['modelo']) ? $extra['modelo'] : null,
            'it' => isset($uso['input_tokens']) ? (int) $uso['input_tokens'] : 0,
            'ct' => isset($uso['cached_input_tokens']) ? (int) $uso['cached_input_tokens'] : 0,
            'ot' => isset($uso['output_tokens']) ? (int) $uso['output_tokens'] : 0,
            'l' => isset($extra['latencia']) ? (int) $extra['latencia'] : null,
        ));

        return (int) $this->pdo->lastInsertId();
    }

    private function tituloSeVazio($conversaId, $texto)
    {
        $titulo = mb_substr(AssistenteAdminToolsService::mascarar($texto), 0, 150, 'UTF-8');
        $this->pdo->prepare('UPDATE assistente_conversas SET titulo = :t WHERE id = :id AND titulo IS NULL')->execute(array('t' => $titulo, 'id' => (int) $conversaId));
    }

    private function conversaDoUsuario($conversaId, $usuarioId)
    {
        $st = $this->pdo->prepare('SELECT 1 FROM assistente_conversas WHERE id = :id AND usuario_id = :u AND deleted_at IS NULL');
        $st->execute(array('id' => (int) $conversaId, 'u' => (int) $usuarioId));

        return (bool) $st->fetchColumn();
    }

    private function mensagensRecentes($usuarioId)
    {
        $st = $this->pdo->prepare('SELECT COUNT(*) FROM assistente_mensagens WHERE usuario_id = :u AND papel = "usuario" AND created_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)');
        $st->execute(array('u' => (int) $usuarioId));

        return (int) $st->fetchColumn();
    }

    // =================================================================
    // Propostas
    // =================================================================

    /**
     * Confirma uma proposta: só o próprio autor, só pendente e dentro do prazo.
     * Executa pelo serviço real e audita com origem "assistente".
     */
    public function confirmar($usuarioId, $propostaId, $ip = null, $ua = null)
    {
        $usuarioId = (int) $usuarioId;
        if (!$this->podeUsar($usuarioId)) {
            return array('ok' => false, 'message' => 'Sua conta não tem acesso ao assistente.');
        }
        $this->pdo->beginTransaction();
        try {
            $st = $this->pdo->prepare('SELECT * FROM assistente_propostas WHERE id = :id FOR UPDATE');
            $st->execute(array('id' => (int) $propostaId));
            $p = $st->fetch(PDO::FETCH_ASSOC);
            $erro = $this->motivoRecusa($p, $usuarioId);
            if ($erro !== null) {
                if ($erro === 'expirada') {
                    $this->mudarStatus($p['id'], 'expirada', null);
                }
                $this->pdo->commit();
                return array('ok' => false, 'message' => $this->textoRecusa($erro));
            }
            if (!$this->rbac->isSuperAdmin($usuarioId) && !$this->rbac->userHasAnyPermission($usuarioId, array('financeiro.gerenciar'))) {
                $this->pdo->commit();
                return array('ok' => false, 'message' => 'Sua conta não tem permissão para gerenciar o financeiro.');
            }

            $dados = json_decode((string) $p['dados_json'], true);
            if ($p['acao'] === 'lancamento') {
                $r = (new FinanceiroGerencialService())->salvarLancamento($dados, null, $usuarioId, $ip, $ua);
            } elseif ($p['acao'] === 'baixa') {
                $id = (int) $dados['lancamento_id'];
                unset($dados['lancamento_id']);
                $r = (new ContasPagarReceberService())->baixar($id, $dados, null, $usuarioId, $ip, $ua);
            } else {
                $r = array('ok' => false, 'errors' => array('Ação desconhecida.'));
            }

            if (empty($r['ok'])) {
                $this->pdo->rollBack();
                $motivos = !empty($r['errors']) ? implode(' ', (array) $r['errors']) : (isset($r['message']) ? $r['message'] : 'Dados inválidos.');
                return array('ok' => false, 'message' => 'Não foi possível gravar: ' . $motivos);
            }

            $resultado = $this->resultadoPublico($p['acao'], $r);
            $this->mudarStatus($p['id'], 'confirmada', $resultado);
            (new AuditService())->record('assistente.proposta.confirmada', 'assistente_proposta', (int) $p['id'], array(
                'origem' => 'assistente', 'acao' => $p['acao'], 'dados' => $dados, 'resultado' => $r,
            ), $usuarioId, $ip, $ua);
            $this->gravarMensagem($p['conversa_id'], $usuarioId, 'sistema', $resultado['texto']);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            Logger::error('assistente.proposta.falhou', array('proposta_id' => (int) $propostaId, 'message' => $e->getMessage()));
            return array('ok' => false, 'message' => 'Não foi possível gravar agora. Nada foi alterado.');
        }
        Logger::info('assistente.proposta.confirmada', array('proposta_id' => (int) $propostaId, 'usuario_id' => $usuarioId));

        return array('ok' => true, 'message' => $resultado['texto'], 'resultado' => $resultado);
    }

    public function cancelar($usuarioId, $propostaId)
    {
        $st = $this->pdo->prepare('SELECT * FROM assistente_propostas WHERE id = :id');
        $st->execute(array('id' => (int) $propostaId));
        $p = $st->fetch(PDO::FETCH_ASSOC);
        $erro = $this->motivoRecusa($p, (int) $usuarioId);
        if ($erro !== null && $erro !== 'expirada') {
            return array('ok' => false, 'message' => $this->textoRecusa($erro));
        }
        $this->mudarStatus($p['id'], 'cancelada', null);
        $this->gravarMensagem($p['conversa_id'], (int) $usuarioId, 'sistema', 'Proposta cancelada. Nada foi gravado.');

        return array('ok' => true, 'message' => 'Proposta cancelada. Nada foi gravado.');
    }

    private function motivoRecusa($p, $usuarioId)
    {
        if (!$p || (int) $p['usuario_id'] !== (int) $usuarioId) {
            return 'nao_encontrada';
        }
        if ($p['status'] !== 'pendente') {
            return 'ja_' . $p['status'];
        }
        if (strtotime($p['expira_em']) < time()) {
            return 'expirada';
        }

        return null;
    }

    private function textoRecusa($motivo)
    {
        $textos = array(
            'nao_encontrada' => 'Proposta não encontrada.',
            'expirada' => 'Esta proposta expirou (vale 30 minutos). Peça de novo ao assistente.',
            'ja_confirmada' => 'Esta proposta já foi confirmada.',
            'ja_cancelada' => 'Esta proposta foi cancelada.',
            'ja_expirada' => 'Esta proposta expirou (vale 30 minutos). Peça de novo ao assistente.',
        );

        return isset($textos[$motivo]) ? $textos[$motivo] : 'Esta proposta não pode mais ser confirmada.';
    }

    private function resultadoPublico($acao, array $r)
    {
        if ($acao === 'lancamento') {
            $id = (int) $r['id'];
            $n = !empty($r['ids']) ? count($r['ids']) : 1;
            return array(
                'texto' => $n > 1 ? 'Lançamento gravado em ' . $n . ' parcelas (primeira: nº ' . $id . ').' : 'Lançamento nº ' . $id . ' gravado.',
                'link' => '/admin/financeiro/lancamentos/editar?id=' . $id,
            );
        }
        $restante = isset($r['restante']) ? (float) $r['restante'] : 0.0;

        return array(
            'texto' => $restante > 0.004
                ? 'Pagamento registrado. Ainda restam R$ ' . number_format($restante, 2, ',', '.') . ' em aberto.'
                : 'Pagamento registrado. A conta está quitada.',
            'link' => '/admin/financeiro/agenda',
        );
    }

    private function mudarStatus($id, $status, $resultado)
    {
        $this->pdo->prepare('UPDATE assistente_propostas SET status = :s, resultado_json = :r, updated_at = NOW() WHERE id = :id')
            ->execute(array('s' => $status, 'r' => $resultado !== null ? json_encode($resultado, JSON_UNESCAPED_UNICODE) : null, 'id' => (int) $id));
    }

    private function expirarPendentes($usuarioId)
    {
        $this->pdo->prepare('UPDATE assistente_propostas SET status = "expirada", updated_at = NOW() WHERE usuario_id = :u AND status = "pendente" AND expira_em < NOW()')
            ->execute(array('u' => (int) $usuarioId));
    }

    // =================================================================
    // Infra
    // =================================================================

    private function openai()
    {
        if ($this->openai === null) {
            $this->openai = new OpenAIService();
        }

        return $this->openai;
    }

    private function cfg($chave)
    {
        $st = $this->pdo->prepare('SELECT valor FROM tutor_configuracoes WHERE chave = :c LIMIT 1');
        $st->execute(array('c' => $chave));
        $v = $st->fetchColumn();

        return $v === false || $v === null ? null : trim((string) $v);
    }
}
