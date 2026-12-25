-- SÓ para quem já rodou o 01 da primeira versão. Instalação nova não precisa.
-- Rode antes o 01 de novo (ele cria apenas as tabelas que faltam). Mexe somente em tabelas lnk_.
ALTER TABLE lnk_usuario
  ADD COLUMN totp_segredo VARCHAR(255) NULL,
  ADD COLUMN totp_ultimo BIGINT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE lnk_auditoria
  MODIFY detalhes MEDIUMTEXT NULL,
  ADD COLUMN selo_anterior CHAR(64) NULL,
  ADD COLUMN selo CHAR(64) NULL,
  ADD INDEX ix_usuario (usuario, acao);

-- Opcional, se já tinha rodado o 02 (relatórios mais rápidos):
-- ALTER TABLE yourls_log DROP INDEX ix_click_time, ADD INDEX ix_click_time (click_time, shorturl, ip_address), ALGORITHM=INPLACE, LOCK=NONE;

-- Se já tinha rodado o 03 (troque NOME_DO_BANCO):
CREATE TRIGGER lnk_acesso_robo_sem_delete BEFORE DELETE ON lnk_acesso_robo FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Registro de acesso: exclusao proibida';
CREATE TRIGGER lnk_acesso_robo_sem_update BEFORE UPDATE ON lnk_acesso_robo FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Registro de acesso: alteracao proibida';
CREATE TRIGGER lnk_token_sem_delete BEFORE DELETE ON lnk_token FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tokens: desative em vez de apagar';
CREATE TRIGGER lnk_topo_sem_delete BEFORE DELETE ON lnk_auditoria_topo FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Auditoria: exclusao proibida';
GRANT SELECT, UPDATE         ON NOME_DO_BANCO.lnk_auditoria_topo TO 'lnk_app'@'%';
GRANT SELECT, INSERT         ON NOME_DO_BANCO.lnk_acesso_robo    TO 'lnk_app'@'%';
GRANT SELECT, INSERT, UPDATE ON NOME_DO_BANCO.lnk_token          TO 'lnk_app'@'%';
