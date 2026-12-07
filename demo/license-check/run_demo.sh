#!/usr/bin/env bash
# Demonstra o sistema de checagem de expiração espalhada.
#
# A expiração real embutida no código (CacheSync + LocaleLoader) é
# 2027-01-15 00:00:00 UTC. Pra não precisar esperar até 2027 pra ver
# o bloqueio funcionando, usamos DEMO_OVERRIDE_NOW só nesta demo —
# isso simula "o relógio marcando" um horário antes ou depois do
# limite, sem alterar o sistema real.

set -euo pipefail
cd "$(dirname "$0")"

echo "== 1) Rodando ANTES da expiração (ex: hoje) =="
DEMO_OVERRIDE_NOW=$(date +%s) php public/index.php || true
echo

echo "== 2) Rodando a página de relatório (mesma checagem, outro arquivo) =="
DEMO_OVERRIDE_NOW=$(date +%s) php public/relatorio.php || true
echo

echo "== 3) Simulando a data JÁ TER CHEGADO (depois de 2027-01-15) =="
DATA_FUTURA=$(date -d '2027-02-01' +%s 2>/dev/null || date -j -f '%Y-%m-%d' '2027-02-01' +%s)
DEMO_OVERRIDE_NOW="$DATA_FUTURA" php public/index.php || true
echo "(o comando acima deve ter terminado com erro/exit 1 — é o bloqueio)"
echo

echo "== 4) Mesma data futura, mas no dashboard (arquivo diferente) =="
DEMO_OVERRIDE_NOW="$DATA_FUTURA" php public/dashboard.php || true
echo "(também deve bloquear, mesma checagem reaproveitada em outro arquivo)"
