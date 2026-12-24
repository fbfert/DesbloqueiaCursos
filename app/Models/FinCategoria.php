<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class FinCategoria
{
    public function findById($id)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_categorias WHERE id = :id LIMIT 1');
        $stmt->execute(array('id' => (int) $id));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function findByChaveSistema($chave)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_categorias WHERE chave_sistema = :c LIMIT 1');
        $stmt->execute(array('c' => (string) $chave));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** Todas as categorias, pais antes dos filhos, com o nome do pai. */
    public function all($somenteAtivas = false)
    {
        $sql = 'SELECT c.*, p.nome AS parent_nome,
                       COALESCE(p.ordem, c.ordem) AS ordem_grupo,
                       CASE WHEN c.parent_id IS NULL THEN 0 ELSE 1 END AS nivel
                FROM fin_categorias c
                LEFT JOIN fin_categorias p ON p.id = c.parent_id';
        if ($somenteAtivas) {
            $sql .= ' WHERE c.ativa = 1 AND (p.id IS NULL OR p.ativa = 1)';
        }
        $sql .= ' ORDER BY c.tipo DESC, ordem_grupo ASC, COALESCE(c.parent_id, c.id) ASC, nivel ASC, c.ordem ASC, c.nome ASC';

        return Database::connection()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data)
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO fin_categorias (parent_id, nome, tipo, grupo_dre, codigo_contabil, ativa, ordem, created_at, updated_at)
             VALUES (:parent_id, :nome, :tipo, :grupo_dre, :codigo_contabil, :ativa, :ordem, NOW(), NOW())'
        );
        $stmt->execute($this->payload($data));

        return (int) Database::connection()->lastInsertId();
    }

    public function update($id, array $data)
    {
        $stmt = Database::connection()->prepare(
            'UPDATE fin_categorias
             SET parent_id = :parent_id, nome = :nome, tipo = :tipo, grupo_dre = :grupo_dre,
                 codigo_contabil = :codigo_contabil, ativa = :ativa, ordem = :ordem, updated_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute(array_merge($this->payload($data), array('id' => (int) $id)));
    }

    public function contarFilhos($id)
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM fin_categorias WHERE parent_id = :id');
        $stmt->execute(array('id' => (int) $id));

        return (int) $stmt->fetchColumn();
    }

    public function contarLancamentos($id)
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM fin_lancamentos WHERE categoria_id = :id');
        $stmt->execute(array('id' => (int) $id));

        return (int) $stmt->fetchColumn();
    }

    public function delete($id)
    {
        $stmt = Database::connection()->prepare('DELETE FROM fin_categorias WHERE id = :id AND chave_sistema IS NULL');
        $stmt->execute(array('id' => (int) $id));
    }

    private function payload(array $data)
    {
        return array(
            'parent_id' => !empty($data['parent_id']) ? (int) $data['parent_id'] : null,
            'nome' => $data['nome'],
            'tipo' => $data['tipo'],
            'grupo_dre' => $data['grupo_dre'],
            'codigo_contabil' => isset($data['codigo_contabil']) && $data['codigo_contabil'] !== '' ? $data['codigo_contabil'] : null,
            'ativa' => !empty($data['ativa']) ? 1 : 0,
            'ordem' => isset($data['ordem']) ? (int) $data['ordem'] : 0,
        );
    }
}
