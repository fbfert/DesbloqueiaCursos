-- Desbloqueia Cursos - assistente de IA do admin
-- Compatibilidade: MySQL 5.7 / MariaDB 10.5. Idempotente: pode rodar mais de uma vez.
--
-- Conversas, mensagens e propostas de gravação do assistente lateral do admin,
-- a permissão assistente.usar (dada ao superadmin) e as configurações de
-- liga/desliga e teto mensal em dólares, separadas das da Norminha.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS assistente_conversas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id BIGINT UNSIGNED NOT NULL,
    titulo VARCHAR(160) NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_assistente_conversas_usuario (usuario_id, deleted_at, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS assistente_mensagens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conversa_id BIGINT UNSIGNED NOT NULL,
    usuario_id BIGINT UNSIGNED NOT NULL,
    papel VARCHAR(20) NOT NULL,
    conteudo MEDIUMTEXT NULL,
    ferramentas_json TEXT NULL,
    proposta_id BIGINT UNSIGNED NULL,
    modelo_ia VARCHAR(80) NULL,
    input_tokens INT UNSIGNED NOT NULL DEFAULT 0,
    cached_input_tokens INT UNSIGNED NOT NULL DEFAULT 0,
    output_tokens INT UNSIGNED NOT NULL DEFAULT 0,
    latencia_ms INT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_assistente_mensagens_conversa (conversa_id, id),
    KEY idx_assistente_mensagens_custo (papel, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS assistente_propostas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conversa_id BIGINT UNSIGNED NOT NULL,
    usuario_id BIGINT UNSIGNED NOT NULL,
    acao VARCHAR(60) NOT NULL,
    dados_json TEXT NOT NULL,
    resumo_json TEXT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pendente',
    expira_em DATETIME NOT NULL,
    resultado_json TEXT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_assistente_propostas_usuario (usuario_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO permissoes (modulo, acao, slug, nome, descricao, created_at, updated_at, deleted_at)
VALUES
    ('assistente', 'usar', 'assistente.usar', 'Usar o assistente de IA do admin', 'Permite abrir o assistente lateral do admin. O assistente só mostra e altera o que as demais permissões do usuário já permitem.', NOW(), NOW(), NULL)
ON DUPLICATE KEY UPDATE
    modulo = VALUES(modulo),
    acao = VALUES(acao),
    nome = VALUES(nome),
    descricao = VALUES(descricao),
    updated_at = NOW();

INSERT INTO perfil_permissoes (perfil_id, permissao_id, created_at)
SELECT p.id, per.id, NOW()
FROM perfis p
INNER JOIN permissoes per ON per.slug = 'assistente.usar'
WHERE p.slug = 'superadmin'
ON DUPLICATE KEY UPDATE created_at = VALUES(created_at);

-- Ligado por padrão (ainda depende da chave da OpenAI) e com teto de US$ 10 por mês.
INSERT IGNORE INTO tutor_configuracoes (chave, valor, atualizado_em)
VALUES ('assistente_admin_ativo', '1', NOW()),
       ('assistente_admin_teto_usd', '10', NOW());
