<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/** Fornecedores, prestadores e clientes avulsos do financeiro gerencial (migration 086). */
class FinFavorecido
{
    const COLUNAS = array(
        'tipo_pessoa', 'nome', 'nome_fantasia', 'documento', 'email', 'telefone', 'chave_pix_tipo',
        'chave_pix', 'banco', 'agencia', 'conta', 'categoria_padrao_id', 'observacoes', 'ativo',
    );

    public function findById($id)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_favorecidos WHERE id = :id AND deleted_at IS NULL LIMIT 1');
        $stmt->execute(array('id' => (int) $id));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function findByDocumento($documento)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_favorecidos WHERE documento = :d AND deleted_at IS NULL LIMIT 1');
        $stmt->execute(array('d' => (string) $documento));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** Lista com o nome da categoria padrão; $busca procura em nome, nome fantasia e documento. */
    public function all($somenteAtivos = false, $busca = '')
    {
        $where = array('f.deleted_at IS NULL');
        $params = array();
        if ($somenteAtivos) {
            $where[] = 'f.ativo = 1';
        }
        $busca = trim((string) $busca);
        if ($busca !== '') {
            $where[] = '(f.nome LIKE :b1 OR f.nome_fantasia LIKE :b2 OR f.documento LIKE :b3)';
            $like = '%' . str_replace(array('%', '_'), array('\\%', '\\_'), $busca) . '%';
            $params['b1'] = $like;
            $params['b2'] = $like;
            $digitos = preg_replace('/\D+/', '', $busca);
            $params['b3'] = $digitos !== '' ? '%' . $digitos . '%' : $like;
        }

        $stmt = Database::connection()->prepare(
            'SELECT f.*, c.nome AS categoria_padrao_nome, c.tipo AS categoria_padrao_tipo
             FROM fin_favorecidos f
             LEFT JOIN fin_categorias c ON c.id = f.categoria_padrao_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY f.nome ASC'
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data)
    {
        $valores = array();
        foreach (self::COLUNAS as $coluna) {
            $valores[$coluna] = array_key_exists($coluna, $data) ? $data[$coluna] : null;
        }
        $valores['ativo'] = !empty($valores['ativo']) ? 1 : 0;
        $valores['tipo_pessoa'] = $valores['tipo_pessoa'] ?: 'pj';

        $stmt = Database::connection()->prepare(
            'INSERT INTO fin_favorecidos (' . implode(', ', self::COLUNAS) . ', created_at, updated_at)
             VALUES (:' . implode(', :', self::COLUNAS) . ', NOW(), NOW())'
        );
        $stmt->execute($valores);

        return (int) Database::connection()->lastInsertId();
    }

    public function update($id, array $data)
    {
        $sets = array();
        $params = array('id' => (int) $id);
        foreach (self::COLUNAS as $coluna) {
            if (array_key_exists($coluna, $data)) {
                $sets[] = $coluna . ' = :' . $coluna;
                $params[$coluna] = $data[$coluna];
            }
        }
        if (!$sets) {
            return;
        }
        $stmt = Database::connection()->prepare(
            'UPDATE fin_favorecidos SET ' . implode(', ', $sets) . ', updated_at = NOW() WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($params);
    }

    /** Exclusão lógica. O documento é liberado para um novo cadastro (o snapshot fica na lixeira). */
    public function softDelete($id)
    {
        $stmt = Database::connection()->prepare('UPDATE fin_favorecidos SET documento = NULL, deleted_at = NOW(), updated_at = NOW() WHERE id = :id');
        $stmt->execute(array('id' => (int) $id));
    }

    public function contarLancamentos($id)
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM fin_lancamentos WHERE favorecido_id = :id AND deleted_at IS NULL');
        $stmt->execute(array('id' => (int) $id));

        return (int) $stmt->fetchColumn();
    }

    /** [favorecido_id => ['pago' => x, 'recebido' => y]] dos lançamentos realizados nos últimos 12 meses. */
    public function totaisUltimos12Meses()
    {
        $stmt = Database::connection()->prepare(
            'SELECT favorecido_id, tipo, SUM(valor) AS total
             FROM fin_lancamentos
             WHERE favorecido_id IS NOT NULL AND deleted_at IS NULL AND status = "realizado"
               AND tipo IN ("receita", "despesa") AND data_caixa >= :desde
             GROUP BY favorecido_id, tipo'
        );
        $stmt->execute(array('desde' => date('Y-m-d', strtotime('-12 months'))));
        $totais = array();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $id = (int) $row['favorecido_id'];
            if (!isset($totais[$id])) {
                $totais[$id] = array('pago' => 0.0, 'recebido' => 0.0);
            }
            $totais[$id][$row['tipo'] === 'despesa' ? 'pago' : 'recebido'] = round((float) $row['total'], 2);
        }

        return $totais;
    }
}
