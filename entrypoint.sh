#!/bin/sh
# OpenShift roda com UID aleatório sem entrada no /etc/passwd; o ssh exige uma.
whoami >/dev/null 2>&1 || echo "app:x:$(id -u):0::/tmp:/bin/sh" >> /etc/passwd
exec "$@"
