<?php

namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Ferramentas do assistente de IA do admin.
 *
 * Regras que valem para todas:
 *   - cada ferramenta declara as permissões da tela equivalente; o modelo só
 *     recebe as ferramentas que o usuário pode usar, e a execução confere de novo;
 *   - a saída é uma lista branca de campos: nunca sai CPF, CNPJ, e-mail,
 *     telefone, endereço, dados bancários ou PIX, comprovantes ou dados fiscais;
 *     textos livres passam por mascarar();
 *   - nenhuma ferramenta grava. As de escrita (propor_*) validam o pedido com o
 *     serviço real dentro de uma transação desfeita e devolvem uma PROPOSTA,
 *     que só o clique do usuário em "Confirmar" executa (AssistenteAdminService).
 */
class AssistenteAdminToolsService
{
    const LIMITE_PADRAO = 20;
    const LIMITE_MAXIMO = 100;
    const VALIDADE_PROPOSTA_MIN = 30;

    /** @var RbacService */
    private $rbac;
    /** @var PDO */
    private $pdo;

    public function __construct(?RbacService $rbac = null, ?PDO $pdo = null)
    {
        $this->rbac = $rbac ?: new RbacService();
        $this->pdo = $pdo ?: Database::connection();
    }

    // =================================================================
    // Registro
    // =================================================================

    private function registro()
    {
        $periodo = array(
            'inicio' => array('type' => 'string', 'description' => 'Data inicial AAAA-MM-DD. Padrão: primeiro dia do mês atual.'),
            'fim' => array('type' => 'string', 'description' => 'Data final AAAA-MM-DD. Padrão: hoje.'),
        );
        $limite = array('limite' => array('type' => 'integer', 'description' => 'Máximo de linhas (1 a 100). Padrão 20.'));

        return array(
            'resumo_financeiro' => array(
                'descricao' => 'Resumo financeiro gerencial de um período: receitas, despesas e resultado (só lançamentos realizados, por competência), totais por categoria e saldo atual de cada conta.',
                'parametros' => $periodo,
                'permissoes' => array('financeiro.ver', 'financeiro.gerenciar'),
            ),
            'contas_a_pagar_receber' => array(
                'descricao' => 'Lista contas previstas (a pagar ou a receber) por situação: vencidas, vencendo nos próximos 7 dias ou todas em aberto. Traz id, descrição, valor em aberto, vencimento, favorecido e categoria.',
                'parametros' => array(
                    'tipo' => array('type' => 'string', 'enum' => array('despesa', 'receita'), 'description' => 'despesa = a pagar; receita = a receber.'),
                    'situacao' => array('type' => 'string', 'enum' => array('vencidas', 'semana', 'abertas'), 'description' => 'Padrão: abertas.'),
                ) + $limite,
                'obrigatorios' => array('tipo'),
                'permissoes' => array('financeiro.ver', 'financeiro.gerenciar'),
            ),
            'buscar_lancamentos' => array(
                'descricao' => 'Busca lançamentos financeiros (realizados e previstos) por período de data de caixa, tipo e texto da descrição ou do favorecido.',
                'parametros' => $periodo + array(
                    'tipo' => array('type' => 'string', 'enum' => array('despesa', 'receita', 'transferencia')),
                    'busca' => array('type' => 'string', 'description' => 'Texto a procurar na descrição, no favorecido ou na categoria.'),
                ) + $limite,
                'permissoes' => array('financeiro.ver', 'financeiro.gerenciar'),
            ),
            'cadastros_financeiros' => array(
                'descricao' => 'Contas financeiras (com saldo), categorias do plano de contas, centros de custo e favorecidos ativos, com seus ids. Use antes de propor um lançamento para escolher conta e categoria.',
                'parametros' => array(),
                'permissoes' => array('financeiro.ver', 'financeiro.gerenciar'),
            ),
            'vendas_por_curso' => array(
                'descricao' => 'Vendas aprovadas ou pagas por curso/evento num período (sem presentes): quantidade vendida, pedidos e receita.',
                'parametros' => $periodo + $limite,
                'permissoes' => array('pedidos.ver', 'pedidos.gerenciar', 'financeiro.ver'),
            ),
            'indicadores_gerais' => array(
                'descricao' => 'Números gerais do portal: alunos cadastrados, inscrições por status, pedidos por status nos últimos 30 dias, cursos ativos e turmas abertas.',
                'parametros' => array(),
                'permissoes' => array('pedidos.ver', 'conteudo.ver', 'financeiro.ver'),
            ),
            'buscar_pedido' => array(
                'descricao' => 'Procura pedidos pelo código, pelo número (id) ou pelo nome do pagador. Traz status, valores, datas e os cursos comprados. Não traz contato nem documento.',
                'parametros' => array('termo' => array('type' => 'string', 'description' => 'Código, número ou parte do nome do pagador.')) + $limite,
                'obrigatorios' => array('termo'),
                'permissoes' => array('pedidos.ver', 'pedidos.gerenciar'),
            ),
            'listar_cursos' => array(
                'descricao' => 'Lista cursos e eventos com status, preço, promoção, destaque e número de turmas abertas.',
                'parametros' => array(
                    'busca' => array('type' => 'string', 'description' => 'Parte do nome.'),
                    'status' => array('type' => 'string', 'enum' => array('ativo', 'rascunho', 'inativo', 'arquivado')),
                    'em_promocao' => array('type' => 'boolean'),
                    'destaque' => array('type' => 'boolean'),
                ) + $limite,
                'permissoes' => array('conteudo.ver', 'conteudo.gerenciar'),
            ),
            'listar_turmas' => array(
                'descricao' => 'Lista turmas com curso, datas, vagas, status e número de inscrições ativas.',
                'parametros' => array(
                    'curso_id' => array('type' => 'integer'),
                    'busca' => array('type' => 'string', 'description' => 'Parte do nome da turma ou do curso.'),
                    'status' => array('type' => 'string', 'enum' => array('aberta', 'encerrada', 'cancelada')),
                ) + $limite,
                'permissoes' => array('conteudo.ver', 'pedidos.ver'),
            ),
            'alunos_da_turma' => array(
                'descricao' => 'Inscritos de uma turma: total por status e a lista de nomes com status e progresso. Não traz contato nem documento.',
                'parametros' => array('turma_id' => array('type' => 'integer')) + $limite,
                'obrigatorios' => array('turma_id'),
                'permissoes' => array('pedidos.ver', 'conteudo.ver'),
            ),
            'pendencias' => array(
                'descricao' => 'O que pede ação agora nas áreas do usuário: comprovantes PIX, pedidos pendentes, avaliações, certificados, contas vencidas, conciliação etc.',
                'parametros' => array(),
                'permissoes' => array(),
            ),
            'buscar_no_manual' => array(
                'descricao' => 'Procura no manual do admin como fazer algo no sistema. Use para perguntas de uso ("como cadastro...", "onde fica..."). Devolve trechos e o link da seção.',
                'parametros' => array('consulta' => array('type' => 'string')),
                'obrigatorios' => array('consulta'),
                'permissoes' => array(),
            ),
            'propor_lancamento' => array(
                'descricao' => 'Prepara um lançamento financeiro (despesa ou receita, já realizado ou previsto/a pagar) para o usuário CONFIRMAR num cartão. Não grava nada. Valores em reais com ponto decimal.',
                'parametros' => array(
                    'tipo' => array('type' => 'string', 'enum' => array('despesa', 'receita')),
                    'situacao' => array('type' => 'string', 'enum' => array('realizado', 'previsto'), 'description' => 'realizado = o dinheiro já entrou/saiu; previsto = conta a pagar/receber.'),
                    'valor' => array('type' => 'number'),
                    'data' => array('type' => 'string', 'description' => 'AAAA-MM-DD: data do pagamento (realizado) ou do vencimento (previsto).'),
                    'competencia' => array('type' => 'string', 'description' => 'AAAA-MM a que o valor se refere. Padrão: mês da data.'),
                    'descricao' => array('type' => 'string'),
                    'conta_id' => array('type' => 'integer'),
                    'categoria_id' => array('type' => 'integer'),
                    'centro_custo_id' => array('type' => 'integer'),
                    'favorecido_id' => array('type' => 'integer'),
                    'parcelas' => array('type' => 'integer', 'description' => 'Só para previsto: número de parcelas mensais (padrão 1).'),
                    'numero_documento' => array('type' => 'string'),
                ),
                'obrigatorios' => array('tipo', 'situacao', 'valor', 'data', 'descricao', 'conta_id', 'categoria_id'),
                'permissoes' => array('financeiro.gerenciar'),
                'escrita' => true,
            ),
            'propor_baixa' => array(
                'descricao' => 'Prepara o pagamento (baixa) de uma conta a pagar ou a receber já cadastrada, para o usuário CONFIRMAR num cartão. Não grava nada.',
                'parametros' => array(
                    'lancamento_id' => array('type' => 'integer', 'description' => 'Id da conta prevista (de contas_a_pagar_receber).'),
                    'data_pagamento' => array('type' => 'string', 'description' => 'AAAA-MM-DD. Padrão: hoje.'),
                    'valor' => array('type' => 'number', 'description' => 'Valor principal pago. Padrão: o valor em aberto.'),
                    'conta_id' => array('type' => 'integer', 'description' => 'Conta de onde saiu ou entrou o dinheiro. Padrão: a da conta prevista.'),
                    'juros' => array('type' => 'number'),
                    'desconto' => array('type' => 'number'),
                ),
                'obrigatorios' => array('lancamento_id'),
                'permissoes' => array('financeiro.gerenciar'),
                'escrita' => true,
            ),
        );
    }

