-- Financeiro gerencial, fase 3: contas a pagar e a receber
-- (openspec/changes/financeiro-contas-pagar-receber). MySQL 5.7 / MariaDB 10.5. Aditiva e repetível.

-- ENUMs só ganham valores (MODIFY com a lista completa é idempotente).
ALTER TABLE fin_lancamentos
    MODIFY status ENUM('previsto', 'quitado', 'realizado', 'cancelado') NOT NULL DEFAULT 'realizado',
    MODIFY origem ENUM('manual', 'venda', 'taxa_venda', 'estorno_venda', 'repasse', 'baixa') NOT NULL DEFAULT 'manual';

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fin_lancamentos' AND COLUMN_NAME = 'valor_original');
SET @s := IF(@c = 0, 'ALTER TABLE fin_lancamentos ADD COLUMN valor_original DECIMAL(12,2) NULL AFTER valor', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fin_lancamentos' AND COLUMN_NAME = 'desconto');
SET @s := IF(@c = 0, 'ALTER TABLE fin_lancamentos ADD COLUMN desconto DECIMAL(12,2) NULL AFTER valor_original', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fin_lancamentos' AND COLUMN_NAME = 'parcela_grupo');
SET @s := IF(@c = 0, 'ALTER TABLE fin_lancamentos ADD COLUMN parcela_grupo VARCHAR(40) NULL AFTER estorno_de_id, ADD COLUMN parcela_numero SMALLINT UNSIGNED NULL AFTER parcela_grupo, ADD COLUMN parcela_total SMALLINT UNSIGNED NULL AFTER parcela_numero, ADD KEY idx_fin_lancamentos_parcela_grupo (parcela_grupo)', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fin_lancamentos' AND COLUMN_NAME = 'recorrencia_id');
SET @s := IF(@c = 0, 'ALTER TABLE fin_lancamentos ADD COLUMN recorrencia_id BIGINT UNSIGNED NULL AFTER parcela_total, ADD KEY idx_fin_lancamentos_recorrencia (recorrencia_id)', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fin_lancamentos' AND INDEX_NAME = 'idx_fin_lancamentos_status_data');
SET @s := IF(@c = 0, 'ALTER TABLE fin_lancamentos ADD KEY idx_fin_lancamentos_status_data (status, data_caixa)', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

CREATE TABLE IF NOT EXISTS fin_recorrencias (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tipo ENUM('receita', 'despesa') NOT NULL,
    descricao VARCHAR(255) NOT NULL,
    valor DECIMAL(12,2) NOT NULL,
    conta_id BIGINT UNSIGNED NOT NULL,
    categoria_id BIGINT UNSIGNED NOT NULL,
    centro_custo_id BIGINT UNSIGNED NULL,
    favorecido_id BIGINT UNSIGNED NULL,
    dia_vencimento TINYINT UNSIGNED NOT NULL,
    inicio CHAR(7) NOT NULL,
    fim CHAR(7) NULL,
    ativa TINYINT(1) NOT NULL DEFAULT 1,
    ultima_gerada CHAR(7) NULL,
    criado_por_usuario_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_fin_recorrencias_ativa (ativa, deleted_at),
    CONSTRAINT fk_fin_recorrencias_conta FOREIGN KEY (conta_id) REFERENCES fin_contas (id) ON DELETE RESTRICT,
    CONSTRAINT fk_fin_recorrencias_categoria FOREIGN KEY (categoria_id) REFERENCES fin_categorias (id) ON DELETE RESTRICT,
    CONSTRAINT fk_fin_recorrencias_centro FOREIGN KEY (centro_custo_id) REFERENCES fin_centros_custo (id) ON DELETE RESTRICT,
    CONSTRAINT fk_fin_recorrencias_favorecido FOREIGN KEY (favorecido_id) REFERENCES fin_favorecidos (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categorias financeiras usadas pelos juros/multas das baixas.
UPDATE fin_categorias SET chave_sistema = 'juros_pagos'
 WHERE nome = 'Tarifas bancárias e juros' AND tipo = 'despesa' AND parent_id IS NULL AND chave_sistema IS NULL
   AND NOT EXISTS (SELECT 1 FROM (SELECT id FROM fin_categorias WHERE chave_sistema = 'juros_pagos') x);
UPDATE fin_categorias SET chave_sistema = 'juros_recebidos'
 WHERE nome = 'Rendimentos financeiros' AND tipo = 'receita' AND parent_id IS NULL AND chave_sistema IS NULL
   AND NOT EXISTS (SELECT 1 FROM (SELECT id FROM fin_categorias WHERE chave_sistema = 'juros_recebidos') x);

-- Se o admin renomeou essas categorias, cria as do sistema.
INSERT INTO fin_categorias (parent_id, nome, tipo, grupo_dre, codigo_contabil, chave_sistema, ativa, ordem, created_at, updated_at)
SELECT NULL, 'Juros e multas pagos', 'despesa', 'resultado_financeiro', NULL, 'juros_pagos', 1, 90, NOW(), NOW()
  FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM fin_categorias WHERE chave_sistema = 'juros_pagos');
INSERT INTO fin_categorias (parent_id, nome, tipo, grupo_dre, codigo_contabil, chave_sistema, ativa, ordem, created_at, updated_at)
SELECT NULL, 'Juros e multas recebidos', 'receita', 'resultado_financeiro', NULL, 'juros_recebidos', 1, 90, NOW(), NOW()
  FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM fin_categorias WHERE chave_sistema = 'juros_recebidos');
