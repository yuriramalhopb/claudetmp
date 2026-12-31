# Meu Rastreador (branch temporário)

Grava a rota diária de celulares Android em um banco de dados e mostra no mapa.

- `android/` — o app (APK pronto em `android/saida/meu-trajeto.apk`)
- `servidor/` — recebe os pontos e mostra o mapa (PHP 8.1+, SQLite ou MySQL)

## 1. Servidor (hospedagem com PHP e HTTPS)

1. Envie o **conteúdo** de `servidor/` para a hospedagem. Ideal: um subdomínio apontando para a pasta `public/`.
2. Copie `config.example.php` para `config.php` e defina uma **senha com 8 caracteres ou mais**.
3. Deixe a pasta `data/` com permissão de escrita (o banco SQLite é criado sozinho).
4. Abra `https://seu-endereco/` no navegador — cai na tela de **Entrar**, digite `eu` e a senha.
   (Se não cair nessa tela sozinho, abra `https://seu-endereco/login.php` direto; depende do Apache
   e do `.htaccess`, que o servidor embutido de testes não reproduz.)

Para MySQL, troque as linhas `dsn`, `db_user` e `db_pass` no `config.php`; a tabela é criada sozinha.

Se não usar Apache (o `.htaccess` não vale no Nginx), aponte o site **somente** para `public/`.

## Viagens compartilháveis (trilhas, passeios)

No painel, dentro de um dia, tem **"Viagens compartilháveis"**:

- **Começar agora**: dá nome (ex.: "Trilha do Sítio") e começa a marcar dali para frente, sem mexer na
  gravação do dia inteiro, que continua normal e separada. Enquanto não clicar em **Encerrar**, quem tiver
  o link vê o trajeto **ao vivo** (atualiza sozinho a cada 15 s), sem precisar de login nenhum.
- **Compartilhar um trecho que já passou hoje**: para quando esqueceu de clicar em "Começar" — escolhe um
  horário de início e fim do próprio dia e gera o link do mesmo jeito, só que fixo (não ao vivo).
- Cada link é só daquele trecho específico — nunca mostra o resto do dia nem outras pessoas.
- **Remover** apaga o link (quem já tiver aberto deixa de conseguir ver).
- Funciona normalmente mesmo que o celular fique sem internet durante o trajeto: os pontos têm o horário
  de quando foram capturados, não de quando chegaram ao servidor, então completam a viagem assim que a
  fila for enviada.

## O painel

Lista das pessoas com a última posição e bateria (visão do administrador), indicadores do dia, gráfico dos últimos 7 dias,
linha do tempo de paradas e deslocamentos, repetição do trajeto no mapa, tema claro/escuro e exportação em GPX.

## Backup

O administrador toca em **Backup** (no navegador, não dentro do app) e baixa o banco inteiro: `.sql` no MySQL ou `.sqlite`
no SQLite. Faça isso de tempos em tempos e guarde o arquivo em lugar seguro, pois ele contém todas as rotas e as senhas
cifradas. No MySQL, para restaurar, importe o `.sql` pelo phpMyAdmin (ele **substitui** as tabelas atuais).

## Várias pessoas

O login do `config.php` é sempre **administrador**. Ele abre o mapa, toca em **Pessoas** e cadastra cada um com usuário e senha —
e pode marcar "Também é administrador" para dar o mesmo acesso a outra pessoa, diretamente pelo banco de dados.
No mapa, um administrador escolhe de quem quer ver a rota; quem não é administrador vê somente a própria.
Todos instalam o mesmo APK e entram com o seu usuário (um usuário por celular).

Avise cada pessoa de que o administrador vê a rota dela e peça o consentimento antes de cadastrar.

**Login:** é feito por sessão (cookie), com uma tela própria em `login.php` — não é mais a caixinha
do navegador. O botão **Sair** agora funciona de verdade (sem nenhuma caixinha aparecendo), e bloquear
ou excluir alguém encerra a sessão dela na hora, mesmo que já estivesse com o painel aberto.

## 2. Celular

1. Copie o APK para o celular, abra e permita "instalar apps desconhecidos". O Play Protect pode alertar, porque o app não vem da Play Store.
2. Preencha o endereço (ex.: `https://seu-endereco`), usuário e senha. Toque em **Salvar e iniciar** e permita a localização **precisa**.
3. Toque em **1. Permitir localização o tempo todo** → Permissões → Local → Permitir o tempo todo. Necessário para voltar a gravar depois de reiniciar o celular.
4. Toque em **2. Não economizar bateria**. Em Xiaomi, Samsung, Huawei etc., ative também o "início automático" ou remova o app das listas de suspensão.
5. Se quiser, preencha um **PIN** antes de "Salvar e iniciar": depois disso, **abrir o app** e **parar a gravação** vão pedir esse PIN. **Isso não impede desinstalar o app pelo Android** (Ajustes > Apps) — só protege o que é feito de dentro do próprio app.

O botão **Ver mapa** abre a rota do dia dentro do app (precisa do servidor no ar e de internet).

**Frequência:** um ponto no mínimo a cada 15 segundos, depois de 20 metros de movimento; parado, só o sinal periódico.
Os dois valores podem ser mudados no app. Com distância 0, envia também parado, gastando mais bateria.

Uma notificação fica fixa enquanto grava e mostra o último envio. Sem internet, os pontos ficam numa fila no celular
e são enviados assim que a conexão volta. Parado, o app manda um sinal a cada 5 a 10 minutos, e o mesmo alarme religa
a gravação se o Android a encerrar (para isso faça os passos 3 e 4).

Na página **Pessoas**, o administrador pode escolher o modo de cada celular (econômico, normal ou detalhado).
O app aplica no próximo envio e mostra na tela que o modo foi definido pelo administrador.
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
