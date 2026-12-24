<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;

/**
 * Blocos do painel inicial do admin (/admin/dashboard) que vêm do financeiro
 * gerencial e das pendências de cada área.
 *
 * Cada bloco é montado de forma isolada: se um falhar (tabela ausente, erro
 * de banco), o bloco some e o erro vai para o log, sem derrubar o painel.
 * Quem não tem a permissão da área não recebe o bloco.
 */
class PainelAdminService
{
    /** @var RbacService */
    private $rbac;

    public function __construct(?RbacService $rbac = null)
    {
        $this->rbac = $rbac ?: new RbacService();
    }

    /** Permissões que decidem os blocos. */
    public function permissoes($usuarioId)
    {
        $usuarioId = (int) $usuarioId;
        $super = $usuarioId > 0 && $this->rbac->isSuperAdmin($usuarioId);
        $tem = function (array $chaves) use ($super, $usuarioId) {
            return $super || ($usuarioId > 0 && $this->rbac->userHasAnyPermission($usuarioId, $chaves));
        };

        return array(
            'financeiro' => $tem(array('financeiro.ver', 'financeiro.gerenciar')),
            'pedidos' => $tem(array('pedidos.ver', 'pedidos.gerenciar')),
            'certificados' => $tem(array('certificados.ver', 'certificados.gerenciar')),
            'avaliacoes' => $tem(array('area_curso.gerenciar', 'conteudo.gerenciar', 'academico.ver')),
            'conteudo' => $tem(array('conteudo.ver')),
        );
    }

    /**
     * Indicadores do mês: saldo em caixa, receitas, despesas e resultado
     * (por competência, só realizados) e contas a vencer em 7 dias.
     */
    public function indicadoresFinanceiros()
    {
        return $this->bloco('indicadores', function () {
            $contas = (new FinanceiroGerencialService())->listarContas(true);
            $saldo = 0.0;
            foreach ($contas as $c) {
                $saldo += (float) $c['saldo_atual'];
            }

            $serie = (new RelatorioFinanceiroService())->serieResultado(2);
            $atual = $serie[1];
            $anterior = $serie[0];

            $alertas = (new ContasPagarReceberService())->alertas();

            return array(
                'saldo' => round($saldo, 2),
                'contas' => count($contas),
                'mes' => $atual,
                'mes_anterior' => $anterior,
                'pagar_semana' => $alertas['despesa']['semana'],
                'receber_semana' => $alertas['receita']['semana'],
                'pagar_vencidas' => $alertas['despesa']['vencidas'],
                'receber_vencidas' => $alertas['receita']['vencidas'],
            );
        });
    }

    /** Receitas e despesas realizadas dos últimos $meses meses (competência). */
    public function serieMensal($meses = 12)
    {
        return $this->bloco('serie', function () use ($meses) {
            return (new RelatorioFinanceiroService())->serieResultado($meses);
        });
    }

