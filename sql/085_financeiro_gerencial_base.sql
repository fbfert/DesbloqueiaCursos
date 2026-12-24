-- 085 — Financeiro gerencial: base (openspec/changes/financeiro-gerencial-base)
-- Compatibilidade: MySQL 5.7 / MariaDB 10.5. Aditiva e reexecutável:
--   - tabelas com CREATE TABLE IF NOT EXISTS;
--   - colunas novas só criadas se ainda não existirem (information_schema + PREPARE);
--   - dados padrão com INSERT ... WHERE NOT EXISTS.
--
-- Cria contas financeiras, plano de contas gerencial (categorias com grupo da DRE e código
-- contábil), centros de custo, taxas por meio de pagamento e lançamentos. Todas as tabelas usam o
-- prefixo fin_ porque "categorias" já é das categorias de curso.
--
-- Rollback: reverter o código. As tabelas fin_* e as colunas novas podem ficar sem uso ou ser
-- removidas com DROP TABLE / ALTER TABLE ... DROP COLUMN; nenhuma tabela existente depende delas.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS fin_contas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome VARCHAR(120) NOT NULL,
    tipo ENUM('banco', 'gateway', 'caixa') NOT NULL DEFAULT 'banco',
    banco VARCHAR(120) NULL,
    agencia VARCHAR(30) NULL,
    numero VARCHAR(40) NULL,
    saldo_inicial DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    data_abertura DATE NULL,
    arquivada TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_fin_contas_arquivada (arquivada),
    KEY idx_fin_contas_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fin_categorias (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    parent_id BIGINT UNSIGNED NULL,
    nome VARCHAR(120) NOT NULL,
    tipo ENUM('receita', 'despesa') NOT NULL,
    grupo_dre ENUM('receita_bruta', 'deducoes', 'custos_diretos', 'despesas_operacionais', 'resultado_financeiro', 'impostos_lucro') NOT NULL,
    codigo_contabil VARCHAR(40) NULL,
    chave_sistema VARCHAR(40) NULL,
    ativa TINYINT(1) NOT NULL DEFAULT 1,
    ordem INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fin_categorias_chave_sistema (chave_sistema),
    KEY idx_fin_categorias_parent (parent_id),
    KEY idx_fin_categorias_tipo (tipo),
    CONSTRAINT fk_fin_categorias_parent
        FOREIGN KEY (parent_id) REFERENCES fin_categorias (id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fin_centros_custo (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome VARCHAR(120) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_fin_centros_custo_ativo (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fin_taxas_meio (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    meio ENUM('abacatepay_pix', 'abacatepay_cartao', 'pix_manual', 'outro') NOT NULL,
    percentual DECIMAL(6,4) NOT NULL DEFAULT 0.0000,
    valor_fixo DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    vigente_desde DATE NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fin_taxas_meio_vigencia (meio, vigente_desde)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fin_lancamentos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tipo ENUM('receita', 'despesa', 'transferencia') NOT NULL,
    status ENUM('realizado', 'cancelado') NOT NULL DEFAULT 'realizado',
    data_caixa DATE NOT NULL,
    competencia CHAR(7) NOT NULL,
    valor DECIMAL(12,2) NOT NULL,
    conta_id BIGINT UNSIGNED NOT NULL,
    conta_destino_id BIGINT UNSIGNED NULL,
    categoria_id BIGINT UNSIGNED NULL,
    centro_custo_id BIGINT UNSIGNED NULL,
    curso_evento_id BIGINT UNSIGNED NULL,
    turma_id BIGINT UNSIGNED NULL,
    origem ENUM('manual', 'venda', 'taxa_venda', 'estorno_venda', 'repasse') NOT NULL DEFAULT 'manual',
    origem_tipo VARCHAR(40) NULL,
    origem_id BIGINT UNSIGNED NULL,
    chave_idempotencia VARCHAR(120) NULL,
    estorno_de_id BIGINT UNSIGNED NULL,
    numero_documento VARCHAR(80) NULL,
    descricao VARCHAR(255) NULL,
    anexo_caminho VARCHAR(255) NULL,
    anexo_nome_original VARCHAR(255) NULL,
    criado_por_usuario_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fin_lancamentos_idempotencia (chave_idempotencia),
    KEY idx_fin_lancamentos_competencia (competencia),
    KEY idx_fin_lancamentos_data_caixa (data_caixa),
    KEY idx_fin_lancamentos_conta (conta_id),
    KEY idx_fin_lancamentos_conta_destino (conta_destino_id),
    KEY idx_fin_lancamentos_categoria (categoria_id),
    KEY idx_fin_lancamentos_origem (origem_tipo, origem_id),
    KEY idx_fin_lancamentos_curso_turma (curso_evento_id, turma_id),
    KEY idx_fin_lancamentos_deleted_at (deleted_at),
    CONSTRAINT fk_fin_lancamentos_conta FOREIGN KEY (conta_id) REFERENCES fin_contas (id) ON DELETE RESTRICT,
    CONSTRAINT fk_fin_lancamentos_conta_destino FOREIGN KEY (conta_destino_id) REFERENCES fin_contas (id) ON DELETE RESTRICT,
    CONSTRAINT fk_fin_lancamentos_categoria FOREIGN KEY (categoria_id) REFERENCES fin_categorias (id) ON DELETE RESTRICT,
    CONSTRAINT fk_fin_lancamentos_centro FOREIGN KEY (centro_custo_id) REFERENCES fin_centros_custo (id) ON DELETE RESTRICT,
    CONSTRAINT fk_fin_lancamentos_estorno FOREIGN KEY (estorno_de_id) REFERENCES fin_lancamentos (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Colunas novas em tabelas existentes
-- ---------------------------------------------------------------------------

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pagamentos_professores' AND COLUMN_NAME = 'conta_id');
SET @s := IF(@c = 0, 'ALTER TABLE pagamentos_professores ADD COLUMN conta_id BIGINT UNSIGNED NULL AFTER repasse_professor_id', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'configuracoes_financeiras' AND COLUMN_NAME = 'conta_pix_manual_id');
SET @s := IF(@c = 0, 'ALTER TABLE configuracoes_financeiras ADD COLUMN conta_pix_manual_id BIGINT UNSIGNED NULL AFTER observacao_repasse', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'configuracoes_financeiras' AND COLUMN_NAME = 'conta_abacatepay_id');
SET @s := IF(@c = 0, 'ALTER TABLE configuracoes_financeiras ADD COLUMN conta_abacatepay_id BIGINT UNSIGNED NULL AFTER conta_pix_manual_id', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'configuracoes_financeiras' AND COLUMN_NAME = 'conta_repasse_padrao_id');
SET @s := IF(@c = 0, 'ALTER TABLE configuracoes_financeiras ADD COLUMN conta_repasse_padrao_id BIGINT UNSIGNED NULL AFTER conta_abacatepay_id', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'configuracoes_financeiras' AND COLUMN_NAME = 'rateio_descontar_taxas');
SET @s := IF(@c = 0, 'ALTER TABLE configuracoes_financeiras ADD COLUMN rateio_descontar_taxas TINYINT(1) NOT NULL DEFAULT 0 AFTER conta_repasse_padrao_id', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'configuracoes_financeiras' AND COLUMN_NAME = 'rateio_descontar_taxas_desde');
SET @s := IF(@c = 0, 'ALTER TABLE configuracoes_financeiras ADD COLUMN rateio_descontar_taxas_desde CHAR(7) NULL AFTER rateio_descontar_taxas', 'SELECT 1');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- ---------------------------------------------------------------------------
-- Dados padrão
-- ---------------------------------------------------------------------------

-- Contas
INSERT INTO fin_contas (nome, tipo, saldo_inicial, data_abertura, created_at, updated_at)
SELECT 'AbacatePay', 'gateway', 0.00, NULL, NOW(), NOW()
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM fin_contas WHERE nome = 'AbacatePay');

INSERT INTO fin_contas (nome, tipo, saldo_inicial, data_abertura, created_at, updated_at)
SELECT 'Banco', 'banco', 0.00, NULL, NOW(), NOW()
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM fin_contas WHERE nome = 'Banco');

-- Centros de custo
INSERT INTO fin_centros_custo (nome, ativo, created_at, updated_at)
SELECT 'Administrativo', 1, NOW(), NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM fin_centros_custo WHERE nome = 'Administrativo');
INSERT INTO fin_centros_custo (nome, ativo, created_at, updated_at)
SELECT 'Marketing', 1, NOW(), NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM fin_centros_custo WHERE nome = 'Marketing');
INSERT INTO fin_centros_custo (nome, ativo, created_at, updated_at)
SELECT 'Pedagógico', 1, NOW(), NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM fin_centros_custo WHERE nome = 'Pedagógico');

-- Taxas iniciais (valor zero, a preencher pelo admin)
INSERT INTO fin_taxas_meio (meio, percentual, valor_fixo, vigente_desde, created_at, updated_at)
SELECT 'abacatepay_pix', 0, 0, '2020-01-01', NOW(), NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM fin_taxas_meio WHERE meio = 'abacatepay_pix');
INSERT INTO fin_taxas_meio (meio, percentual, valor_fixo, vigente_desde, created_at, updated_at)
SELECT 'abacatepay_cartao', 0, 0, '2020-01-01', NOW(), NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM fin_taxas_meio WHERE meio = 'abacatepay_cartao');
INSERT INTO fin_taxas_meio (meio, percentual, valor_fixo, vigente_desde, created_at, updated_at)
SELECT 'pix_manual', 0, 0, '2020-01-01', NOW(), NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM fin_taxas_meio WHERE meio = 'pix_manual');
INSERT INTO fin_taxas_meio (meio, percentual, valor_fixo, vigente_desde, created_at, updated_at)
SELECT 'outro', 0, 0, '2020-01-01', NOW(), NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM fin_taxas_meio WHERE meio = 'outro');

