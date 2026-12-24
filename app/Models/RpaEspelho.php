<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class RpaEspelho
{
    public function create(array $data)
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO rpa_espelhos
             (repasse_professor_id, usuario_id, competencia, valor_bruto, valor_retenido, valor_liquido, cpf, nome,
              arquivo_caminho, arquivo_nome_original, status, created_at, updated_at, deleted_at)
             VALUES
             (:repasse_professor_id, :usuario_id, :competencia, :valor_bruto, :valor_retenido, :valor_liquido, :cpf, :nome,
              :arquivo_caminho, :arquivo_nome_original, :status, NOW(), NOW(), NULL)'
        );

        $stmt->execute(array(
            'repasse_professor_id' => $data['repasse_professor_id'],
            'usuario_id' => $data['usuario_id'],
            'competencia' => $data['competencia'],
            'valor_bruto' => $data['valor_bruto'],
            'valor_retenido' => $data['valor_retenido'],
            'valor_liquido' => $data['valor_liquido'],
            'cpf' => isset($data['cpf']) ? $data['cpf'] : null,
            'nome' => $data['nome'],
            'arquivo_caminho' => $data['arquivo_caminho'],
            'arquivo_nome_original' => $data['arquivo_nome_original'],
            'status' => isset($data['status']) ? $data['status'] : 'gerado',
        ));

        return (int) Database::connection()->lastInsertId();
    }

    public function findByRepasse($repasseId)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM rpa_espelhos WHERE repasse_professor_id = :r AND deleted_at IS NULL ORDER BY id DESC LIMIT 1');
        $stmt->execute(array('r' => (int) $repasseId));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /** Fase 9 (migration 092): grava o cálculo informativo e os valores atuais do repasse. */
    public function atualizarCalculo($id, array $d)
    {
        Database::connection()->prepare(
            'UPDATE rpa_espelhos SET valor_bruto = :valor_bruto, valor_retenido = :valor_retenido, valor_liquido = :valor_liquido,
                    cpf = :cpf, nome = :nome, inss_estimado = :inss, inss_patronal_estimado = :patronal, irrf_estimado = :irrf,
                    iss_estimado = :iss, liquido_estimado = :liquido, calculo_json = :json, updated_at = NOW()
             WHERE id = :id'
        )->execute(array(
            'valor_bruto' => $d['valor_bruto'], 'valor_retenido' => $d['valor_retenido'], 'valor_liquido' => $d['valor_liquido'],
            'cpf' => $d['cpf'], 'nome' => $d['nome'], 'inss' => $d['inss'], 'patronal' => $d['patronal'], 'irrf' => $d['irrf'],
            'iss' => $d['iss'], 'liquido' => $d['liquido'], 'json' => $d['json'], 'id' => (int) $id,
        ));
    }

    public function findById($id)
    {
        $stmt = Database::connection()->prepare(
            'SELECT *
             FROM rpa_espelhos
             WHERE id = :id
               AND deleted_at IS NULL
             LIMIT 1'
        );

        $stmt->execute(array('id' => $id));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function forProfessor($usuarioId)
    {
        $stmt = Database::connection()->prepare(
            'SELECT *
             FROM rpa_espelhos
             WHERE usuario_id = :usuario_id
               AND deleted_at IS NULL
             ORDER BY id DESC'
        );

        $stmt->execute(array('usuario_id' => $usuarioId));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
