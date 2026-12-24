-- Financeiro gerencial, fase 2: fornecedores e favorecidos
-- (openspec/changes/financeiro-favorecidos). MySQL 5.7 / MariaDB 10.5. Aditiva e repetível.

CREATE TABLE IF NOT EXISTS fin_favorecidos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tipo_pessoa ENUM('pf', 'pj') NOT NULL DEFAULT 'pj',
    nome VARCHAR(160) NOT NULL,
    nome_fantasia VARCHAR(160) NULL,
    documento VARCHAR(14) NULL,
    email VARCHAR(160) NULL,
    telefone VARCHAR(30) NULL,
    chave_pix_tipo ENUM('cpf', 'cnpj', 'email', 'telefone', 'aleatoria') NULL,
    chave_pix VARCHAR(120) NULL,
    banco VARCHAR(120) NULL,
    agencia VARCHAR(30) NULL,
    conta VARCHAR(40) NULL,
    categoria_padrao_id BIGINT UNSIGNED NULL,
    observacoes TEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fin_favorecidos_documento (documento),
    KEY idx_fin_favorecidos_nome (nome),
    KEY idx_fin_favorecidos_deleted_at (deleted_at),
    CONSTRAINT fk_fin_favorecidos_categoria FOREIGN KEY (categoria_padrao_id) REFERENCES fin_categorias (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fin_lancamentos' AND COLUMN_NAME = 'favorecido_id');
SET @s := IF(@c = 0, 'ALTER TABLE fin_lancamentos ADD COLUMN favorecido_id BIGINT UNSIGNED NULL AFTER turma_id, ADD KEY idx_fin_lancamentos_favorecido (favorecido_id)', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fin_lancamentos' AND CONSTRAINT_NAME = 'fk_fin_lancamentos_favorecido');
SET @s := IF(@c = 0, 'ALTER TABLE fin_lancamentos ADD CONSTRAINT fk_fin_lancamentos_favorecido FOREIGN KEY (favorecido_id) REFERENCES fin_favorecidos (id) ON DELETE RESTRICT', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
