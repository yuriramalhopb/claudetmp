# AlterarAD — edição de perfil do Active Directory, com auditoria e aviso por e-mail

Sistema em **PHP 8.1+ (sem framework, sem Composer)** + **MySQL/MariaDB** para o suporte alterar, com segurança, os dados do perfil de usuários do AD
(nome, sobrenome, nome de exibição, **sAMAccountName**, UPN, **e-mail**, telefones, cargo, departamento, endereço, CEP…).

| Grupo no AD | Pode |
|---|---|
| **N2** | consultar e **alterar usuários**; ver auditoria e painel. Contas protegidas e a própria conta ficam bloqueadas; a lista de destinatários aparece **mascarada** (só leitura) |
| **N3** | **acesso total**: tudo do N2 + **gerenciar destinatários dos avisos** (vê os e-mails por extenso, ativa/oculta/remove, e-mail de teste, reenvio) + altera **contas protegidas** e a **própria conta** |
| nenhum dos dois | não entra (e isso gera auditoria + e-mail) |

Quem estiver nos dois grupos vale como **N3**. O pertencimento é lido **no próprio AD** (inclusive grupos aninhados, `LDAP_MATCHING_RULE_IN_CHAIN`) no login e **reconferido a cada 5 min** — saiu do grupo, perde o acesso na hora.

## Telas

| | |
|---|---|
| ![Painel](docs/screenshots/02-painel-claro.png) | ![Painel escuro](docs/screenshots/03b-painel-escuro.png) |
| ![Painel 30 dias, atividade de segurança](docs/screenshots/03-painel-30-dias-seguranca.png) | ![Editar](docs/screenshots/06-editar-usuario.png) |
| ![Auditoria](docs/screenshots/08-auditoria.png) | ![Notificações](docs/screenshots/09-notificacoes.png) |
| ![E-mail](docs/screenshots/10-email-recebido.png) | ![N3 editando conta protegida](docs/screenshots/11-n3-edita-conta-protegida.png) |

**Painel: 6 modelos à escolha** (seletor no topo da tela inicial, `/?modelo=...`; todos usam os mesmos dados, período Hoje / 7 / 30 dias e tema claro/escuro). Navegação por dock flutuante, sem menu lateral.

| Modelo | O que é |
|---|---|
| `grafana` (padrão) | painéis escuros de monitoramento: stat com limite de cor, série temporal com legenda mín/máx/média, medidor de horas fora do expediente, barras de atributos |
| `siem` | busca de eventos (`q=`), histograma empilhado por resultado, campos filtráveis com contagem e lista de eventos brutos `chave=valor` com detalhe expansível |
| `executivo` | relatório em formato de documento (resumo em texto, tabelas, pontos de atenção, conformidade e parecer); botão para imprimir / salvar PDF |
| `agenda` | semana em grade de horas, como calendário: cada alteração no dia e hora em que ocorreu, horário comercial destacado |
| `grafo` | rede radial: operadores no centro, contas alteradas ao redor, espessura = quantidade |
| `tv` | telão de sala de operações: blocos gigantes de status (verde/âmbar/vermelho), relógio e faixa de eventos ao vivo |

Prints (claro e escuro) em `docs/screenshots/modelos/`. Tudo é SVG gerado no servidor, sem bibliotecas JS. Os modelos anteriores (fluxo/Sankey, terminal, kanban, bento, raias, planilha) estão no histórico do git.

Também em `docs/screenshots/`: login, lista e ficha do usuário, N3 gerenciando destinatários (`11b`), N2 com a lista mascarada (`12`) e bloqueado numa conta protegida (`12b`), e acesso negado.

## O que o sistema faz

