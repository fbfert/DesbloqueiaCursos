-- Financeiro gerencial, fase 9: retenções informativas e espelho de RPA
-- (openspec/changes/financeiro-rpa-retencoes). MySQL 5.7 / MariaDB 10.5. Aditiva e repetível.

CREATE TABLE IF NOT EXISTS fin_tabelas_retencao (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    vigencia_inicio CHAR(7) NOT NULL,
    inss_aliquota DECIMAL(5,2) NOT NULL,
    inss_teto DECIMAL(12,2) NOT NULL,
    inss_patronal_aliquota DECIMAL(5,2) NOT NULL DEFAULT 20.00,
    irrf_faixas TEXT NOT NULL,
    irrf_deducao_dependente DECIMAL(12,2) NOT NULL,
    irrf_desconto_simplificado DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    reducao_isencao_ate DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    reducao_maxima DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    reducao_constante DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    reducao_fator DECIMAL(10,6) NOT NULL DEFAULT 0.000000,
    reducao_ate DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    fonte VARCHAR(255) NULL,
    atualizado_por_usuario_id BIGINT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fin_tabelas_retencao_vigencia (vigencia_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO fin_tabelas_retencao
    (vigencia_inicio, inss_aliquota, inss_teto, inss_patronal_aliquota, irrf_faixas, irrf_deducao_dependente,
     irrf_desconto_simplificado, reducao_isencao_ate, reducao_maxima, reducao_constante, reducao_fator, reducao_ate, fonte, created_at)
VALUES
    ('2026-01', 11.00, 8475.55, 20.00,
     '[{"ate":2428.80,"aliquota":0,"deducao":0},{"ate":2826.65,"aliquota":7.5,"deducao":182.16},{"ate":3751.05,"aliquota":15,"deducao":394.16},{"ate":4664.68,"aliquota":22.5,"deducao":675.49},{"ate":null,"aliquota":27.5,"deducao":908.73}]',
     189.59, 607.20, 5000.00, 312.89, 978.62, 0.133145, 7350.00,
     'Tabela progressiva mensal do IRRF e redução da Lei 15.270/2025; INSS do contribuinte individual (11%, Lei 10.666/2003) com teto de 2026. Confirme com o contador.',
     NOW());

-- Perfil fiscal do professor: dados para o cálculo.
SET @db := DATABASE();

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'professores_fiscal' AND COLUMN_NAME = 'nit_pis') = 0,
    'ALTER TABLE professores_fiscal ADD COLUMN nit_pis VARCHAR(20) NULL AFTER cpf', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'professores_fiscal' AND COLUMN_NAME = 'dependentes_irrf') = 0,
    'ALTER TABLE professores_fiscal ADD COLUMN dependentes_irrf TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER aliquota_retencao', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'professores_fiscal' AND COLUMN_NAME = 'inss_teto_outra_fonte') = 0,
    'ALTER TABLE professores_fiscal ADD COLUMN inss_teto_outra_fonte TINYINT(1) NOT NULL DEFAULT 0 AFTER dependentes_irrf', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'professores_fiscal' AND COLUMN_NAME = 'iss_aliquota') = 0,
    'ALTER TABLE professores_fiscal ADD COLUMN iss_aliquota DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER inss_teto_outra_fonte', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Espelho de RPA: valores estimados e o detalhamento.
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'rpa_espelhos' AND COLUMN_NAME = 'inss_estimado') = 0,
    'ALTER TABLE rpa_espelhos ADD COLUMN inss_estimado DECIMAL(12,2) NULL, ADD COLUMN inss_patronal_estimado DECIMAL(12,2) NULL, ADD COLUMN irrf_estimado DECIMAL(12,2) NULL, ADD COLUMN iss_estimado DECIMAL(12,2) NULL, ADD COLUMN liquido_estimado DECIMAL(12,2) NULL, ADD COLUMN calculo_json TEXT NULL',
    'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
