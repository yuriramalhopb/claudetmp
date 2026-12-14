FROM php:8.3-cli-bookworm
RUN apt-get update \
 && apt-get install -y --no-install-recommends sshpass openssh-client \
 && rm -rf /var/lib/apt/lists/* \
 && chmod g=u /etc/passwd
COPY coletar_dhcp.php /app/coletar_dhcp.php
COPY entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh
ENTRYPOINT ["/entrypoint.sh"]
CMD ["php", "/app/coletar_dhcp.php"]
