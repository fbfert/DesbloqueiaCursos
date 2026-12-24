<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/** Ajustes de repasse por reembolso (openspec/changes/financeiro-estornos-repasse). */
class FinAjusteRepasse
{
    public function findById($id)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_ajustes_repasse WHERE id = :id');
        $stmt->execute(array('id' => (int) $id));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function existeChave($chave)
    {
        $stmt = Database::connection()->prepare('SELECT id FROM fin_ajustes_repasse WHERE chave = :chave');
        $stmt->execute(array('chave' => $chave));

        return (bool) $stmt->fetchColumn();
    }

    /** Soma dos ajustes (não dispensados) já criados para um participante de rateio. */
    public function somaDoParticipante($participanteId)
    {
        $stmt = Database::connection()->prepare(
            'SELECT COALESCE(SUM(valor), 0) FROM fin_ajustes_repasse
             WHERE curso_rateio_participante_id = :p AND ajuste_origem_id IS NULL AND status <> "dispensado"'
        );
        $stmt->execute(array('p' => (int) $participanteId));

        return (float) $stmt->fetchColumn();
    }

    public function create(array $d)
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO fin_ajustes_repasse
             (usuario_id, pedido_id, pedido_item_id, apuracao_origem_id, curso_rateio_participante_id, competencia_origem,
              motivo, descricao, valor, status, ajuste_origem_id, chave, created_at, updated_at)
             VALUES (:usuario_id, :pedido_id, :pedido_item_id, :apuracao_origem_id, :curso_rateio_participante_id, :competencia_origem,
              :motivo, :descricao, :valor, "pendente", :ajuste_origem_id, :chave, NOW(), NOW())'
        );
        $stmt->execute(array(
            'usuario_id' => (int) $d['usuario_id'],
            'pedido_id' => isset($d['pedido_id']) ? $d['pedido_id'] : null,
            'pedido_item_id' => isset($d['pedido_item_id']) ? $d['pedido_item_id'] : null,
            'apuracao_origem_id' => isset($d['apuracao_origem_id']) ? $d['apuracao_origem_id'] : null,
            'curso_rateio_participante_id' => isset($d['curso_rateio_participante_id']) ? $d['curso_rateio_participante_id'] : null,
            'competencia_origem' => isset($d['competencia_origem']) ? $d['competencia_origem'] : null,
            'motivo' => isset($d['motivo']) ? $d['motivo'] : 'reembolso',
            'descricao' => isset($d['descricao']) ? $d['descricao'] : null,
            'valor' => round((float) $d['valor'], 2),
            'ajuste_origem_id' => isset($d['ajuste_origem_id']) ? $d['ajuste_origem_id'] : null,
            'chave' => $d['chave'],
        ));

        return (int) Database::connection()->lastInsertId();
    }

    /** Pendentes de um professor, mais antigos primeiro, travados para a transação corrente. */
    public function pendentesParaDesconto($usuarioId)
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM fin_ajustes_repasse WHERE usuario_id = :u AND status = "pendente"
             ORDER BY created_at ASC, id ASC FOR UPDATE'
        );
        $stmt->execute(array('u' => (int) $usuarioId));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function marcarDescontado($id, $repasseId, $valorDescontado)
    {
        $stmt = Database::connection()->prepare(
            'UPDATE fin_ajustes_repasse SET status = "descontado", repasse_id = :r, valor_descontado = :v,
                    descontado_em = NOW(), updated_at = NOW()
             WHERE id = :id AND status = "pendente"'
        );
        $stmt->execute(array('id' => (int) $id, 'r' => (int) $repasseId, 'v' => round((float) $valorDescontado, 2)));

        return $stmt->rowCount() === 1;
    }

    public function marcarDispensado($id, $justificativa, $usuarioId)
    {
        $stmt = Database::connection()->prepare(
            'UPDATE fin_ajustes_repasse SET status = "dispensado", justificativa = :j, dispensado_por_usuario_id = :u,
                    dispensado_em = NOW(), updated_at = NOW()
             WHERE id = :id AND status = "pendente"'
        );
        $stmt->execute(array('id' => (int) $id, 'j' => $justificativa, 'u' => $usuarioId ? (int) $usuarioId : null));

        return $stmt->rowCount() === 1;
    }

    public function listar(array $f)
    {
        $where = array('1 = 1');
        $params = array();
        if (!empty($f['status'])) {
            $where[] = 'a.status = :status';
            $params['status'] = $f['status'];
        }
        if (!empty($f['usuario_id'])) {
            $where[] = 'a.usuario_id = :usuario';
            $params['usuario'] = (int) $f['usuario_id'];
        }
        $stmt = Database::connection()->prepare(
            'SELECT a.*, u.nome AS professor_nome, p.codigo AS pedido_codigo, ce.nome AS curso_nome,
                    rp.competencia AS repasse_competencia, ud.nome AS dispensado_por_nome
             FROM fin_ajustes_repasse a
             LEFT JOIN usuarios u ON u.id = a.usuario_id
             LEFT JOIN pedidos p ON p.id = a.pedido_id
             LEFT JOIN pedido_itens pi ON pi.id = a.pedido_item_id
             LEFT JOIN cursos_eventos ce ON ce.id = pi.curso_evento_id
             LEFT JOIN repasses_professores rp ON rp.id = a.repasse_id
             LEFT JOIN usuarios ud ON ud.id = a.dispensado_por_usuario_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT 500'
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function totaisPorStatus()
    {
        $rows = Database::connection()->query(
            'SELECT status, COUNT(*) AS quantidade, COALESCE(SUM(CASE WHEN status = "descontado" THEN valor_descontado ELSE valor END), 0) AS total
             FROM fin_ajustes_repasse GROUP BY status'
        )->fetchAll(PDO::FETCH_ASSOC);
        $out = array();
        foreach (array('pendente', 'descontado', 'dispensado') as $s) {
            $out[$s] = array('quantidade' => 0, 'total' => 0.0);
        }
        foreach ($rows as $r) {
            $out[$r['status']] = array('quantidade' => (int) $r['quantidade'], 'total' => round((float) $r['total'], 2));
        }

        return $out;
    }

    /** Soma criada por pedido (para o aviso do painel). */
    public function somaPorPedido($pedidoId)
    {
        $stmt = Database::connection()->prepare(
            'SELECT COALESCE(SUM(valor), 0) FROM fin_ajustes_repasse WHERE pedido_id = :p AND ajuste_origem_id IS NULL'
        );
        $stmt->execute(array('p' => (int) $pedidoId));

        return (float) $stmt->fetchColumn();
    }

    public function doRepasse($repasseId)
    {
        $stmt = Database::connection()->prepare('SELECT a.*, p.codigo AS pedido_codigo FROM fin_ajustes_repasse a LEFT JOIN pedidos p ON p.id = a.pedido_id WHERE a.repasse_id = :r ORDER BY a.id');
        $stmt->execute(array('r' => (int) $repasseId));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function professoresComAjuste()
    {
        return Database::connection()->query(
            'SELECT DISTINCT u.id, u.nome FROM fin_ajustes_repasse a INNER JOIN usuarios u ON u.id = a.usuario_id ORDER BY u.nome'
        )->fetchAll(PDO::FETCH_ASSOC);
    }
}
