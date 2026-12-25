-- Só CRIA tabelas novas. Não altera, não converte e não apaga nada do banco atual.
CREATE TABLE IF NOT EXISTS lnk_usuario (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  login         VARCHAR(64)  NOT NULL,
  senha_hash    VARCHAR(255) NOT NULL,
  perfil        ENUM('admin','usuario') NOT NULL DEFAULT 'usuario',
  ativo         TINYINT(1)   NOT NULL DEFAULT 1,
  criado_em     DATETIME     NOT NULL,
  ultimo_login  DATETIME     NULL,
  totp_segredo  VARCHAR(255) NULL,                 -- segundo fator, cifrado
  totp_ultimo   BIGINT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uk_login (login)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bloqueios e inativações (fim NULL = sem prazo).
CREATE TABLE IF NOT EXISTS lnk_regra (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  keyword       VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  tipo          ENUM('bloqueio','inativacao') NOT NULL,
  inicio        DATETIME     NOT NULL,
  fim           DATETIME     NULL,
  motivo        VARCHAR(255) NOT NULL DEFAULT '',
  criado_por    VARCHAR(64)  NOT NULL DEFAULT '',
  criado_em     DATETIME     NOT NULL,
  encerrado_em  DATETIME     NULL,
  encerrado_por VARCHAR(64)  NULL,
  KEY ix_keyword (keyword, encerrado_em),
  KEY ix_vigentes (encerrado_em, tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lnk_auditoria (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  data_hora     DATETIME     NOT NULL,
  usuario       VARCHAR(64)  NULL,
  acao          VARCHAR(40)  NOT NULL,
  keyword       VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL,
  ip            VARCHAR(45)  NOT NULL,
  ip_conexao    VARCHAR(45)  NOT NULL,
  cadeia_proxy  VARCHAR(500) NOT NULL DEFAULT '',
  user_agent    VARCHAR(255) NOT NULL DEFAULT '',
  detalhes      MEDIUMTEXT   NULL,
  selo_anterior CHAR(64)     NULL,
  selo          CHAR(64)     NULL,
  KEY ix_usuario (usuario, acao),
  KEY ix_data (data_hora),
  KEY ix_keyword (keyword),
  KEY ix_falhas (acao, ip, data_hora)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Complemento de cada linha do <prefixo>log: de onde a conexão veio de fato.
CREATE TABLE IF NOT EXISTS lnk_acesso_ip (
  click_id      INT          NOT NULL PRIMARY KEY,
  ip_conexao    VARCHAR(45)  NOT NULL,
  cadeia_proxy  VARCHAR(500) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Último selo da auditoria (uma linha só).
CREATE TABLE IF NOT EXISTS lnk_auditoria_topo (
  id          TINYINT  NOT NULL PRIMARY KEY,
  ultimo_selo CHAR(64) NOT NULL DEFAULT '',
  prova       CHAR(64) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO lnk_auditoria_topo (id) VALUES (1);

-- Acessos de robôs e prévias de link: ficam registrados, mas não entram na contagem.
CREATE TABLE IF NOT EXISTS lnk_acesso_robo (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  click_time    DATETIME     NOT NULL,
  shorturl      VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  referrer      VARCHAR(200) NOT NULL,
  user_agent    VARCHAR(255) NOT NULL,
  ip_address    VARCHAR(45)  NOT NULL,
  ip_conexao    VARCHAR(45)  NOT NULL,
  cadeia_proxy  VARCHAR(500) NOT NULL DEFAULT '',
  KEY ix_shorturl (shorturl),
  KEY ix_click_time (click_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lnk_token (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nome        VARCHAR(50)  NOT NULL,
  token_hash  CHAR(64)     NOT NULL,
  ativo       TINYINT(1)   NOT NULL DEFAULT 1,
  criado_por  VARCHAR(64)  NOT NULL,
  criado_em   DATETIME     NOT NULL,
  ultimo_uso  DATETIME     NULL,
  UNIQUE KEY uk_nome (nome),
  UNIQUE KEY uk_hash (token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