    /**
     * Pendências que pedem ação, já filtradas por permissão. Só entram as que
     * têm quantidade maior que zero.
     *
     * @param array $cards cards já calculados pelo DashboardService (pedidos, PIX, certificados)
     */
    public function pendencias(array $permissoes, array $cards, $avaliacoesPendentes)
    {
        $porRotulo = array();
        foreach ($cards as $card) {
            if (!empty($card['label'])) {
                $porRotulo[$card['label']] = $card;
            }
        }
        $numero = function ($rotulo) use ($porRotulo) {
            if (!isset($porRotulo[$rotulo])) {
                return 0;
            }
            return (int) preg_replace('/\D/', '', (string) $porRotulo[$rotulo]['value']);
        };

        $itens = array();
        $add = function ($quantidade, $titulo, $detalhe, $href, $nivel = 'aviso') use (&$itens) {
            if ((int) $quantidade > 0) {
                $itens[] = array('quantidade' => (int) $quantidade, 'titulo' => $titulo, 'detalhe' => $detalhe, 'href' => $href, 'nivel' => $nivel);
            }
        };

        if (!empty($permissoes['pedidos'])) {
            $add($numero('Comprovantes em análise'), 'Comprovantes PIX para analisar', 'Pagamentos aguardando sua aprovação.', '/admin/comprovantes-pix', 'urgente');
            $add($numero('Pedidos pendentes'), 'Pedidos pendentes', 'Aguardando pagamento ou conferência.', '/admin/pedidos');
        }
        if (!empty($permissoes['avaliacoes'])) {
            $add($avaliacoesPendentes, 'Avaliações para corrigir', 'Respostas textuais de alunos esperando nota.', '/admin/area-curso/conteudo/avaliacoes/pendentes');
        }
        if (!empty($permissoes['certificados'])) {
            $add($numero('Certificados aptos para emissão'), 'Certificados para emitir', 'Alunos aptos ainda sem certificado.', '/admin/certificados/emissao-manual?aptidao=aptos&certificado=sem_certificado');
        }

        if (!empty($permissoes['financeiro'])) {
            $fin = $this->bloco('pendencias_financeiro', function () {
                $alertas = (new ContasPagarReceberService())->alertas();
                $pdo = Database::connection();
                $conciliar = (int) $pdo->query('SELECT COUNT(*) FROM fin_extrato_linhas WHERE status = "pendente"')->fetchColumn();

                return array(
                    'pagar_vencidas' => $alertas['despesa']['vencidas'],
                    'receber_vencidas' => $alertas['receita']['vencidas'],
                    'sem_lancamento' => (new LancamentoAutomaticoService())->contarPedidosPendentes(),
                    'orcamento' => (new OrcamentoService())->estouradosNoMes(date('Y-m')),
                    'conciliar' => $conciliar,
                );
            });
            if ($fin !== null) {
                $brl = function ($v) { return 'R$ ' . number_format((float) $v, 2, ',', '.'); };
                $add($fin['pagar_vencidas']['quantidade'], 'Contas a pagar vencidas', $brl($fin['pagar_vencidas']['total']) . ' em atraso.', '/admin/financeiro/agenda?tipo=despesa&situacao=vencidas', 'urgente');
                $add($fin['receber_vencidas']['quantidade'], 'Contas a receber vencidas', $brl($fin['receber_vencidas']['total']) . ' que ainda não entraram.', '/admin/financeiro/agenda?tipo=receita&situacao=vencidas');
                $add(isset($fin['sem_lancamento']['quantidade']) ? $fin['sem_lancamento']['quantidade'] : 0, 'Vendas sem lançamento', 'Pedidos confirmados que ainda não entraram no financeiro.', '/admin/financeiro/importar-vendas?modo=pendentes');
                $add($fin['orcamento'], 'Categorias acima do orçamento', 'Gastos do mês passaram do previsto.', '/admin/financeiro/orcamento');
                $add($fin['conciliar'], 'Linhas de extrato para conciliar', 'Movimentos do banco ainda sem lançamento correspondente.', '/admin/financeiro/conciliacao');
            }
        }

        usort($itens, function ($a, $b) {
            $peso = array('urgente' => 0, 'aviso' => 1);
            return $peso[$a['nivel']] - $peso[$b['nivel']];
        });

        return $itens;
    }

    /**
     * Pendências urgentes para o sino do topo do backoffice.
     *
     * Fica 5 minutos em cache na sessão, para o sino não refazer as consultas
     * do painel a cada tela aberta.
     *
     * @return array{total: int, itens: array}
     */
    public function resumoUrgente($usuarioId)
    {
        $usuarioId = (int) $usuarioId;
        $chave = 'bo_pendencias_' . $usuarioId;
        $guardado = isset($_SESSION[$chave]) ? $_SESSION[$chave] : null;
        if (is_array($guardado) && isset($guardado['em'], $guardado['dados']) && time() - (int) $guardado['em'] <= 300) {
            return $guardado['dados'];
        }

        $itens = array();
        $total = 0;
        foreach ($this->calcularPendencias($usuarioId) as $item) {
            if ($item['nivel'] !== 'urgente') {
                continue;
            }
            $itens[] = array('quantidade' => (int) $item['quantidade'], 'titulo' => (string) $item['titulo'], 'href' => (string) $item['href']);
            $total += (int) $item['quantidade'];
        }

        $dados = array('total' => $total, 'itens' => $itens);
        $_SESSION[$chave] = array('em' => time(), 'dados' => $dados);

        return $dados;
    }

    /** Pendências do painel sem os cálculos pesados que só o painel usa. */
    protected function calcularPendencias($usuarioId)
    {
        $permissoes = $this->permissoes($usuarioId);
        $cards = array();
        if (!empty($permissoes['pedidos'])) {
            $cards[] = array('label' => 'Comprovantes em análise', 'value' => (new DashboardService())->contarPixEmAnalise());
        }

        return $this->pendencias($permissoes, $cards, 0);
    }

    private function bloco($nome, callable $fn)
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            Logger::error('admin.painel.bloco_falhou', array('bloco' => $nome, 'message' => $e->getMessage()));
            return null;
        }
    }
}
