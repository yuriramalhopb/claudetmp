#!/bin/sh
# Cria um banco de TESTE (lnk_teste), sobe o PHP e roda os testes.
# Precisa de um MySQL/MariaDB local com acesso de administrador pelo cliente "mariadb".
set -e
cd "$(dirname "$0")/.."
DB=lnk_teste
mariadb -e "DROP DATABASE IF EXISTS $DB; CREATE DATABASE $DB CHARACTER SET utf8mb4;
            DROP USER IF EXISTS 'lnk_app'@'127.0.0.1'; DROP USER IF EXISTS 'lnk_app'@'localhost';"
mariadb $DB < tests/legado.sql
mariadb $DB < sql/01_tabelas_novas.sql
mariadb $DB < sql/02_indices_opcionais.sql
sed "s/NOME_DO_BANCO\./$DB./g; s/'lnk_app'@'%'/'lnk_app'@'127.0.0.1'/g; s/TROQUE_ESTA_SENHA/senha-de-teste/" \
    sql/03_protecao_sem_apagar.sql | mariadb $DB

CONF=$(mktemp)
cat > "$CONF" <<EOF
<?php
return [
    'SITE_URL' => 'http://127.0.0.1:8088',
    'DB_HOST' => '127.0.0.1',
    'DB_NAME' => '$DB',
    'DB_USER' => 'lnk_app',
    'DB_PASS' => 'senha-de-teste',
    'PROXIES_CONFIAVEIS' => '127.0.0.1',
    'PALAVRAS_RESERVADAS' => 'proibida',
    'APP_CHAVE' => 'chave-somente-para-testes-0123456789abcdef',
    'DOMINIOS_PERMITIDOS' => 'exemplo.jus.br',
];
EOF
# Segunda instância: painel só para a rede interna (lista em array) e site de fora recusado.
CONFR=$(mktemp)
sed "s/8088/8089/; s|^];|    'REDES_PERMITIDAS' => ['10.0.0.0/8'],\n    'DOMINIOS_MODO' => 'recusar',\n];|" "$CONF" > "$CONFR"

PHP_CLI_SERVER_WORKERS=8 LNK_CONFIG="$CONF" php -S 127.0.0.1:8088 -t public tests/router.php >/tmp/lnk-teste.log 2>&1 &
P1=$!
LNK_CONFIG="$CONFR" php -S 127.0.0.1:8089 -t public tests/router.php >/tmp/lnk-teste-redes.log 2>&1 &
P2=$!
trap 'kill $P1 $P2 2>/dev/null; rm -f "$CONF" "$CONFR"' EXIT
sleep 1
LNK_CONFIG="$CONF" php tests/teste.php $DB

# Avisos do PHP vão só para o log do servidor: qualquer um deles é falha.
if grep -hE 'PHP (Warning|Notice|Deprecated|Fatal|Parse)|lnk: ' /tmp/lnk-teste.log /tmp/lnk-teste-redes.log | sed 's/^\[[^]]*\] //' | sort | uniq -c | grep .; then
    echo "FALHA: há erros no log do PHP" >&2
    exit 1
fi
echo "Log do PHP sem avisos."
