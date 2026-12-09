#!/bin/sh
# Nasazení nové šablony „sousvide“ na ostrý web www.sousviderecepty.cz
#   sh docs/nasazeni/nasadit.sh            -> zkouška nanečisto (nic nezmění)
#   sh docs/nasazeni/nasadit.sh ostre      -> skutečné nasazení
# Návrat ke staré šabloně: sh docs/nasazeni/vratit.sh
set -e
REZIM="${1:-nanecisto}"
CESTA="$(cd "$(dirname "$0")/../.." && pwd)"            # wp-content v repozitáři
SSH="ssh -o BatchMode=yes -o IdentitiesOnly=yes -i $HOME/.ssh/id_ed25519_fixed"
HOST=randolf_samsongrokbot@hosting1.tomashermanek.cz
WEB=/var/www/clients/client5/web71
r() { $SSH $HOST "$@" </dev/null; }

echo "== 1/6 Kontrola serveru"
r "cat /proc/loadavg; ls -1t $WEB/private/zaloha-db-* | head -1"
DNES=$(date +%Y%m%d)
r "ls $WEB/private/zaloha-db-$DNES-* >/dev/null 2>&1" || { echo "!! Chybí dnešní záloha databáze. Nejdřív: sh docs/nasazeni/zaloha.sh"; [ "$REZIM" = ostre ] && exit 1; }

echo "== 2/6 Nahrání šablony (stará šablona zůstává)"
DRY=""; [ "$REZIM" = ostre ] || DRY="--dry-run"
rsync -az $DRY --delete --stats -e "$SSH" "$CESTA/themes/sousvide/" "$HOST:$WEB/web/wp-content/themes/sousvide/" </dev/null | grep -E "Number of (created|regular) files|Total transferred" || true

echo "== 3/6 Skripty pro databázi"
rsync -az -e "$SSH" "$CESTA/docs/nasazeni/" "$HOST:$WEB/private/nasazeni/" </dev/null

ARG=""; [ "$REZIM" = ostre ] && ARG="ostre"
echo "== 4/6 Změny v databázi"
r "cd $WEB/web && wp eval-file ../private/nasazeni/nasadit-db.php $ARG 2>&1 | grep -v Deprecated"
echo "== 5/6 Profily autorů"
r "cd $WEB/web && wp eval-file ../private/nasazeni/autori/import.php $ARG 2>&1 | grep -v Deprecated"

echo "== 6/6 Aktivace šablony a vymazání cache"
if [ "$REZIM" = ostre ]; then
  r "cd $WEB/web && wp theme activate sousvide && wp cache flush && wp fastest-cache clear all; rm -rf wp-content/cache/wpfc-minified/* wp-content/cache/all/* wp-content/cache/wpfc-mobile-cache/*; wp transient delete sv_nav_cats; wp rewrite flush"
  echo "HOTOVO. Zkontroluj https://www.sousviderecepty.cz/  (návrat: sh docs/nasazeni/vratit.sh)"
else
  r "cd $WEB/web && wp theme list --fields=name,status | grep -E 'sousvide|neptune'" || true
  echo "NANEČISTO – nic nebylo změněno. Skutečné nasazení: sh docs/nasazeni/nasadit.sh ostre"
fi