    /** Esquemas no formato de ferramenta da Responses API, só os permitidos. */
    public function esquemas($usuarioId)
    {
        $saida = array();
        foreach ($this->registro() as $nome => $f) {
            if (!$this->permitido($f, $usuarioId)) {
                continue;
            }
            $props = empty($f['parametros']) ? new \stdClass() : $f['parametros'];
            $schema = array('type' => 'object', 'properties' => $props, 'additionalProperties' => false);
            if (!empty($f['obrigatorios'])) {
                $schema['required'] = $f['obrigatorios'];
            }
            $saida[] = array('type' => 'function', 'name' => $nome, 'description' => $f['descricao'], 'parameters' => $schema);
        }

        return $saida;
    }

    /** Nomes das ferramentas permitidas (para o prompt). */
    public function nomesPermitidos($usuarioId)
    {
        return array_map(function ($e) { return $e['name']; }, $this->esquemas($usuarioId));
    }

    /**
     * Executa uma chamada do modelo. Nunca lança: erro vira {erro: "..."}.
     *
     * @return array resultado (vai ao modelo como JSON)
     */
    public function executar($nome, $argumentosJson, $usuarioId, $conversaId)
    {
        $registro = $this->registro();
        if (!isset($registro[$nome])) {
            return array('erro' => 'Ferramenta desconhecida.');
        }
        if (!$this->permitido($registro[$nome], $usuarioId)) {
            return array('erro' => 'Sua conta não tem permissão para esta consulta.');
        }
        $args = is_array($argumentosJson) ? $argumentosJson : json_decode((string) $argumentosJson, true);
        if (!is_array($args)) {
            $args = array();
        }

        try {
            $metodo = 'tool' . str_replace(' ', '', ucwords(str_replace('_', ' ', $nome)));
            return $this->$metodo($args, (int) $usuarioId, (int) $conversaId);
        } catch (\Throwable $e) {
            \App\Core\Logger::error('assistente.ferramenta.falhou', array('ferramenta' => $nome, 'message' => $e->getMessage()));
            return array('erro' => 'A consulta falhou. Tente reformular.');
        }
    }

