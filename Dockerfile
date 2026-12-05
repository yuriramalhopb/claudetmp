# AlterarAD - imagem única para OpenShift e docker/podman local.
# Roda como usuário sem privilégios (UID arbitrário do OpenShift), porta 8080, logs em stdout/stderr.
FROM docker.io/library/php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libldap2-dev \
 && docker-php-ext-configure ldap --with-libdir="lib/$(dpkg-architecture -qDEB_HOST_MULTIARCH)" \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql ldap \
 && rm -rf /var/lib/apt/lists/* \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

ENV APACHE_RUN_DIR=/tmp/apache2 \
    APACHE_LOCK_DIR=/tmp/apache2-lock \
    APACHE_PID_FILE=/tmp/apache2/apache2.pid \
    APP_ENV=production \
    MAIL_LOG_DIR=/tmp/mails

COPY docker/alterarad.conf /etc/apache2/conf-available/alterarad.conf
COPY docker/php-overrides.ini "$PHP_INI_DIR/conf.d/zz-alterarad.ini"
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN sed -i 's/Listen 80$/Listen 8080/; s/Listen 443$/Listen 8443/' /etc/apache2/ports.conf \
 && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:8080>/; s#DocumentRoot /var/www/html#DocumentRoot /var/www/html/public#' /etc/apache2/sites-available/000-default.conf \
 && a2enmod headers >/dev/null && a2enconf alterarad >/dev/null \
 && chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html
COPY --chown=0:0 bin ./bin
COPY --chown=0:0 database ./database
COPY --chown=0:0 public ./public
COPY --chown=0:0 src ./src
COPY --chown=0:0 views ./views
# leitura para qualquer UID; a app só grava em /tmp (e-mails do modo log) e no MySQL
RUN mkdir -p storage && chmod -R a+rX /var/www/html && chmod -R g=u /var/www/html/storage

USER 1001
EXPOSE 8080
ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