-- Plano de contas: categorias do sistema (chave_sistema) e de primeiro nível
INSERT INTO fin_categorias (parent_id, nome, tipo, grupo_dre, chave_sistema, ativa, ordem, created_at, updated_at)
SELECT NULL, 'Venda de cursos', 'receita', 'receita_bruta', 'venda_cursos', 1, 10, NOW(), NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM fin_categorias WHERE chave_sistema = 'venda_cursos');
INSERT INTO fin_categorias (parent_id, nome, tipo, grupo_dre, chave_sistema, ativa, ordem, created_at, updated_at)
SELECT NULL, 'Venda de eventos', 'receita', 'receita_bruta', 'venda_eventos', 1, 20, NOW(), NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM fin_categorias WHERE chave_sistema = 'venda_eventos');
INSERT INTO fin_categorias (parent_id, nome, tipo, grupo_dre, chave_sistema, ativa, ordem, created_at, updated_at)
SELECT NULL, 'Estornos e reembolsos', 'despesa', 'deducoes', 'estornos', 1, 100, NOW(), NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM fin_categorias WHERE chave_sistema = 'estornos');
INSERT INTO fin_categorias (parent_id, nome, tipo, grupo_dre, chave_sistema, ativa, ordem, created_at, updated_at)
SELECT NULL, 'Taxas de meios de pagamento', 'despesa', 'custos_diretos', 'taxas_meio', 1, 200, NOW(), NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM fin_categorias WHERE chave_sistema = 'taxas_meio');
INSERT INTO fin_categorias (parent_id, nome, tipo, grupo_dre, chave_sistema, ativa, ordem, created_at, updated_at)
SELECT NULL, 'Repasse a professores', 'despesa', 'custos_diretos', 'repasse_professores', 1, 210, NOW(), NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM fin_categorias WHERE chave_sistema = 'repasse_professores');

