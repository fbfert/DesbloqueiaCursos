-- Financeiro gerencial, fase 5: regra de repasse por curso/turma e ajuste manual
-- (openspec/changes/financeiro-repasses-v2). MySQL 5.7 / MariaDB 10.5. Aditiva e repetível.

CREATE TABLE IF NOT EXISTS fin_regras_repasse (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    curso_evento_id BIGINT NOT NULL,
    turma_id BIGINT NULL,
    modo ENUM('igual', 'por_professor') NOT NULL DEFAULT 'igual',
    percentual_total DECIMAL(5,2) NOT NULL,
    observacoes TEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_por_usuario_id BIGINT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_fin_regras_repasse_curso (curso_evento_id, turma_id),
    KEY idx_fin_regras_repasse_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fin_regras_repasse_participantes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    regra_id BIGINT UNSIGNED NOT NULL,
    usuario_id BIGINT NOT NULL,
    percentual DECIMAL(5,2) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fin_regras_part (regra_id, usuario_id),
    CONSTRAINT fk_fin_regras_part_regra FOREIGN KEY (regra_id) REFERENCES fin_regras_repasse (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cursos_rateio' AND COLUMN_NAME = 'regra_repasse_id');
SET @s := IF(@c = 0, 'ALTER TABLE cursos_rateio ADD COLUMN regra_repasse_id BIGINT NULL AFTER percentual_total', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

ALTER TABLE fin_ajustes_repasse MODIFY motivo ENUM('reembolso', 'manual') NOT NULL DEFAULT 'reembolso';

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fin_ajustes_repasse' AND COLUMN_NAME = 'descricao');
SET @s := IF(@c = 0, 'ALTER TABLE fin_ajustes_repasse ADD COLUMN descricao VARCHAR(255) NULL AFTER motivo', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
