<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class FinConta
{
    public function findById($id)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_contas WHERE id = :id AND deleted_at IS NULL LIMIT 1');
        $stmt->execute(array('id' => (int) $id));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** Contas não excluídas; com $somenteAtivas, apenas as não arquivadas. */
    public function all($somenteAtivas = false)
    {
        $sql = 'SELECT * FROM fin_contas WHERE deleted_at IS NULL';
        if ($somenteAtivas) {
            $sql .= ' AND arquivada = 0';
        }
        $sql .= ' ORDER BY arquivada ASC, nome ASC';

        return Database::connection()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data)
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO fin_contas (nome, tipo, banco, agencia, numero, saldo_inicial, data_abertura, arquivada, created_at, updated_at)
             VALUES (:nome, :tipo, :banco, :agencia, :numero, :saldo_inicial, :data_abertura, 0, NOW(), NOW())'
        );
        $stmt->execute($this->payload($data));

        return (int) Database::connection()->lastInsertId();
    }

    public function update($id, array $data)
    {
        $stmt = Database::connection()->prepare(
            'UPDATE fin_contas
             SET nome = :nome, tipo = :tipo, banco = :banco, agencia = :agencia, numero = :numero,
                 saldo_inicial = :saldo_inicial, data_abertura = :data_abertura, updated_at = NOW()
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(array_merge($this->payload($data), array('id' => (int) $id)));
    }

    public function setArquivada($id, $arquivada)
    {
        $stmt = Database::connection()->prepare('UPDATE fin_contas SET arquivada = :a, updated_at = NOW() WHERE id = :id');
        $stmt->execute(array('a' => $arquivada ? 1 : 0, 'id' => (int) $id));
    }

    public function softDelete($id)
    {
        $stmt = Database::connection()->prepare('UPDATE fin_contas SET deleted_at = NOW(), updated_at = NOW() WHERE id = :id');
        $stmt->execute(array('id' => (int) $id));
    }

    /** Lançamentos (inclusive excluídos) que usam a conta como origem ou destino. */
    public function contarLancamentos($id)
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) FROM fin_lancamentos WHERE conta_id = :id OR conta_destino_id = :id2'
        );
        $stmt->execute(array('id' => (int) $id, 'id2' => (int) $id));

        return (int) $stmt->fetchColumn();
    }

    /**
     * Saldo de cada conta: saldo inicial + receitas − despesas − transferências que saem +
     * transferências que entram, só com lançamentos realizados e não excluídos.
     *
     * @return array<int, float> conta_id => saldo
     */
    public function saldos()
    {
        $sql = 'SELECT c.id,
                       c.saldo_inicial
                       + COALESCE((SELECT SUM(CASE WHEN l.tipo = "receita" THEN l.valor ELSE -l.valor END)
                                   FROM fin_lancamentos l
                                   WHERE l.conta_id = c.id AND l.status = "realizado" AND l.deleted_at IS NULL), 0)
                       + COALESCE((SELECT SUM(l2.valor)
                                   FROM fin_lancamentos l2
                                   WHERE l2.conta_destino_id = c.id AND l2.tipo = "transferencia"
                                     AND l2.status = "realizado" AND l2.deleted_at IS NULL), 0) AS saldo
                FROM fin_contas c
                WHERE c.deleted_at IS NULL';

        $saldos = array();
        foreach (Database::connection()->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $saldos[(int) $row['id']] = round((float) $row['saldo'], 2);
        }

        return $saldos;
    }

    private function payload(array $data)
    {
        return array(
            'nome' => $data['nome'],
            'tipo' => $data['tipo'],
            'banco' => isset($data['banco']) && $data['banco'] !== '' ? $data['banco'] : null,
            'agencia' => isset($data['agencia']) && $data['agencia'] !== '' ? $data['agencia'] : null,
            'numero' => isset($data['numero']) && $data['numero'] !== '' ? $data['numero'] : null,
            'saldo_inicial' => isset($data['saldo_inicial']) ? (float) $data['saldo_inicial'] : 0,
            'data_abertura' => !empty($data['data_abertura']) ? $data['data_abertura'] : null,
        );
    }
}