INSERT INTO fin_categorias (parent_id, nome, tipo, grupo_dre, ativa, ordem, created_at, updated_at)
SELECT NULL, x.nome, x.tipo, x.grupo_dre, 1, x.ordem, NOW(), NOW()
FROM (
    SELECT 'Outras receitas' AS nome, 'receita' AS tipo, 'receita_bruta' AS grupo_dre, 30 AS ordem
    UNION ALL SELECT 'Impostos sobre vendas', 'despesa', 'deducoes', 110
    UNION ALL SELECT 'Material didático e certificados', 'despesa', 'custos_diretos', 220
    UNION ALL SELECT 'Despesas administrativas', 'despesa', 'despesas_operacionais', 300
    UNION ALL SELECT 'Pessoal', 'despesa', 'despesas_operacionais', 310
    UNION ALL SELECT 'Marketing', 'despesa', 'despesas_operacionais', 320
    UNION ALL SELECT 'Tecnologia', 'despesa', 'despesas_operacionais', 330
    UNION ALL SELECT 'Rendimentos financeiros', 'receita', 'resultado_financeiro', 400
    UNION ALL SELECT 'Tarifas bancárias e juros', 'despesa', 'resultado_financeiro', 410
    UNION ALL SELECT 'IRPJ e CSLL', 'despesa', 'impostos_lucro', 500
) x
WHERE NOT EXISTS (
    SELECT 1 FROM fin_categorias c WHERE c.nome = x.nome AND c.parent_id IS NULL
);

