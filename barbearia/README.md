# Barbearia — sistema completo (PHP + MySQL + app Android)

Agendamento online, painel da equipe, avisos por WhatsApp, financeiro e um **APK nativo** (não é PWA) para o celular da equipe.

## O que tem

**Cliente (site)** — agendamento em 4 passos (serviços → profissional → dia/horário → dados), link pessoal para ver, remarcar e cancelar, arquivo de calendário (.ics), avaliação após o atendimento, galeria, política de privacidade (LGPD).

**Painel (admin / recepção / barbeiro)** — agenda por dia com grade por profissional, lista com filtros, encaixe manual, fechamento de atendimento (forma de pagamento, gorjeta, produtos, cartão fidelidade), clientes com histórico, serviços, barbeiros com horários (2 turnos por dia), folgas e feriados, produtos e estoque, vendas avulsas, caixa, comissões, relatórios com CSV, avaliações, galeria, usuários, auditoria e configurações.

**WhatsApp** — fila com tentativas automáticas e painel de acompanhamento. Mensagens: pedido recebido, confirmação, remarcação, cancelamento, lembrete 24 h e 2 h antes, pedido de avaliação, aniversário, reativação de cliente sumido e campanhas. Todos os textos são editáveis. Horário de silêncio para mensagens de marketing. Só envia para quem aceitou receber.

Provedores: **WhatsApp Cloud API (Meta)**, **Evolution API**, **Z-API**, **webhook próprio** ou **manual** (gera links `wa.me`, sem custo e sem API).

**App Android** — WebView nativo com tela de configuração do servidor, upload de fotos, links externos (WhatsApp, telefone) e **notificações de novos agendamentos/cancelamentos** para a equipe.

## Requisitos

PHP 8.1+ (testado na 8.3) com `pdo_mysql`, `gd`, `mbstring`, `sodium`, `curl`; MySQL 5.7+/8 ou MariaDB 10.4+; Apache (`.htaccess` incluso) ou Nginx (`deploy/nginx.conf`). **Aponte o domínio para a pasta `public/`.** Use HTTPS.

## Instalar

**Pelo navegador:** envie os arquivos, crie um banco MySQL vazio e abra `https://seudominio/instalar`.

**Pelo terminal:**

```bash
cd barbearia
php bin/install.php --demo     # --demo cria serviços, barbeiros e clientes de exemplo
```

Depois entre em `/login` com o e-mail e a senha informados. Esqueceu a senha: `php bin/reset-password.php`.

## Cron (obrigatório para lembretes e envio)

```bash
crontab -e
# cole as linhas de deploy/crontab.txt (ajuste o caminho)
* * * * * php /var/www/barbearia/bin/cron.php >/dev/null 2>&1
30 3 * * * php /var/www/barbearia/bin/backup.php >/dev/null 2>&1
```

Hospedagem sem cron? Defina `CRON_TOKEN` no `.env` e peça a um serviço externo (ex.: cron-job.org) para abrir `https://seudominio/cron/SEU_TOKEN` a cada minuto. O painel mostra se o cron está rodando.

## Configurar o WhatsApp

Painel → **WhatsApp → Configurar** → escolha o provedor, preencha e use **Enviar teste**.

| Provedor | O que precisa |
|---|---|
| Cloud API (Meta) | Phone Number ID, token permanente. Fora da janela de 24 h a Meta exige **modelos aprovados**: informe o nome do modelo aprovado de cada mensagem em **WhatsApp → Modelos**; sem modelo, vai texto livre. |
| Evolution API | URL do servidor, nome da instância e apikey (v2). |
| Z-API | ID da instância, token e Client-Token. |
| Webhook | URL que recebe `POST {"phone": "5511999998888", "message": "..."}`; cabeçalho `Authorization` opcional. |
| Manual | Nada. As mensagens ficam na fila com botão "Abrir no WhatsApp". |

Os tokens ficam criptografados no banco (libsodium, chave `APP_KEY`). **Não perca o `.env`**: sem a `APP_KEY` os tokens salvos não podem ser lidos.

## Gerar o APK

O APK é compilado no GitHub Actions (não precisa instalar nada):

1. No GitHub: **Actions → "Barbearia (testes + APK)" → Run workflow**. Preencha `server_url` (endereço do seu sistema) e `app_name`.
2. Quando terminar, baixe o artefato **barbearia-apk** (`barbearia.apk`).
3. Envie ao celular, abra o arquivo e permita "instalar de fontes desconhecidas".

Sem preencher a URL, o app pergunta o endereço na primeira abertura (e valida em `/api/ping`).

**APK assinado (para atualizar por cima de versões anteriores):** gere uma chave uma única vez e cadastre nos *Secrets* do repositório:

```bash
keytool -genkeypair -v -keystore barbearia.jks -alias barbearia -keyalg RSA -keysize 2048 -validity 10000
base64 -w0 barbearia.jks     # copie para ANDROID_KEYSTORE_BASE64
```

Secrets: `ANDROID_KEYSTORE_BASE64`, `ANDROID_KEYSTORE_PASSWORD`, `ANDROID_KEY_ALIAS`, `ANDROID_KEY_PASSWORD`. Sem eles, o workflow gera APK de debug (instala normalmente, mas a assinatura muda a cada build). **Guarde o .jks em lugar seguro.**

**Compilar localmente** (JDK 17 + Android SDK): 

```bash
cd android && ./gradlew assembleDebug -PserverUrl=https://barbearia.seudominio.com.br
# saída: android/app/build/outputs/apk/debug/app-debug.apk
```

**Notificações:** o app consulta o servidor enquanto está aberto (a cada 30 s) e em segundo plano a cada ~15 min (limite do Android para tarefas periódicas sem serviço permanente). Entre no painel uma vez no app para ativar. Em alguns aparelhos (Xiaomi, Samsung) desative a economia de bateria para o app.

## Papéis

| Papel | Acesso |
|---|---|
| Administrador | Tudo, inclusive financeiro, relatórios, usuários e configurações |
| Recepção | Agenda, clientes, WhatsApp, produtos e vendas; sem financeiro/relatórios/configurações |
| Barbeiro | Sua própria agenda e clientes |

## Segurança

Senhas Argon2id, limite de tentativas de login, CSRF em todos os POSTs, consultas preparadas (PDO), CSP sem JavaScript inline, cookie de sessão `__Host-` sob HTTPS, uploads reencodados e fora de execução, tokens de WhatsApp criptografados, links de cliente com token de 160 bits, auditoria das ações. Defina `TRUST_PROXY=1` atrás de Cloudflare/Nginx. Faça backup (`bin/backup.php`) e mantenha o `.env` fora do repositório.

## Testes

```bash
# use um banco só para testes: o nome PRECISA conter "test" (ele é apagado)
DB_NAME=barbearia_test php tests/run.php
```

Cobrem telefones, horários livres, folgas, agendamento sem duplicidade (inclusive 6 reservas simultâneas), mensagens e gatilhos, lembretes, os 4 provedores de WhatsApp contra um servidor falso, fila com tentativas, fechamento, estoque, comissão e fidelidade. O CI roda tudo e compila o APK a cada push.

## Estrutura

```
app/        Core (roteador, sessão, CSRF…), Models, Services (agenda, WhatsApp, financeiro…), Controllers, Views
public/     index.php, assets, uploads
database/   schema.sql
bin/        install, cron, backup, reset-password
android/    projeto Gradle do APK (Java, sem dependências externas)
deploy/     nginx.conf, crontab.txt
tests/      run.php
```
