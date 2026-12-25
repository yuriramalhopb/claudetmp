# Encurtador (versão nova, sobre o banco do YOURLS)

PHP 8.1+ (pdo_mysql, mbstring), MySQL/MariaDB e Apache com mod_rewrite. Sem framework e sem composer.

## Instalar (faça backup do banco antes)

```bash
mysql -u root -p NOME_DO_BANCO < sql/01_tabelas_novas.sql
```
```bash
mysql -u root -p NOME_DO_BANCO < sql/02_indices_opcionais.sql
```
Edite `sql/03_protecao_sem_apagar.sql` (troque `NOME_DO_BANCO` e a senha):
```bash
mysql -u root -p NOME_DO_BANCO < sql/03_protecao_sem_apagar.sql
```
```bash
cp .env.example .env && chmod 640 .env && nano .env
```
```bash
php bin/verificar.php
```
Traz os usuários do sistema antigo (mesmas senhas):
```bash
php bin/usuario.php importar /caminho/antigo/user/config.php
```

`public/` é a pasta do site. `app/` e `.env` ficam fora dela.
No ISPConfig: conteúdo de `public/` em `web/`, e `app/`, `bin/` e `.env` em `private/` (ficando `private/app`, `private/bin`, `private/.env`).

## .env que importa

- `PROXIES_CONFIAVEIS`: IP do proxy/balanceador. Sem isso, atrás de proxy todo acesso aparece com o IP dele.
  O rodapé do painel mostra "Seu IP" para conferir.
- `REDES_PERMITIDAS`: redes que abrem login e painel (o redirecionamento é sempre público).

Se o MySQL usar log binário, o script 03 pode exigir `log_bin_trust_function_creators=1`.

## Endereços

`/` encurtar · `/_/painel` · `/_/urls` · `/_/acessos` · `/_/auditoria` · `/_/usuarios` · `/{chave}` redireciona

## Banco

Usa como estão: `yourls_url`, `yourls_log`, `yourls_options`.
Novas: `lnk_usuario`, `lnk_regra`, `lnk_auditoria`, `lnk_acesso_ip`. Nenhuma coluna existente muda.

## Código

`app/src`: `Nucleo` (app, banco, requisição, sessão, telas), `Rede` (IP real), `Auth`, `Links`,
`Acesso`, `Auditoria`, `Controle` (um controller por área). Telas em `app/views`.
QR Code: phpqrcode (LGPL) em `app/lib`.

## Testes (MariaDB local; cria e apaga só o banco `lnk_teste`)

```bash
tests/teste.sh
```
