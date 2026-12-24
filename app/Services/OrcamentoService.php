<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\FinCategoria;
use App\Models\FinOrcamento;

/**
 * Orçamento mensal por categoria (openspec/changes/financeiro-orcamento).
 * D2 salvar o ano numa transação; D3 realizado/previsto com subcategorias somadas no pai;
 * D4 avisos no painel e ao salvar uma despesa (nunca bloqueia).
 */
class OrcamentoService
{
    const ATENCAO = 80.0;
    const MAX_VALOR = 10000000.0;

    const SITUACOES = array(
        'dentro' => array('Dentro do orçamento', '✓'),
        'atencao' => array('Atenção', '!'),
        'estourado' => array('Estourado', '✕'),
        'meta_atingida' => array('Meta atingida', '✓'),
        'abaixo_meta' => array('Abaixo da meta', '…'),
    );

    private $model;

    public function __construct()
    {
        $this->model = new FinOrcamento();
    }

    /** Grade do ano: categorias (ativas + as que têm orçamento no ano) com os 12 valores. */
    public function grade($ano)
    {
        $ano = $this->anoValido($ano) ? (int) $ano : (int) date('Y');
        $valores = $this->model->doAno($ano);
        $linhas = array();
        foreach ((new FinCategoria())->all(false) as $c) {
            $id = (int) $c['id'];
            if (empty($c['ativa']) && empty($valores[$id])) {
                continue;
            }
            $meses = array();
            for ($m = 1; $m <= 12; $m++) {
                $comp = sprintf('%04d-%02d', $ano, $m);
                $meses[$m] = isset($valores[$id][$comp]) ? $valores[$id][$comp] : null;
            }
            $linhas[] = array(
                'id' => $id,
                'nome' => $c['parent_nome'] ? $c['parent_nome'] . ' › ' . $c['nome'] : $c['nome'],
                'tipo' => $c['tipo'],
                'ativa' => !empty($c['ativa']),
                'meses' => $meses,
                'total' => round(array_sum(array_filter($meses)), 2),
            );
        }

        return array('ano' => $ano, 'linhas' => $linhas);
    }

