<?php

namespace App\Models;

use App\Core\Database;
use PDO;

class ConfiguracaoFinanceira
{
    public function current()
    {
        $stmt = Database::connection()->query(
            'SELECT *
             FROM configuracoes_financeiras
             WHERE deleted_at IS NULL
             ORDER BY id DESC
             LIMIT 1'
        );

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function save(array $data)
    {
        $current = $this->current();

        $payload = array(
            'data_corte_financeiro' => !empty($data['data_corte_financeiro']) ? $data['data_corte_financeiro'] : null,
            'percentual_rateio_maximo' => isset($data['percentual_rateio_maximo']) ? (float) $data['percentual_rateio_maximo'] : 75.00,
            'observacao_repasse' => isset($data['observacao_repasse']) ? trim((string) $data['observacao_repasse']) : null,
        );

        if ($current) {
            $stmt = Database::connection()->prepare(
                'UPDATE configuracoes_financeiras
                 SET data_corte_financeiro = :data_corte_financeiro,
                     percentual_rateio_maximo = :percentual_rateio_maximo,
                     observacao_repasse = :observacao_repasse,
                     updated_at = NOW()
                 WHERE id = :id'
            );

            $stmt->execute(array_merge($payload, array('id' => (int) $current['id'])));
            return (int) $current['id'];
        }

        $stmt = Database::connection()->prepare(
            'INSERT INTO configuracoes_financeiras
             (data_corte_financeiro, percentual_rateio_maximo, observacao_repasse, created_at, updated_at, deleted_at)
             VALUES
             (:data_corte_financeiro, :percentual_rateio_maximo, :observacao_repasse, NOW(), NOW(), NULL)'
        );

        $stmt->execute($payload);

        return (int) Database::connection()->lastInsertId();
    }

    /** Contas padrão e opção de rateio líquido de taxas (migration 085). */
    public function saveGerencial($id, array $data)
    {
        $stmt = Database::connection()->prepare(
            'UPDATE configuracoes_financeiras
             SET conta_pix_manual_id = :conta_pix_manual_id,
                 conta_abacatepay_id = :conta_abacatepay_id,
                 conta_repasse_padrao_id = :conta_repasse_padrao_id,
                 rateio_descontar_taxas = :rateio_descontar_taxas,
                 rateio_descontar_taxas_desde = :rateio_descontar_taxas_desde,
                 updated_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute(array(
            'conta_pix_manual_id' => !empty($data['conta_pix_manual_id']) ? (int) $data['conta_pix_manual_id'] : null,
            'conta_abacatepay_id' => !empty($data['conta_abacatepay_id']) ? (int) $data['conta_abacatepay_id'] : null,
            'conta_repasse_padrao_id' => !empty($data['conta_repasse_padrao_id']) ? (int) $data['conta_repasse_padrao_id'] : null,
            'rateio_descontar_taxas' => !empty($data['rateio_descontar_taxas']) ? 1 : 0,
            'rateio_descontar_taxas_desde' => !empty($data['rateio_descontar_taxas_desde']) ? $data['rateio_descontar_taxas_desde'] : null,
            'id' => (int) $id,
        ));
    }
}
