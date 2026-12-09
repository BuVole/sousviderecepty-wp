#!/bin/sh
# Záloha ostré databáze a wp-content (bez uploads) do složky private/ na serveru, s nízkou prioritou.
SSH="ssh -o BatchMode=yes -o IdentitiesOnly=yes -i $HOME/.ssh/id_ed25519_fixed"
$SSH randolf_samsongrokbot@hosting1.tomashermanek.cz 'cd /var/www/clients/client5/web71/web && D=$(date +%Y%m%d-%H%M) && nice -n 19 ionice -c3 wp db export - --single-transaction --quick 2>/dev/null | nice -n 19 gzip > ../private/zaloha-db-$D.sql.gz && nice -n 19 ionice -c3 tar czf ../private/zaloha-wpcontent-$D.tgz --exclude=wp-content/uploads --exclude=wp-content/cache wp-content .htaccess wp-config.php && chmod 600 ../private/zaloha-* && ls -la ../private/zaloha-*$D*' </dev/null