    /** @param array $valores categoria_id => [mes(1..12) => "1.234,56"] */
    public function salvarAno($ano, array $valores, $actorUserId = null, $ipAddress = null, $userAgent = null)
    {
        if (!$this->anoValido($ano)) {
            return array('ok' => false, 'errors' => array('Ano inválido.'));
        }
        $ano = (int) $ano;
        $categorias = array();
        foreach ((new FinCategoria())->all(false) as $c) {
            $categorias[(int) $c['id']] = $c['parent_nome'] ? $c['parent_nome'] . ' › ' . $c['nome'] : $c['nome'];
        }

        $gravar = array();
        $erros = array();
        foreach ($valores as $categoriaId => $meses) {
            $categoriaId = (int) $categoriaId;
            if (!isset($categorias[$categoriaId]) || !is_array($meses)) {
                continue;
            }
            foreach ($meses as $mes => $bruto) {
                $mes = (int) $mes;
                if ($mes < 1 || $mes > 12) {
                    continue;
                }
                $valor = self::numero($bruto);
                if ($valor === null || $valor < 0 || $valor > self::MAX_VALOR) {
                    $erros[$categoriaId] = 'Valor inválido em "' . $categorias[$categoriaId] . '": use números entre 0 e 10.000.000,00.';
                    continue;
                }
                $gravar[] = array($categoriaId, sprintf('%04d-%02d', $ano, $mes), $valor);
            }
        }
        if (!empty($erros)) {
            return array('ok' => false, 'errors' => array_values($erros));
        }

        $pdo = Database::connection();
        $propria = !$pdo->inTransaction();
        if ($propria) {
            $pdo->beginTransaction();
        }
        try {
            foreach ($gravar as $g) {
                $this->model->gravar($g[0], $g[1], $g[2], $actorUserId);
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
        (new AuditService())->record('financeiro.orcamento.salvo', 'fin_orcamento', null, array('ano' => $ano, 'valores' => count($gravar)), $actorUserId, $ipAddress, $userAgent);

        return array('ok' => true);
    }

    /** Acompanhamento da competência: só categorias orçadas. */
    public function acompanhamento($competencia)
    {
        $competencia = FinanceiroGerencialService::competenciaValida($competencia) ? $competencia : date('Y-m');
        $orcado = $this->model->daCompetencia($competencia);
        $linhas = array();
        $totais = array('despesa' => array('orcado' => 0.0, 'realizado' => 0.0, 'previsto' => 0.0), 'receita' => array('orcado' => 0.0, 'realizado' => 0.0, 'previsto' => 0.0));
        if (!empty($orcado)) {
            $categorias = $this->categoriasIndexadas();
            $movimento = $this->movimentoComPais($competencia, $categorias);
            foreach ($orcado as $id => $valor) {
                if (!isset($categorias[$id])) {
                    continue;
                }
                $c = $categorias[$id];
                $mov = isset($movimento[$id]) ? $movimento[$id] : array('realizado' => 0.0, 'previsto' => 0.0);
                $linha = self::avaliar($c['tipo'], $valor, $mov['realizado'], $mov['previsto']);
                $linha += array('id' => $id, 'nome' => $c['nome_completo'], 'tipo' => $c['tipo'], 'ordem' => $c['ordem_lista']);
                $linhas[] = $linha;
                if (empty($c['parent_id']) || !isset($orcado[(int) $c['parent_id']])) {
                    // Evita contar duas vezes filho e pai orçados nos totais.
                    $totais[$c['tipo']]['orcado'] += $valor;
                    $totais[$c['tipo']]['realizado'] += $mov['realizado'];
                    $totais[$c['tipo']]['previsto'] += $mov['previsto'];
                }
            }
            usort($linhas, function ($a, $b) { return $a['ordem'] <=> $b['ordem']; });
        }

        return array(
            'competencia' => $competencia,
            'anterior' => date('Y-m', strtotime($competencia . '-01 -1 month')),
            'seguinte' => date('Y-m', strtotime($competencia . '-01 +1 month')),
            'linhas' => $linhas,
            'totais' => $totais,
        );
    }

    /** Regra pura da situação (D3). */
    public static function avaliar($tipo, $orcado, $realizado, $previsto)
    {
        $orcado = round((float) $orcado, 2);
        $realizado = round((float) $realizado, 2);
        $previsto = round((float) $previsto, 2);
        $percentual = $orcado > 0 ? round($realizado / $orcado * 100, 1) : 0.0;
        if ($tipo === 'receita') {
            $situacao = $percentual >= 100 ? 'meta_atingida' : 'abaixo_meta';
        } else {
            $situacao = $percentual > 100 ? 'estourado' : ($percentual >= self::ATENCAO ? 'atencao' : 'dentro');
        }

        return array(
            'orcado' => $orcado,
            'realizado' => $realizado,
            'previsto' => $previsto,
            'comprometido' => round($realizado + $previsto, 2),
            'percentual' => $percentual,
            'situacao' => $situacao,
            'pode_estourar' => $tipo === 'despesa' && $situacao !== 'estourado' && $realizado + $previsto > $orcado,
        );
    }

    public function estouradosNoMes($competencia)
    {
        $n = 0;
        foreach ($this->acompanhamento($competencia)['linhas'] as $l) {
            if ($l['situacao'] === 'estourado') {
                $n++;
            }
        }

        return $n;
    }

    /** Mensagem de aviso (ou '') para uma despesa salva na categoria/competência. Nunca lança. */
    public function avisoDeEstouro($categoriaId, $competencia)
    {
        try {
            $orcado = $this->model->daCompetencia($competencia);
            if (empty($orcado)) {
                return '';
            }
            $categorias = $this->categoriasIndexadas();
            $categoriaId = (int) $categoriaId;
            if (!isset($categorias[$categoriaId]) || $categorias[$categoriaId]['tipo'] !== 'despesa') {
                return '';
            }
            $movimento = $this->movimentoComPais($competencia, $categorias);
            $avisos = array();
            foreach (array($categoriaId, (int) $categorias[$categoriaId]['parent_id']) as $id) {
                if ($id <= 0 || !isset($orcado[$id])) {
                    continue;
                }
                $mov = isset($movimento[$id]) ? $movimento[$id] : array('realizado' => 0.0, 'previsto' => 0.0);
                $usado = round($mov['realizado'] + $mov['previsto'], 2);
                if ($usado > $orcado[$id]) {
                    $avisos[] = 'Atenção: a categoria "' . $categorias[$id]['nome_completo'] . '" passou do orçamento de '
                        . substr($competencia, 5, 2) . '/' . substr($competencia, 0, 4) . ' (R$ ' . number_format($usado, 2, ',', '.')
                        . ' de R$ ' . number_format($orcado[$id], 2, ',', '.') . ', somando o realizado e o previsto).';
                }
            }

            return implode(' ', $avisos);
        } catch (\Throwable $e) {
            Logger::error('financeiro.orcamento.aviso_falha', array('message' => $e->getMessage()));

            return '';
        }
    }

    // ------------------------------------------------------------------

    private function categoriasIndexadas()
    {
        $out = array();
        foreach ((new FinCategoria())->all(false) as $i => $c) {
            $c['nome_completo'] = $c['parent_nome'] ? $c['parent_nome'] . ' › ' . $c['nome'] : $c['nome'];
            $c['ordem_lista'] = $i;
            $out[(int) $c['id']] = $c;
        }

        return $out;
    }

    /** Movimento por categoria com o das filhas somado no pai. */
    private function movimentoComPais($competencia, array $categorias)
    {
        $mov = $this->model->movimentoDaCompetencia($competencia);
        $com = $mov;
        foreach ($mov as $id => $v) {
            $pai = isset($categorias[$id]) ? (int) $categorias[$id]['parent_id'] : 0;
            if ($pai > 0) {
                if (!isset($com[$pai])) {
                    $com[$pai] = array('realizado' => 0.0, 'previsto' => 0.0);
                }
                $com[$pai]['realizado'] += $v['realizado'];
                $com[$pai]['previsto'] += $v['previsto'];
            }
        }

        return $com;
    }

    private function anoValido($ano)
    {
        return is_numeric($ano) && (int) $ano >= 2000 && (int) $ano <= 2100;
    }

    /** "1.234,56" | "1234.56" | "" → float; null se inválido. Vazio = 0 (remove). */
    private static function numero($v)
    {
        $v = trim((string) $v);
        if ($v === '') {
            return 0.0;
        }
        $v = str_replace(array('R$', ' '), '', $v);
        if (strpos($v, ',') !== false) {
            $v = str_replace(array('.', ','), array('', '.'), $v);
        }

        return is_numeric($v) ? (float) $v : null;
    }
}
