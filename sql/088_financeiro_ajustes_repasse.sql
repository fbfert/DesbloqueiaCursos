-- Financeiro gerencial, fase 4: ajuste de repasse por reembolso após a apuração
-- (openspec/changes/financeiro-estornos-repasse). MySQL 5.7 / MariaDB 10.5. Aditiva e repetível.

CREATE TABLE IF NOT EXISTS fin_ajustes_repasse (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id BIGINT NOT NULL,
    pedido_id BIGINT NULL,
    pedido_item_id BIGINT NULL,
    apuracao_origem_id BIGINT NULL,
    curso_rateio_participante_id BIGINT NULL,
    competencia_origem CHAR(7) NULL,
    motivo ENUM('reembolso') NOT NULL DEFAULT 'reembolso',
    valor DECIMAL(10,2) NOT NULL,
    status ENUM('pendente', 'descontado', 'dispensado') NOT NULL DEFAULT 'pendente',
    repasse_id BIGINT NULL,
    valor_descontado DECIMAL(10,2) NULL,
    descontado_em DATETIME NULL,
    justificativa TEXT NULL,
    dispensado_por_usuario_id BIGINT NULL,
    dispensado_em DATETIME NULL,
    ajuste_origem_id BIGINT UNSIGNED NULL,
    chave VARCHAR(190) NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fin_ajustes_repasse_chave (chave),
    KEY idx_fin_ajustes_repasse_usuario_status (usuario_id, status),
    KEY idx_fin_ajustes_repasse_pedido (pedido_id),
    KEY idx_fin_ajustes_repasse_repasse (repasse_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'repasses_professores' AND COLUMN_NAME = 'valor_ajustes');
SET @s := IF(@c = 0, 'ALTER TABLE repasses_professores ADD COLUMN valor_ajustes DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER valor_liquido', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
