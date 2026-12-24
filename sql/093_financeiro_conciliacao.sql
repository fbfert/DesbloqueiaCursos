-- Financeiro gerencial, fase 10: conciliação bancária
-- (openspec/changes/financeiro-conciliacao). MySQL 5.7 / MariaDB 10.5. Aditiva e repetível.

CREATE TABLE IF NOT EXISTS fin_extrato_importacoes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conta_id BIGINT UNSIGNED NOT NULL,
    arquivo_nome VARCHAR(191) NULL,
    formato VARCHAR(10) NOT NULL,
    data_inicio DATE NULL,
    data_fim DATE NULL,
    linhas_novas INT UNSIGNED NOT NULL DEFAULT 0,
    linhas_repetidas INT UNSIGNED NOT NULL DEFAULT 0,
    criado_por_usuario_id BIGINT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_fin_extrato_importacoes_conta (conta_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fin_extrato_linhas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    importacao_id BIGINT UNSIGNED NOT NULL,
    conta_id BIGINT UNSIGNED NOT NULL,
    data DATE NOT NULL,
    valor DECIMAL(14,2) NOT NULL,
    descricao VARCHAR(255) NULL,
    documento VARCHAR(80) NULL,
    chave CHAR(40) NOT NULL,
    status ENUM('pendente', 'conciliada', 'ignorada') NOT NULL DEFAULT 'pendente',
    motivo_ignorada VARCHAR(255) NULL,
    conciliado_por_usuario_id BIGINT NULL,
    conciliado_em DATETIME NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fin_extrato_linhas_chave (conta_id, chave),
    KEY idx_fin_extrato_linhas_status (conta_id, status, data),
    KEY idx_fin_extrato_linhas_importacao (importacao_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fin_conciliacoes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    linha_id BIGINT UNSIGNED NOT NULL,
    lancamento_id BIGINT UNSIGNED NOT NULL,
    conta_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fin_conciliacoes_lancamento_conta (lancamento_id, conta_id),
    KEY idx_fin_conciliacoes_linha (linha_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fin_regras_conciliacao (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    texto VARCHAR(120) NOT NULL,
    direcao ENUM('saida', 'entrada', 'ambas') NOT NULL DEFAULT 'ambas',
    tipo ENUM('despesa', 'receita') NOT NULL,
    categoria_id BIGINT UNSIGNED NOT NULL,
    centro_custo_id BIGINT UNSIGNED NULL,
    favorecido_id BIGINT UNSIGNED NULL,
    ativa TINYINT(1) NOT NULL DEFAULT 1,
    prioridade INT NOT NULL DEFAULT 100,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_fin_regras_conciliacao_ativa (ativa, prioridade)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