    public function ehEscrita($nome)
    {
        $r = $this->registro();
        return isset($r[$nome]) && !empty($r[$nome]['escrita']);
    }

    private function permitido(array $f, $usuarioId)
    {
        if (empty($f['permissoes'])) {
            return true;
        }
        $usuarioId = (int) $usuarioId;
        if ($usuarioId <= 0) {
            return false;
        }

        return $this->rbac->isSuperAdmin($usuarioId) || $this->rbac->userHasAnyPermission($usuarioId, $f['permissoes']);
    }

    // =================================================================
    // Privacidade
    // =================================================================

    /** Mascara CPF, CNPJ, e-mail e telefone em texto livre. */
    public static function mascarar($texto)
    {
        if ($texto === null) {
            return null;
        }
        $t = (string) $texto;
        $t = preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '[e-mail]', $t);
        $t = preg_replace('/\b\d{2}\.?\d{3}\.?\d{3}\/?\d{4}-?\d{2}\b/', '[CNPJ]', $t);
        $t = preg_replace('/\b\d{3}\.?\d{3}\.?\d{3}-?\d{2}\b/', '[CPF]', $t);
        $t = preg_replace('/(\+?55\s?)?\(?\b\d{2}\)?[\s.-]?9?\d{4}[\s.-]?\d{4}\b/', '[telefone]', $t);

