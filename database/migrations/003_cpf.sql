-- CPF do trilheiro. Guardado criptografado (APP_KEY); o hash HMAC só serve para impedir cadastro duplicado.
ALTER TABLE users
  ADD COLUMN cpf_enc VARCHAR(255) NULL AFTER email,
  ADD COLUMN cpf_hash CHAR(64) NULL AFTER cpf_enc,
  ADD COLUMN cpf_verified_at DATETIME NULL AFTER cpf_hash,
  ADD UNIQUE KEY uq_users_cpf_hash (cpf_hash);
