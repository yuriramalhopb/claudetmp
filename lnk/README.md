# Encurtador (versão nova, sobre o banco do YOURLS)

PHP 8.1+ (pdo_mysql, mbstring, openssl), MySQL/MariaDB e Apache com mod_rewrite. Sem framework e sem composer.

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
cp config.exemplo.php config.php && chown root:www-data config.php && chmod 640 config.php && nano config.php
```
Gere a `APP_CHAVE` e cole no `config.php` (guarde uma cópia: sem ela a auditoria não confere):
```bash
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```
```bash
php bin/verificar.php
```
Traz os usuários do sistema antigo (mesmas senhas):
```bash
php bin/usuario.php importar /caminho/antigo/user/config.php
```

`public/` é a pasta do site. `app/` e `config.php` ficam fora dela.
No ISPConfig: conteúdo de `public/` em `web/`, e `app/`, `bin/` e `config.php` em `private/` (ficando `private/app`, `private/bin`, `private/config.php`).

## Atualizar da primeira versão

Só para quem já tinha rodado o script 01 antes. Faça backup, rode de novo o 01 (cria o que falta),
depois o 04 (troque `NOME_DO_BANCO`), e crie o `config.php` a partir do `config.exemplo.php`.
```bash
mysql -u root -p NOME_DO_BANCO < sql/01_tabelas_novas.sql
```
```bash
mysql -u root -p NOME_DO_BANCO < sql/04_atualizar_da_primeira_versao.sql
```

## O que importa no config.php

- `PROXIES_CONFIAVEIS`: IP do proxy/balanceador. Sem isso, atrás de proxy todo acesso aparece com o IP dele.
  O rodapé do painel mostra "Seu IP" para conferir.
- `REDES_PERMITIDAS`: redes que abrem login, painel e API (o redirecionamento é sempre público).
- `DOMINIOS_PERMITIDOS` / `DOMINIOS_MODO`: sites de fora dessa lista pedem confirmação (`avisar`) ou são recusados (`recusar`).
- `APP_CHAVE`: obrigatória. Não mude depois de em uso.

Se o MySQL usar log binário, o script 03 pode exigir `log_bin_trust_function_creators=1`.

## Endereços

`/` encurtar · `/_/meus` · `/_/painel` · `/_/urls` · `/_/acessos` · `/_/relatorio` · `/_/auditoria` · `/_/usuarios` · `/_/tokens` (API) · `/{chave}` redireciona

## Painel e QR code

O painel, o relatório e cada URL mostram origem, aparelho, navegador, sistema e horário dos acessos,
calculados do log que já existe. O QR code de cada link pode ser baixado em PNG ou SVG.

## Quem criou e quem acessou

**Perfis:** o *usuário* cria links e edita ou exclui só os que ele criou (tela **Meus links**). O *administrador* faz tudo, em qualquer link.
"Excluir" tira o link do ar sem apagar nada; o administrador restaura na página do link. Links do sistema antigo não têm dono: só o administrador altera.

A página de cada link mostra quem criou (usuário, data e IP), quem mexeu nele e quem acessou (IP, aparelho,
navegador e origem). A lista de URLs filtra por quem criou. Links do sistema antigo têm só o IP de criação.
O acesso é público: o sistema identifica o IP, não a pessoa.

## Auditoria assinada

Cada registro é assinado junto com o anterior. Conferir pelo botão na tela de auditoria ou no terminal
(sai com código 1 se houver problema, bom para o cron):
```bash
php bin/auditoria.php
```
Limite: quem tem a `APP_CHAVE` e acesso total ao banco consegue refazer a corrente. `AUDITORIA_SYSLOG=1`
manda cada selo para o syslog, de preferência repassado a outro servidor, como prova independente.

## API

Crie um token em `/_/tokens` (um por sistema). Exemplos de uso na própria tela.
`POST /_/api/encurtar` (url, keyword, titulo, valida_ate, confirmar) e `GET /_/api/url?k=chave`.
Não é compatível com o `yourls-api.php` antigo: quem usa a API antiga precisa ser ajustado.

## Robôs e prévias

WhatsApp, buscadores e afins são redirecionados, mas vão para "Robôs e prévias" e não somam na contagem.
Os números novos tendem a ser menores que os do sistema antigo.

## Banco

Usa como estão: `yourls_url`, `yourls_log`, `yourls_options`.
Novas: `lnk_usuario`, `lnk_regra`, `lnk_auditoria`, `lnk_auditoria_topo`, `lnk_acesso_ip`, `lnk_acesso_robo`, `lnk_token`.
Nenhuma coluna existente muda.

## Código

`app/src`: `Nucleo` (app, banco, requisição, sessão, telas), `Rede` (IP real), `Seguranca`, `Auth`, `Links`,
`Acesso`, `Auditoria`, `Relatorio`, `Controle` (um controller por área). Telas em `app/views`.
QR Code: phpqrcode (LGPL) em `app/lib`.

## Testes (MariaDB local; cria e apaga só o banco `lnk_teste`)

```bash
tests/teste.sh
```
