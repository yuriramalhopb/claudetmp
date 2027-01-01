# Ducks GPS (Android)

Aplicativo próprio da turma para **gravar trilhas** com a tela apagada e enviar para o site.
É separado do app do site (pasta `android/`).

## O que faz
- Entra com o **mesmo login e senha do site** (e o código do autenticador, se a conta usar).
- Você dá o nome, toca em **Iniciar**, e no fim em **Finalizar** e **Enviar**.
- Sem sinal, a trilha fica no celular para enviar depois.
- **Compartilha o GPX** com outros aplicativos (Wikiloc, Strava, OsmAnd, WhatsApp...).
- **Recebe GPX** de outros aplicativos: em "Compartilhar", escolha *Ducks GPS*.

## Requisitos
- Android 8 ou mais novo.
- O site precisa estar em **HTTPS**. O app não envia senha por conexão sem criptografia.

## Gerar o APK
O GitHub gera sozinho: **Actions → "App Ducks GPS"**. Baixe o arquivo em *Artifacts*, descompacte e
abra o `.apk` no celular (é preciso permitir "instalar apps desconhecidos").

Para o endereço do site já vir preenchido, crie em **Settings → Secrets and variables → Actions →
Variables** a variável `DUCKS_SITE_URL` (ex.: `https://seu-dominio.com.br`).

### Chave de assinatura (para atualizar sem desinstalar)
Sem chave própria, cada versão é assinada com uma chave temporária e o Android **não deixa instalar
por cima** da anterior (é preciso desinstalar, o que apaga as trilhas ainda não enviadas).
Para resolver, crie a chave uma vez e cadastre os mesmos segredos descritos em `android/README.md`:
`ANDROID_KEYSTORE_BASE64`, `ANDROID_KEYSTORE_PASSWORD`, `ANDROID_KEY_PASSWORD`, `ANDROID_KEY_ALIAS`.

## No servidor
Basta atualizar o código (`git pull`): o site cria as tabelas novas sozinho no primeiro acesso.
Opcional no `.env`: `ANDROID_GPS_APK_URL` (link do APK, mostrado em "Enviar trilha") e
`TRAIL_TRIM_METERS` (metros escondidos na partida e na chegada; padrão 200).
