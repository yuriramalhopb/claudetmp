-- AlterarAD - schema MySQL 5.7+/8 / MariaDB 10.3+  (utf8mb4 / InnoDB)
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS audit_log (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  created_at   DATETIME NOT NULL,
  change_id    CHAR(26) NULL,                       -- agrupa os atributos de uma mesma gravação
  action       VARCHAR(40) NOT NULL,                -- login.ok, login.falha, acesso.negado, usuario.alterado, usuario.falha, destinatario.*, ...
  result       ENUM('ok','erro','negado') NOT NULL DEFAULT 'ok',
  actor_sam    VARCHAR(64) NOT NULL,
  actor_name   VARCHAR(256) NOT NULL DEFAULT '',
  actor_level  VARCHAR(8) NOT NULL DEFAULT '',
  target_sam   VARCHAR(64) NULL,
  target_dn    VARCHAR(512) NULL,
  attribute    VARCHAR(64) NULL,
  old_value    TEXT NULL,
  new_value    TEXT NULL,
  reason       VARCHAR(500) NULL,
  ticket       VARCHAR(40) NULL,
  detail       VARCHAR(500) NULL,
  ip           VARCHAR(45) NOT NULL DEFAULT '',
  user_agent   VARCHAR(255) NOT NULL DEFAULT '',
  prev_hash    CHAR(64) NOT NULL,
  row_hash     CHAR(64) NOT NULL,
  KEY ix_created (created_at),
  KEY ix_action (action, created_at),
  KEY ix_target (target_sam, created_at),
  KEY ix_actor (actor_sam, created_at),
  KEY ix_change (change_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notify_recipients (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(120) NOT NULL,
  email       VARCHAR(190) NOT NULL,
  hidden      TINYINT(1) NOT NULL DEFAULT 0,        -- 1 = oculto (CCO/BCC): ninguém vê o endereço no e-mail
  active      TINYINT(1) NOT NULL DEFAULT 1,
  created_by  VARCHAR(64) NOT NULL,
  created_at  DATETIME NOT NULL,
  UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mail_queue (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  change_id   CHAR(26) NULL,
  event       VARCHAR(40) NOT NULL,
  to_addrs    TEXT NOT NULL,                        -- JSON: destinatários visíveis
  bcc_addrs   TEXT NOT NULL,                        -- JSON: destinatários ocultos
  subject     VARCHAR(255) NOT NULL,
  body_html   MEDIUMTEXT NOT NULL,
  body_text   MEDIUMTEXT NOT NULL,
  status      ENUM('pending','sent','failed') NOT NULL DEFAULT 'pending',
  attempts    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_error  VARCHAR(500) NULL,
  created_at  DATETIME NOT NULL,
  sent_at     DATETIME NULL,
  KEY ix_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ip          VARCHAR(45) NOT NULL,
  login       VARCHAR(190) NOT NULL,
  ok          TINYINT(1) NOT NULL,
  created_at  DATETIME NOT NULL,
  KEY ix_ip (ip, created_at),
  KEY ix_login (login, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_cache (
  k          VARCHAR(80) NOT NULL PRIMARY KEY,
  v          MEDIUMTEXT NOT NULL,
  expires_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sessões em MySQL (várias réplicas/pods compartilham o login)
CREATE TABLE IF NOT EXISTS app_sessions (
  id         VARCHAR(128) NOT NULL PRIMARY KEY,
  data       MEDIUMBLOB NOT NULL,
  updated_at INT UNSIGNED NOT NULL,
  KEY ix_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Somente AD_DRIVER=mock (demonstração): "AD de mentira" guardado em MySQL
CREATE TABLE IF NOT EXISTS demo_ad_users (
  sam      VARCHAR(20) NOT NULL PRIMARY KEY,
  dn       VARCHAR(512) NOT NULL,
  enabled  TINYINT(1) NOT NULL DEFAULT 1,
  attrs    JSON NOT NULL,
  groups_  JSON NOT NULL,
  created  DATETIME NOT NULL,
  changed  DATETIME NOT NULL,
  last_logon DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
