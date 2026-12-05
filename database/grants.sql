-- Recomendado: o usuário da aplicação NÃO pode alterar nem apagar a trilha de auditoria.
-- Ajuste o nome do usuário/host/banco.
GRANT SELECT, INSERT, UPDATE, DELETE ON alterarad.* TO 'alterarad'@'%';
REVOKE UPDATE, DELETE ON alterarad.audit_log FROM 'alterarad'@'%';
FLUSH PRIVILEGES;
