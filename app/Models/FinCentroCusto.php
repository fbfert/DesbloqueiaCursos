<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class FinCentroCusto
{
    public function findById($id)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_centros_custo WHERE id = :id LIMIT 1');
        $stmt->execute(array('id' => (int) $id));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function all($somenteAtivos = false)
    {
        $sql = 'SELECT * FROM fin_centros_custo';
        if ($somenteAtivos) {
            $sql .= ' WHERE ativo = 1';
        }
        $sql .= ' ORDER BY ativo DESC, nome ASC';

        return Database::connection()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data)
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO fin_centros_custo (nome, ativo, created_at, updated_at) VALUES (:nome, :ativo, NOW(), NOW())'
        );
        $stmt->execute(array('nome' => $data['nome'], 'ativo' => !empty($data['ativo']) ? 1 : 0));

        return (int) Database::connection()->lastInsertId();
    }

    public function update($id, array $data)
    {
        $stmt = Database::connection()->prepare(
            'UPDATE fin_centros_custo SET nome = :nome, ativo = :ativo, updated_at = NOW() WHERE id = :id'
        );
        $stmt->execute(array('nome' => $data['nome'], 'ativo' => !empty($data['ativo']) ? 1 : 0, 'id' => (int) $id));
    }
}
