<?php

namespace App\Models;

use App\Core\Database;
use PDO;

/** Regras de repasse por curso/turma (openspec/changes/financeiro-repasses-v2). */
class FinRegraRepasse
{
    public function findById($id)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_regras_repasse WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(array('id' => (int) $id));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function participantes($regraId)
    {
        $stmt = Database::connection()->prepare(
            'SELECT rp.usuario_id, rp.percentual, u.nome
             FROM fin_regras_repasse_participantes rp
             LEFT JOIN usuarios u ON u.id = rp.usuario_id
             WHERE rp.regra_id = :r ORDER BY rp.percentual DESC, u.nome'
        );
        $stmt->execute(array('r' => (int) $regraId));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Regra ativa exata para (curso, turma|null), excluindo um id (edição). */
    public function ativaPara($cursoId, $turmaId, $exceto = 0)
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM fin_regras_repasse
             WHERE deleted_at IS NULL AND ativo = 1 AND curso_evento_id = :c AND id <> :x AND '
            . ($turmaId ? 'turma_id = :t' : 'turma_id IS NULL') . ' ORDER BY id DESC LIMIT 1'
        );
        $params = array('c' => (int) $cursoId, 'x' => (int) $exceto);
        if ($turmaId) {
            $params['t'] = (int) $turmaId;
        }
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function all()
    {
        return Database::connection()->query(
            'SELECT r.*, ce.nome AS curso_nome, t.nome AS turma_nome,
                    (SELECT COUNT(*) FROM fin_regras_repasse_participantes p WHERE p.regra_id = r.id) AS qtd_participantes
             FROM fin_regras_repasse r
             LEFT JOIN cursos_eventos ce ON ce.id = r.curso_evento_id
             LEFT JOIN turmas t ON t.id = r.turma_id
             WHERE r.deleted_at IS NULL
             ORDER BY r.ativo DESC, ce.nome, t.nome'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $d)
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO fin_regras_repasse (curso_evento_id, turma_id, modo, percentual_total, observacoes, ativo, criado_por_usuario_id, created_at, updated_at)
             VALUES (:c, :t, :m, :p, :o, :a, :u, NOW(), NOW())'
        );
        $stmt->execute(array('c' => $d['curso_evento_id'], 't' => $d['turma_id'], 'm' => $d['modo'], 'p' => $d['percentual_total'],
            'o' => $d['observacoes'], 'a' => $d['ativo'], 'u' => isset($d['criado_por_usuario_id']) ? $d['criado_por_usuario_id'] : null));

        return (int) Database::connection()->lastInsertId();
    }

    public function update($id, array $d)
    {
        Database::connection()->prepare(
            'UPDATE fin_regras_repasse SET curso_evento_id = :c, turma_id = :t, modo = :m, percentual_total = :p,
                    observacoes = :o, ativo = :a, updated_at = NOW() WHERE id = :id'
        )->execute(array('id' => (int) $id, 'c' => $d['curso_evento_id'], 't' => $d['turma_id'], 'm' => $d['modo'],
            'p' => $d['percentual_total'], 'o' => $d['observacoes'], 'a' => $d['ativo']));
    }

    public function substituirParticipantes($regraId, array $participantes)
    {
        $pdo = Database::connection();
        $pdo->prepare('DELETE FROM fin_regras_repasse_participantes WHERE regra_id = :r')->execute(array('r' => (int) $regraId));
        $ins = $pdo->prepare('INSERT INTO fin_regras_repasse_participantes (regra_id, usuario_id, percentual) VALUES (:r, :u, :p)');
        foreach ($participantes as $p) {
            $ins->execute(array('r' => (int) $regraId, 'u' => (int) $p['usuario_id'], 'p' => $p['percentual']));
        }
    }

    public function softDelete($id)
    {
        Database::connection()->prepare('UPDATE fin_regras_repasse SET deleted_at = NOW(), ativo = 0, updated_at = NOW() WHERE id = :id')
            ->execute(array('id' => (int) $id));
    }
}
