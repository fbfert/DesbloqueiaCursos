<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class FinTaxaMeio
{
    public function findById($id)
    {
        $stmt = Database::connection()->prepare('SELECT * FROM fin_taxas_meio WHERE id = :id LIMIT 1');
        $stmt->execute(array('id' => (int) $id));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function all()
    {
        return Database::connection()
            ->query('SELECT * FROM fin_taxas_meio ORDER BY meio ASC, vigente_desde DESC')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Taxa do meio vigente na data (a de vigência mais recente que não passa da data). */
    public function vigente($meio, $data)
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM fin_taxas_meio
             WHERE meio = :meio AND vigente_desde <= :data
             ORDER BY vigente_desde DESC
             LIMIT 1'
        );
        $stmt->execute(array('meio' => (string) $meio, 'data' => substr((string) $data, 0, 10)));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function existeVigencia($meio, $vigenteDesde, $ignorarId = 0)
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) FROM fin_taxas_meio WHERE meio = :meio AND vigente_desde = :v AND id <> :id'
        );
        $stmt->execute(array('meio' => $meio, 'v' => $vigenteDesde, 'id' => (int) $ignorarId));

        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data)
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO fin_taxas_meio (meio, percentual, valor_fixo, vigente_desde, created_at, updated_at)
             VALUES (:meio, :percentual, :valor_fixo, :vigente_desde, NOW(), NOW())'
        );
        $stmt->execute(array(
            'meio' => $data['meio'],
            'percentual' => (float) $data['percentual'],
            'valor_fixo' => (float) $data['valor_fixo'],
            'vigente_desde' => $data['vigente_desde'],
        ));

        return (int) Database::connection()->lastInsertId();
    }

    public function update($id, array $data)
    {
        $stmt = Database::connection()->prepare(
            'UPDATE fin_taxas_meio
             SET meio = :meio, percentual = :percentual, valor_fixo = :valor_fixo, vigente_desde = :vigente_desde, updated_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute(array(
            'meio' => $data['meio'],
            'percentual' => (float) $data['percentual'],
            'valor_fixo' => (float) $data['valor_fixo'],
            'vigente_desde' => $data['vigente_desde'],
            'id' => (int) $id,
        ));
    }
}
