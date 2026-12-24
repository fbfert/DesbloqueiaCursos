<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Consultas agregadas dos relatórios gerenciais (openspec/changes/financeiro-relatorios, D1).
 * Só leem; MySQL 5.7 (GROUP BY simples, sem window functions).
 */
class FinRelatorio
{
    /** Soma por competência e categoria dos realizados (sem transferências) entre duas competências. */
    public function dre($inicio, $fim)
    {
        $stmt = Database::connection()->prepare(
            'SELECT l.competencia, l.tipo, cat.id AS categoria_id, cat.nome AS categoria_nome, cat.grupo_dre,
                    cat.codigo_contabil, cat.ordem, pai.nome AS pai_nome, SUM(l.valor) AS total
             FROM fin_lancamentos l
             INNER JOIN fin_categorias cat ON cat.id = l.categoria_id
             LEFT JOIN fin_categorias pai ON pai.id = cat.parent_id
             WHERE l.deleted_at IS NULL AND l.status = "realizado" AND l.tipo IN ("receita", "despesa")
               AND l.competencia BETWEEN :ini AND :fim
             GROUP BY l.competencia, l.tipo, cat.id, cat.nome, cat.grupo_dre, cat.codigo_contabil, cat.ordem, pai.nome'
        );
        $stmt->execute(array('ini' => $inicio, 'fim' => $fim));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Saldo de todas as contas (saldo inicial + realizados) antes de $data (AAAA-MM-DD).
     * Transferência é neutra no total da empresa.
     */
    public function saldoAntes($data)
    {
        $pdo = Database::connection();
        $inicial = (float) $pdo->query('SELECT COALESCE(SUM(saldo_inicial), 0) FROM fin_contas WHERE deleted_at IS NULL')->fetchColumn();
        $stmt = $pdo->prepare(
            'SELECT COALESCE(SUM(CASE WHEN l.tipo = "receita" THEN l.valor WHEN l.tipo = "despesa" THEN -l.valor ELSE 0 END), 0)
             FROM fin_lancamentos l
             INNER JOIN fin_contas c ON c.id = l.conta_id AND c.deleted_at IS NULL
             WHERE l.deleted_at IS NULL AND l.status = "realizado" AND l.data_caixa < :data'
        );
        $stmt->execute(array('data' => $data));

        return round($inicial + (float) $stmt->fetchColumn(), 2);
    }

    /** Realizado por mês de caixa e tipo, entre duas datas. */
    public function realizadoPorMes($dataInicio, $dataFim)
    {
        $stmt = Database::connection()->prepare(
            'SELECT DATE_FORMAT(l.data_caixa, "%Y-%m") AS mes, l.tipo, SUM(l.valor) AS total
             FROM fin_lancamentos l
             INNER JOIN fin_contas c ON c.id = l.conta_id AND c.deleted_at IS NULL
             WHERE l.deleted_at IS NULL AND l.status = "realizado" AND l.tipo IN ("receita", "despesa")
               AND l.data_caixa BETWEEN :ini AND :fim
             GROUP BY DATE_FORMAT(l.data_caixa, "%Y-%m"), l.tipo'
        );
        $stmt->execute(array('ini' => $dataInicio, 'fim' => $dataFim));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Previsto em aberto por mês de vencimento e tipo, até $dataFim (inclui os vencidos antigos). */
    public function previstoPorMes($dataFim)
    {
        $stmt = Database::connection()->prepare(
            'SELECT DATE_FORMAT(l.data_caixa, "%Y-%m") AS mes, l.tipo, SUM(l.valor) AS total
             FROM fin_lancamentos l
             WHERE l.deleted_at IS NULL AND l.status = "previsto" AND l.tipo IN ("receita", "despesa")
               AND l.data_caixa <= :fim
             GROUP BY DATE_FORMAT(l.data_caixa, "%Y-%m"), l.tipo'
        );
        $stmt->execute(array('fim' => $dataFim));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Realizado por curso, turma e tipo, por competência. */
    public function porCurso($inicio, $fim)
    {
        $stmt = Database::connection()->prepare(
            'SELECT l.curso_evento_id, ce.nome AS curso_nome, l.turma_id, t.nome AS turma_nome, l.tipo, SUM(l.valor) AS total
             FROM fin_lancamentos l
             LEFT JOIN cursos_eventos ce ON ce.id = l.curso_evento_id
             LEFT JOIN turmas t ON t.id = l.turma_id
             WHERE l.deleted_at IS NULL AND l.status = "realizado" AND l.tipo IN ("receita", "despesa")
               AND l.competencia BETWEEN :ini AND :fim
             GROUP BY l.curso_evento_id, ce.nome, l.turma_id, t.nome, l.tipo'
        );
        $stmt->execute(array('ini' => $inicio, 'fim' => $fim));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Realizado por centro de custo e tipo, por competência. */
    public function porCentro($inicio, $fim)
    {
        $stmt = Database::connection()->prepare(
            'SELECT l.centro_custo_id, cc.nome AS centro_nome, l.tipo, SUM(l.valor) AS total
             FROM fin_lancamentos l
             LEFT JOIN fin_centros_custo cc ON cc.id = l.centro_custo_id
             WHERE l.deleted_at IS NULL AND l.status = "realizado" AND l.tipo IN ("receita", "despesa")
               AND l.competencia BETWEEN :ini AND :fim
             GROUP BY l.centro_custo_id, cc.nome, l.tipo'
        );
        $stmt->execute(array('ini' => $inicio, 'fim' => $fim));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
