# Meu Rastreador (branch temporário)

Grava a rota diária de celulares Android em um banco de dados e mostra no mapa.

- `android/` — o app (APK pronto em `android/saida/meu-rastreador.apk`)
- `servidor/` — recebe os pontos e mostra o mapa (PHP 8.1+, SQLite ou MySQL)

## 1. Servidor (hospedagem com PHP e HTTPS)

1. Envie o **conteúdo** de `servidor/` para a hospedagem. Ideal: um subdomínio apontando para a pasta `public/`.
2. Copie `config.example.php` para `config.php` e defina uma **senha com 16 caracteres ou mais**.
3. Deixe a pasta `data/` com permissão de escrita (o banco SQLite é criado sozinho).
4. Abra `https://seu-endereco/` no navegador e entre com `eu` e a senha.

Para MySQL, troque as linhas `dsn`, `db_user` e `db_pass` no `config.php`; a tabela é criada sozinha.

Se não usar Apache (o `.htaccess` não vale no Nginx), aponte o site **somente** para `public/`.

## Várias pessoas

O login do `config.php` é o **administrador**. Ele abre o mapa, toca em **Pessoas** e cadastra cada um com usuário e senha.
No mapa, o administrador escolhe de quem quer ver a rota; cada pessoa vê somente a própria.
Todos instalam o mesmo APK e entram com o seu usuário (um usuário por celular).

Avise cada pessoa de que o administrador vê a rota dela e peça o consentimento antes de cadastrar.

## 2. Celular

1. Copie o APK para o celular, abra e permita "instalar apps desconhecidos". O Play Protect pode alertar, porque o app não vem da Play Store.
2. Preencha o endereço (ex.: `https://seu-endereco`), usuário e senha. Toque em **Salvar e iniciar** e permita a localização **precisa**.
3. Toque em **1. Permitir localização o tempo todo** → Permissões → Local → Permitir o tempo todo. Necessário para voltar a gravar depois de reiniciar o celular.
4. Toque em **2. Não economizar bateria**. Em Xiaomi, Samsung, Huawei etc., ative também o "início automático" ou remova o app das listas de suspensão.

O botão **Ver mapa** abre a rota do dia dentro do app (precisa do servidor no ar e de internet).

**Frequência:** um ponto no mínimo a cada 15 segundos, e só depois de 20 metros de movimento; parado, não envia.
Os dois valores podem ser mudados no app. Com distância 0, envia também parado, gastando mais bateria.

Uma notificação fica fixa enquanto grava. Sem internet, os pontos ficam numa fila no celular e são enviados depois.
Para mudar o endereço ou a senha, toque em **Parar gravação** primeiro.

## Como a rota é calculada

Pontos com erro acima de 100 m e saltos impossíveis são ignorados; movimentos menores que 30 m não contam (tremida do GPS);
5 minutos no mesmo lugar viram uma parada; um buraco sem sinal não é ligado em linha reta. Os limites estão em `servidor/src/rota.php`.

## Testes e compilação

```bash
php servidor/tests/teste.php   # servidor, de ponta a ponta
./android/compilar.sh          # gera o APK (dependências no topo do script)
```

O APK foi compilado e o código de envio testado no computador, mas **o app ainda não rodou em um celular ou emulador**.

Localização é dado pessoal sensível (LGPD): instale apenas com o conhecimento e o consentimento de quem usa o aparelho.
