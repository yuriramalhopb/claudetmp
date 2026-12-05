#!/bin/sh
# Prepara diretórios graváveis e (opcional) migra o banco antes de iniciar o Apache.
#   AUTO_MIGRATE=true   cria/atualiza as tabelas (espera o MySQL ficar pronto)
#   SEED_DEMO=once      só com AD_DRIVER=mock e APP_ENV!=production: carrega dados de demonstração se o banco estiver vazio
set -e
mkdir -p "${APACHE_RUN_DIR:-/tmp/apache2}" "${APACHE_LOCK_DIR:-/tmp/apache2-lock}" "${MAIL_LOG_DIR:-/tmp/mails}"

if [ "${AUTO_MIGRATE:-false}" = "true" ]; then
  i=0
  until php /var/www/html/bin/migrate.php; do
    i=$((i + 1))
    [ "$i" -ge 60 ] && { echo "MySQL indisponível após 60 tentativas" >&2; exit 1; }
    echo "aguardando o MySQL ($i/60)..." >&2
    sleep 2
  done
fi

if [ "${SEED_DEMO:-}" = "once" ]; then
  n=$(php -r 'require "/var/www/html/src/bootstrap.php"; echo (int) App\Core\Db::val("SELECT COUNT(*) FROM demo_ad_users");')
  [ "$n" = "0" ] && php /var/www/html/bin/seed-demo.php
fi

exec "$@"
