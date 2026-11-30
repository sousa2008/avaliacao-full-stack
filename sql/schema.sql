-- ============================================================================
-- Central de Chamados — estrutura relacional (MySQL 8 / MariaDB)
-- Execução: mysql -u root < sql/schema.sql   (ou php seed.php)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS sistema_chamados
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE sistema_chamados;

-- ---------------------------------------------------------------------------
-- users: funcionários e administradores.
-- perfil é ENUM com default 'funcionario'; o cadastro público nunca o informa.
-- email UNIQUE (collation case-insensitive impede duplicatas com maiúsculas).
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome          VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    perfil        ENUM('funcionario', 'admin') NOT NULL DEFAULT 'funcionario',
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- tickets: 1:N com users. Excluir usuário remove seus chamados (CASCADE).
-- status inicia em 'pendente' no banco; o fluxo é validado no back-end.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tickets (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    titulo     VARCHAR(150) NOT NULL,
    descricao  TEXT NOT NULL,
    categoria  ENUM('hardware', 'software', 'rede', 'outros') NOT NULL,
    prioridade ENUM('baixa', 'media', 'alta') NOT NULL,
    status     ENUM('pendente', 'em_atendimento', 'resolvido') NOT NULL DEFAULT 'pendente',
    resposta   TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tickets_user_status (user_id, status),
    KEY idx_tickets_status (status),
    KEY idx_tickets_created (created_at),
    CONSTRAINT fk_tickets_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- login_attempts: bloqueio temporário após tentativas inválidas.
-- Chave lógica: (email, ip) dentro da janela de tempo.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_attempts (
    id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    email        VARCHAR(150) NOT NULL,
    ip           VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_attempts_lookup (email, ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- audit_logs: rastro de ações. user_id pode ser NULL (login falho / seed).
-- Não há FK para tickets porque o log deve sobreviver à exclusão do registro.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_logs (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NULL,
    acao        VARCHAR(60) NOT NULL,
    entidade    VARCHAR(40) NULL,
    entidade_id INT UNSIGNED NULL,
    detalhe     VARCHAR(255) NULL,
    ip          VARCHAR(45) NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_user (user_id),
    KEY idx_audit_created (created_at),
    CONSTRAINT fk_audit_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
