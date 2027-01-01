-- Trilhas gravadas pelos trilheiros (app Android ou arquivo GPX) e tokens do app.
CREATE TABLE IF NOT EXISTS trails (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  description VARCHAR(1000) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'pending',
  source VARCHAR(10) NOT NULL DEFAULT 'app',
  client_id VARCHAR(36) NULL,
  recorded_at DATETIME NOT NULL,
  duration_s INT UNSIGNED NULL,
  moving_s INT UNSIGNED NULL,
  km DECIMAL(8,2) NOT NULL,
  elevation INT UNSIGNED NOT NULL DEFAULT 0,
  track_json MEDIUMTEXT NOT NULL,
  created_at DATETIME NOT NULL,
  approved_at DATETIME NULL,
  approved_by INT UNSIGNED NULL,
  UNIQUE KEY uq_trail_client (user_id, client_id),
  KEY idx_trail_status (status, recorded_at),
  CONSTRAINT fk_trail_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS api_tokens (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  session_version INT UNSIGNED NOT NULL,
  device VARCHAR(80) NULL,
  last_used_at DATETIME NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_api_token (token_hash),
  KEY idx_api_user (user_id),
  CONSTRAINT fk_api_token_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
