-- O banco passa a recusar exclusões. Rode como administrador do MySQL.
-- Atenção: o sistema ANTIGO também deixa de conseguir apagar URLs.
CREATE TRIGGER lnk_auditoria_sem_delete BEFORE DELETE ON lnk_auditoria FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Auditoria: exclusao proibida';
CREATE TRIGGER lnk_auditoria_sem_update BEFORE UPDATE ON lnk_auditoria FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Auditoria: alteracao proibida';
CREATE TRIGGER lnk_acesso_ip_sem_delete BEFORE DELETE ON lnk_acesso_ip FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Registro de acesso: exclusao proibida';
CREATE TRIGGER lnk_acesso_ip_sem_update BEFORE UPDATE ON lnk_acesso_ip FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Registro de acesso: alteracao proibida';
CREATE TRIGGER lnk_regra_sem_delete BEFORE DELETE ON lnk_regra FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Regras: exclusao proibida';
CREATE TRIGGER lnk_usuario_sem_delete BEFORE DELETE ON lnk_usuario FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Usuarios: desative em vez de apagar';
CREATE TRIGGER lnk_url_sem_delete BEFORE DELETE ON yourls_url FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'URLs: exclusao proibida, use bloquear ou inativar';
CREATE TRIGGER lnk_log_sem_delete BEFORE DELETE ON yourls_log FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Registro de acesso: exclusao proibida';

CREATE TRIGGER lnk_acesso_robo_sem_delete BEFORE DELETE ON lnk_acesso_robo FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Registro de acesso: exclusao proibida';
CREATE TRIGGER lnk_acesso_robo_sem_update BEFORE UPDATE ON lnk_acesso_robo FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Registro de acesso: alteracao proibida';
CREATE TRIGGER lnk_token_sem_delete BEFORE DELETE ON lnk_token FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tokens: desative em vez de apagar';
CREATE TRIGGER lnk_topo_sem_delete BEFORE DELETE ON lnk_auditoria_topo FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Auditoria: exclusao proibida';

-- Usuário da aplicação sem DELETE, DROP, TRUNCATE nem ALTER. Troque a senha e o nome do banco.
CREATE USER 'lnk_app'@'%' IDENTIFIED BY 'TROQUE_ESTA_SENHA';
GRANT SELECT, INSERT, UPDATE ON NOME_DO_BANCO.yourls_url     TO 'lnk_app'@'%';
GRANT SELECT, INSERT         ON NOME_DO_BANCO.yourls_log     TO 'lnk_app'@'%';
GRANT SELECT, UPDATE         ON NOME_DO_BANCO.yourls_options TO 'lnk_app'@'%';
GRANT SELECT, INSERT, UPDATE ON NOME_DO_BANCO.lnk_usuario    TO 'lnk_app'@'%';
GRANT SELECT, INSERT, UPDATE ON NOME_DO_BANCO.lnk_regra      TO 'lnk_app'@'%';
GRANT SELECT, INSERT         ON NOME_DO_BANCO.lnk_auditoria  TO 'lnk_app'@'%';
GRANT SELECT, INSERT         ON NOME_DO_BANCO.lnk_acesso_ip  TO 'lnk_app'@'%';
GRANT SELECT, UPDATE         ON NOME_DO_BANCO.lnk_auditoria_topo TO 'lnk_app'@'%';
GRANT SELECT, INSERT         ON NOME_DO_BANCO.lnk_acesso_robo    TO 'lnk_app'@'%';
GRANT SELECT, INSERT, UPDATE ON NOME_DO_BANCO.lnk_token          TO 'lnk_app'@'%';
