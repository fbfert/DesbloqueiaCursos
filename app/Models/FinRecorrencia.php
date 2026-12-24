<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/** Despesas e receitas mensais recorrentes (migration 087). */
class FinRecorrencia
{
    const COLUNAS = array(
        'tipo', 'descricao', 'valor', 'conta_id', 'categoria_id', 'centro_custo_id', 'favorecido_id',
        'dia_vencimento', 'inicio', 'fim', 'ativa', 'criado_por_usuario_id',
    );

    public function findById($id)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_recorrencias WHERE id = :id AND deleted_at IS NULL LIMIT 1');
        $stmt->execute(array('id' => (int) $id));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function all($somenteAtivas = false)
    {
        $stmt = Database::connection()->query(
            'SELECT r.*, c.nome AS conta_nome, cat.nome AS categoria_nome, fav.nome AS favorecido_nome,
                    (SELECT COUNT(*) FROM fin_lancamentos l WHERE l.recorrencia_id = r.id AND l.deleted_at IS NULL AND l.status = "previsto") AS abertas
             FROM fin_recorrencias r
             INNER JOIN fin_contas c ON c.id = r.conta_id
             LEFT JOIN fin_categorias cat ON cat.id = r.categoria_id
             LEFT JOIN fin_favorecidos fav ON fav.id = r.favorecido_id
             WHERE r.deleted_at IS NULL' . ($somenteAtivas ? ' AND r.ativa = 1' : '') . '
             ORDER BY r.ativa DESC, r.tipo ASC, r.descricao ASC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data)
    {
        $valores = array();
        foreach (self::COLUNAS as $coluna) {
            $valores[$coluna] = array_key_exists($coluna, $data) ? $data[$coluna] : null;
        }
        $valores['ativa'] = !empty($valores['ativa']) ? 1 : 0;
        $stmt = Database::connection()->prepare(
            'INSERT INTO fin_recorrencias (' . implode(', ', self::COLUNAS) . ', created_at, updated_at)
             VALUES (:' . implode(', :', self::COLUNAS) . ', NOW(), NOW())'
        );
        $stmt->execute($valores);

        return (int) Database::connection()->lastInsertId();
    }

    public function update($id, array $data)
    {
        $sets = array();
        $params = array('id' => (int) $id);
        foreach (array_merge(self::COLUNAS, array('ultima_gerada')) as $coluna) {
            if ($coluna !== 'criado_por_usuario_id' && array_key_exists($coluna, $data)) {
                $sets[] = $coluna . ' = :' . $coluna;
                $params[$coluna] = $data[$coluna];
            }
        }
        if (!$sets) {
            return;
        }
        $stmt = Database::connection()->prepare('UPDATE fin_recorrencias SET ' . implode(', ', $sets) . ', updated_at = NOW() WHERE id = :id');
        $stmt->execute($params);
    }

    public function softDelete($id)
    {
        $stmt = Database::connection()->prepare('UPDATE fin_recorrencias SET ativa = 0, deleted_at = NOW(), updated_at = NOW() WHERE id = :id');
        $stmt->execute(array('id' => (int) $id));
    }
}
