-- Financeiro gerencial, fase 8: fechamento de período
-- (openspec/changes/financeiro-fechamento). MySQL 5.7 / MariaDB 10.5. Aditiva e repetível.

CREATE TABLE IF NOT EXISTS fin_periodos_fechados (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    competencia CHAR(7) NOT NULL,
    fechado_por_usuario_id BIGINT NULL,
    fechado_em DATETIME NOT NULL,
    observacao VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fin_periodos_fechados_competencia (competencia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