        return $t;
    }

    // =================================================================
    // Leitura
    // =================================================================

    private function toolResumoFinanceiro(array $a)
    {
        list($inicio, $fim) = $this->periodo($a);
        $stmt = $this->pdo->prepare(
            'SELECT l.tipo, cat.nome AS categoria, cat.grupo_dre, SUM(l.valor) AS total
               FROM fin_lancamentos l
               INNER JOIN fin_categorias cat ON cat.id = l.categoria_id
              WHERE l.deleted_at IS NULL AND l.status = "realizado" AND l.tipo IN ("receita", "despesa")
                AND l.competencia BETWEEN :ini AND :fim
              GROUP BY l.tipo, cat.id, cat.nome, cat.grupo_dre
              ORDER BY total DESC'
        );
        $stmt->execute(array('ini' => substr($inicio, 0, 7), 'fim' => substr($fim, 0, 7)));
        $receitas = 0.0;
        $despesas = 0.0;
        $categorias = array();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $v = round((float) $r['total'], 2);
            if ($r['tipo'] === 'receita') {
                $receitas += $v;
            } else {
                $despesas += $v;
            }
            $categorias[] = array('tipo' => $r['tipo'], 'categoria' => $r['categoria'], 'grupo' => $r['grupo_dre'], 'total' => $v);
        }

        $contas = array();
        foreach ((new FinanceiroGerencialService())->listarContas(true) as $c) {
            $contas[] = array('id' => (int) $c['id'], 'nome' => $c['nome'], 'saldo_atual' => round((float) $c['saldo_atual'], 2));
        }

        return array(
            'periodo' => array('competencia_inicio' => substr($inicio, 0, 7), 'competencia_fim' => substr($fim, 0, 7)),
            'receitas' => round($receitas, 2),
            'despesas' => round($despesas, 2),
            'resultado' => round($receitas - $despesas, 2),
            'por_categoria' => $categorias,
            'saldo_por_conta' => $contas,
            'observacao' => 'Por competência, só realizados. Contas previstas não entram até serem pagas.',
            'link' => '/admin/financeiro/relatorios/dre',
        );
    }

    private function toolContasAPagarReceber(array $a)
    {
        $tipo = isset($a['tipo']) && $a['tipo'] === 'receita' ? 'receita' : 'despesa';
        $situacao = isset($a['situacao']) && in_array($a['situacao'], array('vencidas', 'semana', 'abertas'), true) ? $a['situacao'] : 'abertas';
        $modelo = new \App\Models\FinLancamento();
        $itens = array();
        foreach ($modelo->listarAgenda(array('tipo' => $tipo, 'situacao' => $situacao), $this->limite($a)) as $l) {
            $itens[] = array(
                'id' => (int) $l['id'],
                'descricao' => self::mascarar($l['descricao']),
                'valor_em_aberto' => round((float) $l['valor'], 2),
                'vencimento' => $l['data_caixa'],
                'status' => $l['status'],
                'favorecido' => $l['favorecido_nome'],
                'categoria' => $l['categoria_nome'],
                'conta' => $l['conta_nome'],
                'parcela' => $l['parcela_total'] ? $l['parcela_numero'] . '/' . $l['parcela_total'] : null,
            );
        }

        return array(
            'tipo' => $tipo === 'despesa' ? 'a pagar' : 'a receber',
            'situacao' => $situacao,
            'totais' => $modelo->totaisAgenda(array('tipo' => $tipo, 'situacao' => $situacao)),
            'itens' => $itens,
            'link' => '/admin/financeiro/agenda?tipo=' . $tipo . '&situacao=' . $situacao,
        );
    }

    private function toolBuscarLancamentos(array $a)
    {
        list($inicio, $fim) = $this->periodo($a);
        $where = array('l.deleted_at IS NULL', 'l.data_caixa BETWEEN :ini AND :fim');
        $p = array('ini' => $inicio, 'fim' => $fim);
        if (!empty($a['tipo']) && in_array($a['tipo'], array('despesa', 'receita', 'transferencia'), true)) {
            $where[] = 'l.tipo = :tipo';
            $p['tipo'] = $a['tipo'];
        }
        if (!empty($a['busca'])) {
            $where[] = '(l.descricao LIKE :b OR fav.nome LIKE :b2 OR cat.nome LIKE :b3)';
            $p['b'] = $p['b2'] = $p['b3'] = '%' . trim((string) $a['busca']) . '%';
        }
        $stmt = $this->pdo->prepare(
            'SELECT l.id, l.tipo, l.status, l.data_caixa, l.competencia, l.valor, l.descricao, l.origem,
                    c.nome AS conta, cat.nome AS categoria, fav.nome AS favorecido, ce.nome AS curso
               FROM fin_lancamentos l
               INNER JOIN fin_contas c ON c.id = l.conta_id
               LEFT JOIN fin_categorias cat ON cat.id = l.categoria_id
               LEFT JOIN fin_favorecidos fav ON fav.id = l.favorecido_id
               LEFT JOIN cursos_eventos ce ON ce.id = l.curso_evento_id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY l.data_caixa DESC, l.id DESC
              LIMIT ' . $this->limite($a)
        );
        $stmt->execute($p);
        $itens = array();
        $soma = array('receita' => 0.0, 'despesa' => 0.0);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $l) {
            if (isset($soma[$l['tipo']]) && $l['status'] === 'realizado') {
                $soma[$l['tipo']] += (float) $l['valor'];
            }
            $itens[] = array(
                'id' => (int) $l['id'], 'tipo' => $l['tipo'], 'status' => $l['status'], 'data' => $l['data_caixa'],
                'competencia' => $l['competencia'], 'valor' => round((float) $l['valor'], 2),
                'descricao' => self::mascarar($l['descricao']), 'origem' => $l['origem'],
                'conta' => $l['conta'], 'categoria' => $l['categoria'], 'favorecido' => $l['favorecido'], 'curso' => $l['curso'],
            );
        }

        return array(
            'periodo' => array('inicio' => $inicio, 'fim' => $fim),
            'quantidade' => count($itens),
            'soma_realizados_nesta_lista' => array('receitas' => round($soma['receita'], 2), 'despesas' => round($soma['despesa'], 2)),
            'itens' => $itens,
            'link' => '/admin/financeiro/lancamentos?data_inicio=' . $inicio . '&data_fim=' . $fim,
        );
    }

    private function toolCadastrosFinanceiros(array $a)
    {
        $contas = array();
        foreach ((new FinanceiroGerencialService())->listarContas(true) as $c) {
            $contas[] = array('id' => (int) $c['id'], 'nome' => $c['nome'], 'tipo' => $c['tipo'], 'saldo_atual' => round((float) $c['saldo_atual'], 2));
        }
        $cats = $this->pdo->query(
            'SELECT c.id, c.nome, c.tipo, c.grupo_dre, p.nome AS pai FROM fin_categorias c
               LEFT JOIN fin_categorias p ON p.id = c.parent_id
              WHERE c.ativa = 1 ORDER BY c.tipo, c.ordem, c.nome'
        )->fetchAll(PDO::FETCH_ASSOC);
        $categorias = array_map(function ($c) {
            return array('id' => (int) $c['id'], 'nome' => $c['pai'] ? $c['pai'] . ' › ' . $c['nome'] : $c['nome'], 'tipo' => $c['tipo'], 'grupo' => $c['grupo_dre']);
        }, $cats);
        $centros = array_map(function ($c) {
            return array('id' => (int) $c['id'], 'nome' => $c['nome']);
        }, $this->pdo->query('SELECT id, nome FROM fin_centros_custo WHERE ativo = 1 ORDER BY nome')->fetchAll(PDO::FETCH_ASSOC));
        $favorecidos = array_map(function ($f) {
            return array('id' => (int) $f['id'], 'nome' => $f['nome']);
        }, $this->pdo->query('SELECT id, nome FROM fin_favorecidos WHERE ativo = 1 AND deleted_at IS NULL ORDER BY nome LIMIT 300')->fetchAll(PDO::FETCH_ASSOC));

        return array('contas' => $contas, 'categorias' => $categorias, 'centros_de_custo' => $centros, 'favorecidos' => $favorecidos);
    }

    private function toolVendasPorCurso(array $a)
    {
        list($inicio, $fim) = $this->periodo($a);
        $stmt = $this->pdo->prepare(
            'SELECT ce.id, ce.nome, SUM(pi.quantidade) AS vendidos, COUNT(DISTINCT p.id) AS pedidos, COALESCE(SUM(pi.valor_total), 0) AS receita
               FROM pedidos p
               INNER JOIN pedido_itens pi ON pi.pedido_id = p.id AND pi.deleted_at IS NULL
               INNER JOIN cursos_eventos ce ON ce.id = pi.curso_evento_id
              WHERE p.deleted_at IS NULL AND p.status IN ("aprovado", "pago") AND COALESCE(p.is_presente, 0) = 0
                AND COALESCE(p.aprovado_em, p.created_at) BETWEEN :ini AND :fim
              GROUP BY ce.id, ce.nome
              ORDER BY receita DESC, vendidos DESC
              LIMIT ' . $this->limite($a)
        );
        $stmt->execute(array('ini' => $inicio . ' 00:00:00', 'fim' => $fim . ' 23:59:59'));
        $itens = array();
        $total = 0.0;
        $pedidos = 0;
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $total += (float) $r['receita'];
            $itens[] = array('curso_id' => (int) $r['id'], 'curso' => $r['nome'], 'vendidos' => (int) $r['vendidos'], 'pedidos' => (int) $r['pedidos'], 'receita' => round((float) $r['receita'], 2));
        }
        $tot = $this->pdo->prepare(
            'SELECT COUNT(*) AS pedidos, COALESCE(SUM(total), 0) AS receita FROM pedidos p
              WHERE p.deleted_at IS NULL AND p.status IN ("aprovado", "pago") AND COALESCE(p.is_presente, 0) = 0
                AND COALESCE(p.aprovado_em, p.created_at) BETWEEN :ini AND :fim'
        );
        $tot->execute(array('ini' => $inicio . ' 00:00:00', 'fim' => $fim . ' 23:59:59'));
        $t = $tot->fetch(PDO::FETCH_ASSOC);

        return array(
            'periodo' => array('inicio' => $inicio, 'fim' => $fim),
            'total_pedidos' => (int) $t['pedidos'],
            'total_vendido' => round((float) $t['receita'], 2),
            'por_curso' => $itens,
            'observacao' => 'Valor dos pedidos aprovados ou pagos, antes das taxas do meio de pagamento.',
        );
    }

    private function toolIndicadoresGerais(array $a)
    {
        $um = function ($sql) {
            return (int) $this->pdo->query($sql)->fetchColumn();
        };
        $porStatus = function ($sql) {
            $saida = array();
            foreach ($this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $saida[$r['status']] = (int) $r['total'];
            }
            return $saida;
        };

        return array(
            'usuarios_ativos' => $um('SELECT COUNT(*) FROM usuarios WHERE deleted_at IS NULL'),
            'novos_usuarios_30_dias' => $um('SELECT COUNT(*) FROM usuarios WHERE deleted_at IS NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)'),
            'inscricoes_por_status' => $porStatus('SELECT status, COUNT(*) AS total FROM inscricoes WHERE deleted_at IS NULL GROUP BY status'),
            'pedidos_30_dias_por_status' => $porStatus('SELECT status, COUNT(*) AS total FROM pedidos WHERE deleted_at IS NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND status <> "rascunho" GROUP BY status'),
            'cursos_ativos' => $um('SELECT COUNT(*) FROM cursos_eventos WHERE deleted_at IS NULL AND status = "ativo"'),
            'turmas_abertas' => $um('SELECT COUNT(*) FROM turmas WHERE deleted_at IS NULL AND status = "aberta"'),
            'certificados_emitidos' => $um('SELECT COUNT(*) FROM certificados WHERE deleted_at IS NULL'),
        );
    }

    private function toolBuscarPedido(array $a)
    {
        $termo = trim((string) (isset($a['termo']) ? $a['termo'] : ''));
        if ($termo === '') {
            return array('erro' => 'Informe o código, o número ou o nome.');
        }
        $p = array('codigo' => $termo, 'nome' => '%' . $termo . '%', 'id' => ctype_digit($termo) ? (int) $termo : -1);
        $stmt = $this->pdo->prepare(
            'SELECT p.id, p.codigo, p.status, p.pagador_nome, p.subtotal, p.desconto_total, p.total, p.cupom_codigo,
                    p.payment_provider_method, p.is_presente, p.created_at, p.aprovado_em
               FROM pedidos p
              WHERE p.deleted_at IS NULL AND p.status <> "rascunho"
                AND (p.codigo = :codigo OR p.id = :id OR p.pagador_nome LIKE :nome)
              ORDER BY p.id DESC
              LIMIT ' . min($this->limite($a), 20)
        );
        $stmt->execute($p);
        $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $itensStmt = $this->pdo->prepare(
            'SELECT ce.nome AS curso, t.nome AS turma, pi.quantidade, pi.valor_total
               FROM pedido_itens pi
               LEFT JOIN cursos_eventos ce ON ce.id = pi.curso_evento_id
               LEFT JOIN turmas t ON t.id = pi.turma_id
              WHERE pi.pedido_id = :id AND pi.deleted_at IS NULL'
        );
        $saida = array();
        foreach ($pedidos as $ped) {
            $itensStmt->execute(array('id' => $ped['id']));
            $saida[] = array(
                'id' => (int) $ped['id'], 'codigo' => $ped['codigo'], 'status' => $ped['status'], 'pagador' => $ped['pagador_nome'],
                'subtotal' => round((float) $ped['subtotal'], 2), 'desconto' => round((float) $ped['desconto_total'], 2),
                'total' => round((float) $ped['total'], 2), 'cupom' => $ped['cupom_codigo'], 'meio' => $ped['payment_provider_method'],
                'presente' => (bool) $ped['is_presente'], 'criado_em' => $ped['created_at'], 'aprovado_em' => $ped['aprovado_em'],
                'itens' => array_map(function ($i) {
                    return array('curso' => $i['curso'], 'turma' => $i['turma'], 'quantidade' => (int) $i['quantidade'], 'valor' => round((float) $i['valor_total'], 2));
                }, $itensStmt->fetchAll(PDO::FETCH_ASSOC)),
                'link' => '/admin/pedidos/show?id=' . (int) $ped['id'],
            );
        }

        return array('quantidade' => count($saida), 'pedidos' => $saida);
    }

    private function toolListarCursos(array $a)
    {
        $where = array('ce.deleted_at IS NULL');
        $p = array();
        if (!empty($a['busca'])) {
            $where[] = 'ce.nome LIKE :b';
            $p['b'] = '%' . trim((string) $a['busca']) . '%';
        }
        if (!empty($a['status'])) {
            $where[] = 'ce.status = :s';
            $p['s'] = (string) $a['status'];
        }
        $promo = '(ce.em_promocao = 1 AND ce.valor_promocional IS NOT NULL AND ce.valor_promocional >= 0 AND ce.valor_promocional < ce.valor)';
        if (isset($a['em_promocao'])) {
            $where[] = ($a['em_promocao'] ? '' : 'NOT ') . $promo;
        }
        if (isset($a['destaque'])) {
            $where[] = $a['destaque'] ? 'ce.destaque = 1' : '(ce.destaque = 0 OR ce.destaque IS NULL)';
        }
        $stmt = $this->pdo->prepare(
            'SELECT ce.id, ce.nome, ce.tipo, ce.modalidade, ce.status, ce.valor, ce.valor_promocional, ' . $promo . ' AS em_promocao, ce.destaque,
                    c.nome AS categoria,
                    (SELECT COUNT(*) FROM turmas t WHERE t.curso_evento_id = ce.id AND t.deleted_at IS NULL AND t.status = "aberta") AS turmas_abertas
               FROM cursos_eventos ce
               LEFT JOIN categorias c ON c.id = ce.categoria_id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY ce.status = "ativo" DESC, ce.nome
              LIMIT ' . $this->limite($a)
        );
        $stmt->execute($p);

        return array('cursos' => array_map(function ($c) {
            return array(
                'id' => (int) $c['id'], 'nome' => $c['nome'], 'tipo' => $c['tipo'], 'modalidade' => $c['modalidade'], 'status' => $c['status'],
                'categoria' => $c['categoria'], 'valor' => round((float) $c['valor'], 2),
                'valor_promocional' => $c['em_promocao'] ? round((float) $c['valor_promocional'], 2) : null,
                'em_promocao' => (bool) $c['em_promocao'], 'destaque' => (bool) $c['destaque'], 'turmas_abertas' => (int) $c['turmas_abertas'],
                'link' => '/admin/cursos/show?id=' . (int) $c['id'],
            );
        }, $stmt->fetchAll(PDO::FETCH_ASSOC)));
    }

    private function toolListarTurmas(array $a)
    {
        $where = array('t.deleted_at IS NULL');
        $p = array();
        if (!empty($a['curso_id'])) {
            $where[] = 't.curso_evento_id = :c';
            $p['c'] = (int) $a['curso_id'];
        }
        if (!empty($a['busca'])) {
            $where[] = '(t.nome LIKE :b OR ce.nome LIKE :b2)';
            $p['b'] = $p['b2'] = '%' . trim((string) $a['busca']) . '%';
        }
        if (!empty($a['status'])) {
            $where[] = 't.status = :s';
            $p['s'] = (string) $a['status'];
        }
        $stmt = $this->pdo->prepare(
            'SELECT t.id, t.nome, t.status, t.data_inicio, t.data_fim, t.vagas, ce.id AS curso_id, ce.nome AS curso,
                    (SELECT COUNT(*) FROM inscricoes i WHERE i.turma_id = t.id AND i.deleted_at IS NULL AND i.status IN ("ativa", "em_andamento", "concluida", "certificado_emitido")) AS inscritos
               FROM turmas t
               INNER JOIN cursos_eventos ce ON ce.id = t.curso_evento_id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY t.status = "aberta" DESC, t.data_inicio DESC
              LIMIT ' . $this->limite($a)
        );
        $stmt->execute($p);

        return array('turmas' => array_map(function ($t) {
            return array(
                'id' => (int) $t['id'], 'nome' => $t['nome'], 'status' => $t['status'], 'curso_id' => (int) $t['curso_id'], 'curso' => $t['curso'],
                'inicio' => $t['data_inicio'], 'fim' => $t['data_fim'], 'vagas' => $t['vagas'] !== null ? (int) $t['vagas'] : null,
                'inscritos' => (int) $t['inscritos'],
            );
        }, $stmt->fetchAll(PDO::FETCH_ASSOC)));
    }

    private function toolAlunosDaTurma(array $a)
    {
        $turmaId = isset($a['turma_id']) ? (int) $a['turma_id'] : 0;
        $t = $this->pdo->prepare('SELECT t.id, t.nome, ce.nome AS curso FROM turmas t INNER JOIN cursos_eventos ce ON ce.id = t.curso_evento_id WHERE t.id = :id AND t.deleted_at IS NULL');
        $t->execute(array('id' => $turmaId));
        $turma = $t->fetch(PDO::FETCH_ASSOC);
        if (!$turma) {
            return array('erro' => 'Turma não encontrada. Use listar_turmas para achar o id.');
        }
        $porStatus = $this->pdo->prepare('SELECT status, COUNT(*) AS total FROM inscricoes WHERE turma_id = :id AND deleted_at IS NULL GROUP BY status');
        $porStatus->execute(array('id' => $turmaId));
        $alunos = $this->pdo->prepare(
            'SELECT u.nome, i.status, i.percentual_progresso, i.presenca_percentual, i.apto_certificado
               FROM inscricoes i
               LEFT JOIN usuarios u ON u.id = i.usuario_id
              WHERE i.turma_id = :id AND i.deleted_at IS NULL
              ORDER BY u.nome
              LIMIT ' . $this->limite($a)
        );
        $alunos->execute(array('id' => $turmaId));
        $contagem = array();
        foreach ($porStatus->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $contagem[$r['status']] = (int) $r['total'];
        }

        return array(
            'turma' => $turma['nome'], 'curso' => $turma['curso'], 'total' => array_sum($contagem), 'por_status' => $contagem,
            'alunos' => array_map(function ($r) {
                return array(
                    'nome' => $r['nome'], 'status' => $r['status'],
                    'progresso_percentual' => $r['percentual_progresso'] !== null ? (float) $r['percentual_progresso'] : null,
                    'presenca_percentual' => $r['presenca_percentual'] !== null ? (float) $r['presenca_percentual'] : null,
                    'apto_certificado' => (bool) $r['apto_certificado'],
                );
            }, $alunos->fetchAll(PDO::FETCH_ASSOC)),
            'link' => '/admin/turmas/inscritos?turma_id=' . $turmaId,
        );
    }

    private function toolPendencias(array $a, $usuarioId)
    {
        $painel = new PainelAdminService($this->rbac);
        $permissoes = $painel->permissoes($usuarioId);
        $cards = array();
        try {
            $dash = (new DashboardService())->adminDashboard(array('periodo' => 'mes'), $usuarioId);
            $cards = isset($dash['cards']) ? $dash['cards'] : array();
        } catch (\Throwable $e) {
            $cards = array();
        }
        $avaliacoes = 0;
        try {
            $pend = (new ConteudoAvaliacaoTextualService())->contarPendentesProfessor(0);
            $avaliacoes = !empty($pend['total']) ? (int) $pend['total'] : 0;
        } catch (\Throwable $e) {
            $avaliacoes = 0;
        }

        return array('pendencias' => array_map(function ($i) {
            return array('quantidade' => $i['quantidade'], 'o_que' => $i['titulo'], 'detalhe' => $i['detalhe'], 'link' => $i['href'], 'urgente' => $i['nivel'] === 'urgente');
        }, $painel->pendencias($permissoes, $cards, $avaliacoes)));
    }

    private function toolBuscarNoManual(array $a)
    {
        $trechos = (new ManualAdminService($this->rbac))->buscar(isset($a['consulta']) ? (string) $a['consulta'] : '', 3);

        return $trechos ? array('trechos' => $trechos) : array('trechos' => array(), 'observacao' => 'Nada encontrado no manual com esses termos.');
    }

    // =================================================================
    // Escrita (propostas)
    // =================================================================

    private function toolProporLancamento(array $a, $usuarioId, $conversaId)
    {
        $situacao = isset($a['situacao']) && $a['situacao'] === 'previsto' ? 'previsto' : 'realizado';
        $data = trim((string) (isset($a['data']) ? $a['data'] : ''));
        $dados = array(
            'tipo' => isset($a['tipo']) && $a['tipo'] === 'receita' ? 'receita' : 'despesa',
            'situacao' => $situacao,
            'valor' => number_format((float) (isset($a['valor']) ? $a['valor'] : 0), 2, ',', ''),
            'data_caixa' => $data,
            'competencia' => isset($a['competencia']) ? trim((string) $a['competencia']) : '',
            'descricao' => trim((string) (isset($a['descricao']) ? $a['descricao'] : '')),
            'conta_id' => isset($a['conta_id']) ? (int) $a['conta_id'] : 0,
            'categoria_id' => isset($a['categoria_id']) ? (int) $a['categoria_id'] : 0,
            'centro_custo_id' => !empty($a['centro_custo_id']) ? (int) $a['centro_custo_id'] : '',
            'favorecido_id' => !empty($a['favorecido_id']) ? (int) $a['favorecido_id'] : '',
            'parcelas' => $situacao === 'previsto' && !empty($a['parcelas']) ? (int) $a['parcelas'] : 1,
            'numero_documento' => isset($a['numero_documento']) ? trim((string) $a['numero_documento']) : '',
        );
        if ((float) (isset($a['valor']) ? $a['valor'] : 0) <= 0) {
            return array('erro' => 'O valor precisa ser maior que zero.');
        }

        $teste = $this->simular(function () use ($dados, $usuarioId) {
            return (new FinanceiroGerencialService())->salvarLancamento($dados, null, $usuarioId);
        });
        if (empty($teste['ok'])) {
            return array('erro' => 'O lançamento não passaria na validação.', 'motivos' => $this->erros($teste));
        }

        $nomes = $this->nomes($dados['conta_id'], $dados['categoria_id'], $dados['centro_custo_id'], $dados['favorecido_id']);
        $resumo = array(
            'titulo' => ($dados['tipo'] === 'despesa' ? 'Despesa' : 'Receita') . ($situacao === 'previsto' ? ' a ' . ($dados['tipo'] === 'despesa' ? 'pagar' : 'receber') : ' realizada'),
            'campos' => array_values(array_filter(array(
                array('Valor', 'R$ ' . number_format((float) $a['valor'], 2, ',', '.') . ($dados['parcelas'] > 1 ? ' em ' . $dados['parcelas'] . ' parcelas' : '')),
                array($situacao === 'previsto' ? 'Vencimento' : 'Data do pagamento', self::dataBr($data)),
                array('Competência', $dados['competencia'] !== '' ? $dados['competencia'] : substr($data, 0, 7)),
                array('Descrição', $dados['descricao']),
                array('Conta', $nomes['conta']),
                array('Categoria', $nomes['categoria']),
                $nomes['centro'] ? array('Centro de custo', $nomes['centro']) : null,
                $nomes['favorecido'] ? array('Favorecido', $nomes['favorecido']) : null,
                $dados['numero_documento'] !== '' ? array('Documento', $dados['numero_documento']) : null,
            ))),
        );

        return $this->criarProposta('lancamento', $dados, $resumo, $usuarioId, $conversaId);
    }

    private function toolProporBaixa(array $a, $usuarioId, $conversaId)
    {
        $id = isset($a['lancamento_id']) ? (int) $a['lancamento_id'] : 0;
        $servico = new ContasPagarReceberService();
        $info = $servico->dadosBaixa($id);
        if ($info === null) {
            return array('erro' => 'Conta prevista não encontrada ou já quitada. Use contas_a_pagar_receber para achar o id.');
        }
        $obrigacao = $info['obrigacao'];
        $dados = array(
            'data_pagamento' => !empty($a['data_pagamento']) ? trim((string) $a['data_pagamento']) : date('Y-m-d'),
            'conta_id' => !empty($a['conta_id']) ? (int) $a['conta_id'] : (int) $obrigacao['conta_id'],
            'valor' => number_format(isset($a['valor']) && (float) $a['valor'] > 0 ? (float) $a['valor'] : (float) $obrigacao['valor'], 2, ',', ''),
            'juros' => number_format(isset($a['juros']) ? (float) $a['juros'] : 0, 2, ',', ''),
            'desconto' => number_format(isset($a['desconto']) ? (float) $a['desconto'] : 0, 2, ',', ''),
        );

        $teste = $this->simular(function () use ($servico, $id, $dados, $usuarioId) {
            return $servico->baixar($id, $dados, null, $usuarioId);
        });
        if (empty($teste['ok'])) {
            return array('erro' => 'A baixa não passaria na validação.', 'motivos' => $this->erros($teste));
        }

        $nomes = $this->nomes($dados['conta_id'], 0, 0, 0);
        $valorNum = (float) str_replace(',', '.', $dados['valor']);
        $resumo = array(
            'titulo' => $obrigacao['tipo'] === 'despesa' ? 'Pagar conta' : 'Receber conta',
            'campos' => array_values(array_filter(array(
                array('Conta prevista', self::mascarar($obrigacao['descricao']) . ' (vence ' . self::dataBr($obrigacao['data_caixa']) . ')'),
                array('Valor', 'R$ ' . number_format($valorNum, 2, ',', '.')),
                (float) str_replace(',', '.', $dados['juros']) > 0 ? array('Juros e multa', 'R$ ' . number_format((float) str_replace(',', '.', $dados['juros']), 2, ',', '.')) : null,
                (float) str_replace(',', '.', $dados['desconto']) > 0 ? array('Desconto', 'R$ ' . number_format((float) str_replace(',', '.', $dados['desconto']), 2, ',', '.')) : null,
                array('Data', self::dataBr($dados['data_pagamento'])),
                array('Conta', $nomes['conta']),
            ))),
        );

        return $this->criarProposta('baixa', array('lancamento_id' => $id) + $dados, $resumo, $usuarioId, $conversaId);
    }

    /** Roda $fn numa transação que é sempre desfeita: valida sem gravar. */
    private function simular(callable $fn)
    {
        $this->pdo->beginTransaction();
        try {
            $r = $fn();
        } catch (\Throwable $e) {
            $r = array('ok' => false, 'errors' => array($e instanceof \DomainException ? $e->getMessage() : 'Erro ao validar.'));
        }
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }

        return is_array($r) ? $r : array('ok' => false);
    }

    private function criarProposta($acao, array $dados, array $resumo, $usuarioId, $conversaId)
    {
        $expira = date('Y-m-d H:i:s', time() + self::VALIDADE_PROPOSTA_MIN * 60);
        $st = $this->pdo->prepare(
            'INSERT INTO assistente_propostas (conversa_id, usuario_id, acao, dados_json, resumo_json, status, expira_em, created_at, updated_at)
             VALUES (:c, :u, :a, :d, :r, "pendente", :e, NOW(), NOW())'
        );
        $st->execute(array(
            'c' => (int) $conversaId, 'u' => (int) $usuarioId, 'a' => $acao,
            'd' => json_encode($dados, JSON_UNESCAPED_UNICODE), 'r' => json_encode($resumo, JSON_UNESCAPED_UNICODE), 'e' => $expira,
        ));

        return array(
            'proposta_id' => (int) $this->pdo->lastInsertId(),
            'resumo' => $resumo,
            'instrucao' => 'NADA FOI GRAVADO. Um cartão com estes dados apareceu para o usuário, com os botões Confirmar e Cancelar. Diga em uma frase o que vai acontecer se ele confirmar. Não diga que foi lançado ou pago.',
        );
    }

    private function nomes($contaId, $categoriaId, $centroId, $favorecidoId)
    {
        $um = function ($sql, $id) {
            if (!$id) {
                return null;
            }
            $st = $this->pdo->prepare($sql);
            $st->execute(array('id' => (int) $id));
            $v = $st->fetchColumn();
            return $v === false ? null : (string) $v;
        };

        return array(
            'conta' => $um('SELECT nome FROM fin_contas WHERE id = :id', $contaId),
            'categoria' => $um('SELECT nome FROM fin_categorias WHERE id = :id', $categoriaId),
            'centro' => $um('SELECT nome FROM fin_centros_custo WHERE id = :id', $centroId),
            'favorecido' => $um('SELECT nome FROM fin_favorecidos WHERE id = :id', $favorecidoId),
        );
    }

    private function erros(array $r)
    {
        if (!empty($r['errors'])) {
            return array_values(array_map('strval', (array) $r['errors']));
        }
        return array(isset($r['message']) ? (string) $r['message'] : 'Dados inválidos.');
    }

    // =================================================================
    // Utilidades
    // =================================================================

    private function periodo(array $a)
    {
        $inicio = isset($a['inicio']) && FinanceiroGerencialService::dataValida($a['inicio']) ? $a['inicio'] : date('Y-m-01');
        $fim = isset($a['fim']) && FinanceiroGerencialService::dataValida($a['fim']) ? $a['fim'] : date('Y-m-d');
        if ($fim < $inicio) {
            list($inicio, $fim) = array($fim, $inicio);
        }

        return array($inicio, $fim);
    }

    private function limite(array $a)
    {
        $n = isset($a['limite']) ? (int) $a['limite'] : self::LIMITE_PADRAO;

        return max(1, min(self::LIMITE_MAXIMO, $n));
    }

    public static function dataBr($data)
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $data, $m) ? $m[3] . '/' . $m[2] . '/' . $m[1] : (string) $data;
    }
}