-- Subcategorias (segundo nível), herdando tipo e grupo da DRE do pai
INSERT INTO fin_categorias (parent_id, nome, tipo, grupo_dre, ativa, ordem, created_at, updated_at)
SELECT p.id, x.nome, p.tipo, p.grupo_dre, 1, x.ordem, NOW(), NOW()
FROM (
    SELECT 'Despesas administrativas' AS pai, 'Aluguel e condomínio' AS nome, 1 AS ordem
    UNION ALL SELECT 'Despesas administrativas', 'Energia, água e internet', 2
    UNION ALL SELECT 'Despesas administrativas', 'Contabilidade e jurídico', 3
    UNION ALL SELECT 'Despesas administrativas', 'Material de escritório', 4
    UNION ALL SELECT 'Pessoal', 'Salários e pró-labore', 1
    UNION ALL SELECT 'Pessoal', 'Encargos e benefícios', 2
    UNION ALL SELECT 'Marketing', 'Anúncios e mídia paga', 1
    UNION ALL SELECT 'Marketing', 'Eventos e divulgação', 2
    UNION ALL SELECT 'Tecnologia', 'Hospedagem e software', 1
) x
INNER JOIN (
    SELECT id, nome, tipo, grupo_dre FROM fin_categorias WHERE parent_id IS NULL
) p ON p.nome = x.pai
WHERE NOT EXISTS (
    SELECT 1 FROM (SELECT parent_id, nome FROM fin_categorias) c WHERE c.parent_id = p.id AND c.nome = x.nome
);

-- Configuração financeira: garante uma linha e aponta as contas padrão
INSERT INTO configuracoes_financeiras (data_corte_financeiro, percentual_rateio_maximo, observacao_repasse, created_at, updated_at, deleted_at)
SELECT NULL, 75.00, NULL, NOW(), NOW(), NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM configuracoes_financeiras WHERE deleted_at IS NULL);

UPDATE configuracoes_financeiras
SET conta_abacatepay_id = (SELECT id FROM fin_contas WHERE nome = 'AbacatePay' ORDER BY id LIMIT 1)
WHERE deleted_at IS NULL AND conta_abacatepay_id IS NULL;

UPDATE configuracoes_financeiras
SET conta_pix_manual_id = (SELECT id FROM fin_contas WHERE nome = 'Banco' ORDER BY id LIMIT 1)
WHERE deleted_at IS NULL AND conta_pix_manual_id IS NULL;

UPDATE configuracoes_financeiras
SET conta_repasse_padrao_id = (SELECT id FROM fin_contas WHERE nome = 'Banco' ORDER BY id LIMIT 1)
WHERE deleted_at IS NULL AND conta_repasse_padrao_id IS NULL;