- **Login com a senha do AD** (bind do próprio usuário; a senha nunca é guardada). Senha vazia é recusada (evita bind anônimo).
- **Edição com lista branca de atributos** (`src/Directory/AttributeCatalog.php`): validação por tipo (e-mail, UPN, sAMAccountName ≤ 20, UF, CEP, telefone), normalização, tamanho máximo do schema do AD.
- **Justificativa obrigatória** (mín. 10 caracteres) + nº de chamado opcional em toda alteração.
- **Proteções**: contas protegidas (`PROTECTED_USERS`) e a própria conta bloqueadas para o N2 (`ALLOW_SELF_EDIT`; o N3 sempre pode, e tudo fica auditado e avisado), troca de logon exige confirmação e checagem de duplicidade, **detecção de edição concorrente** (alguém mexeu depois que você abriu a tela), releitura do AD após gravar para conferir.
- **Auditoria encadeada** (`audit_log`): uma linha por atributo com **de → para**, quem (logon, nome, nível), IP, navegador, motivo, chamado e protocolo. Cada linha tem um **HMAC-SHA256 encadeado** com a anterior: editar ou apagar qualquer linha no banco quebra a cadeia (botão *Verificar integridade* e `bin/verify-audit.php`). Exporta CSV (com proteção contra injeção de fórmula).
- **E-mails de aviso** para os destinatários **cadastrados manualmente** na tela *Notificações*. Cada um pode ser:
  - **Visível** → vai em *Para*;
  - **Oculto (CCO)** → só no envelope SMTP; o endereço **não aparece em nenhum cabeçalho**, nem para os outros destinatários. Nos avisos sobre a própria lista, endereço oculto aparece mascarado.
  - Avisa: usuário alterado, **falha ao gravar no AD**, **acesso negado** (autenticou mas sem grupo), destinatário adicionado/alterado/removido. Logins comuns e consultas ficam só na auditoria.
  - Fila no MySQL (`mail_queue`) com reenvio automático (`bin/send-mail.php` no cron) e botão *Reenviar pendentes*.
- **Segurança web**: PDO com prepared statements, CSRF em todo POST, CSP estrita (sem script/estilo inline), cookies `HttpOnly`/`SameSite`/`__Host-` em HTTPS, limite de tentativas de login por usuário e por IP, expiração por inatividade, escape em toda saída, `ldap_escape` em todos os filtros.

## Instalação

```bash
cp .env.example .env            # edite: banco, LDAP, grupos, e-mail, APP_KEY
mysql -e "CREATE DATABASE alterarad CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php bin/migrate.php
# servidor web apontando para public/  (Apache: public/.htaccess já faz o rewrite)
# cron: */5 * * * * php /var/www/alterarad/bin/send-mail.php
# cron: 0 6 * * * php /var/www/alterarad/bin/verify-audit.php
```

Requisitos: PHP ≥ 8.1 com `pdo_mysql`, `mbstring`, `ldap` (e `intl` opcional). **Use LDAPS (636)**: o AD só aceita alterações de certos atributos em canal seguro.

### No Active Directory

1. Crie os grupos **N2** e **N3** e ponha os DNs em `LDAP_GROUP_N2` / `LDAP_GROUP_N3`.
2. Crie uma **conta de serviço** (`LDAP_SERVICE_USER`) e **delegue** na OU dos usuários só *Ler* tudo + *Gravar* nos atributos do catálogo
   (`givenName, sn, displayName, initials, sAMAccountName, userPrincipalName, mail, telephoneNumber, mobile, title, department, company, physicalDeliveryOfficeName, employeeID, description, streetAddress, l, st, postalCode`). Nada de Domain Admin.
3. Se a CA for interna: `LDAP_CA_FILE=/caminho/ca.pem` (não desligue `LDAP_TLS_VERIFY` em produção).

### No MySQL

Rode `database/grants.sql` (ajustando usuário/host): a aplicação **não** recebe `UPDATE/DELETE` em `audit_log`.

## Demonstração (sem AD)

```bash
# .env: APP_ENV=development, AD_DRIVER=mock, DEMO_PASSWORD=Demo@2026
php bin/migrate.php && php bin/seed-demo.php
php -S 127.0.0.1:8080 -t public public/router.php
```
Entre com `carla.nunes` (N2) ou `rafael.lima` (N3, acesso total). O "AD de mentira" fica em MySQL (`demo_ad_users`); o modo `mock` **recusa rodar com `APP_ENV=production`**. Com `MAIL_DRIVER=log` os e-mails vão para `storage/mails/*.eml`.

## Testes

```bash
DB_NAME=alterarad_test AD_DRIVER=mock APP_KEY=teste php tests/run.php
```
47 verificações (validação, N2/N3 e o que cada um pode, cadeia de auditoria e adulteração, CCO fora dos cabeçalhos, edição concorrente, conta protegida, falha do AD…). O banco precisa terminar em `_test`. CI no GitHub Actions com MySQL 8.

## Limites conhecidos

- O driver **LDAP real (`LdapDirectory`) não foi exercitado contra um AD de verdade** nesta entrega; toda a lógica foi testada com o driver de demonstração. Faça o primeiro teste num usuário de laboratório.
- Não altera senha, OU, grupos nem habilita/desabilita contas (fora do escopo). Alterar o `sAMAccountName` não renomeia o CN/DN.
- A busca devolve até 500 usuários por consulta (refine o filtro).
