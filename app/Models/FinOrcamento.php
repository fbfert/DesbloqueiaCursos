<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/** Orçamento mensal por categoria (openspec/changes/financeiro-orcamento). */
class FinOrcamento
{
    /** @return array<int, array<string, float>> categoria_id => [AAAA-MM => valor] */
    public function doAno($ano)
    {
        $stmt = Database::connection()->prepare('SELECT categoria_id, competencia, valor FROM fin_orcamentos WHERE competencia LIKE :a');
        $stmt->execute(array('a' => (int) $ano . '-%'));
        $out = array();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['categoria_id']][$r['competencia']] = (float) $r['valor'];
        }

        return $out;
    }

    /** @return array<int, float> categoria_id => valor */
    public function daCompetencia($competencia)
    {
        $stmt = Database::connection()->prepare('SELECT categoria_id, valor FROM fin_orcamentos WHERE competencia = :c');
        $stmt->execute(array('c' => $competencia));
        $out = array();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int) $r['categoria_id']] = (float) $r['valor'];
        }

        return $out;
    }

    public function gravar($categoriaId, $competencia, $valor, $usuarioId)
    {
        if ($valor <= 0) {
            Database::connection()->prepare('DELETE FROM fin_orcamentos WHERE categoria_id = :c AND competencia = :m')
                ->execute(array('c' => (int) $categoriaId, 'm' => $competencia));

            return;
        }
        Database::connection()->prepare(
            'INSERT INTO fin_orcamentos (categoria_id, competencia, valor, atualizado_por_usuario_id, created_at, updated_at)
             VALUES (:c, :m, :v, :u, NOW(), NOW())
             ON DUPLICATE KEY UPDATE valor = VALUES(valor), atualizado_por_usuario_id = VALUES(atualizado_por_usuario_id), updated_at = NOW()'
        )->execute(array('c' => (int) $categoriaId, 'm' => $competencia, 'v' => round($valor, 2), 'u' => $usuarioId ? (int) $usuarioId : null));
    }

    /** Realizado e previsto por categoria na competência: categoria_id => ['realizado' => x, 'previsto' => y]. */
    public function movimentoDaCompetencia($competencia)
    {
        $stmt = Database::connection()->prepare(
            'SELECT categoria_id, status, SUM(valor) AS total FROM fin_lancamentos
             WHERE deleted_at IS NULL AND competencia = :c AND tipo IN ("receita", "despesa")
               AND status IN ("realizado", "previsto") AND categoria_id IS NOT NULL
             GROUP BY categoria_id, status'
        );
        $stmt->execute(array('c' => $competencia));
        $out = array();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $id = (int) $r['categoria_id'];
            if (!isset($out[$id])) {
                $out[$id] = array('realizado' => 0.0, 'previsto' => 0.0);
            }
            $out[$id][$r['status']] += (float) $r['total'];
        }

        return $out;
    }
}
