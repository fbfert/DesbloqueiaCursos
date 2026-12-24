-- Financeiro gerencial, fase 7: orçamento mensal por categoria
-- (openspec/changes/financeiro-orcamento). MySQL 5.7 / MariaDB 10.5. Aditiva e repetível.

CREATE TABLE IF NOT EXISTS fin_orcamentos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    categoria_id BIGINT UNSIGNED NOT NULL,
    competencia CHAR(7) NOT NULL,
    valor DECIMAL(12,2) NOT NULL,
    atualizado_por_usuario_id BIGINT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fin_orcamentos_categoria_competencia (categoria_id, competencia),
    KEY idx_fin_orcamentos_competencia (competencia),
    CONSTRAINT fk_fin_orcamentos_categoria FOREIGN KEY (categoria_id) REFERENCES fin_categorias (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
