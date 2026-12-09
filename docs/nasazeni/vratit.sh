#!/bin/sh
# Okamžitý návrat ostrého webu ke staré šabloně Neptune (data zůstávají, šablona sousvide zůstane nahraná).
SSH="ssh -o BatchMode=yes -o IdentitiesOnly=yes -i $HOME/.ssh/id_ed25519_fixed"
$SSH randolf_samsongrokbot@hosting1.tomashermanek.cz "cd /var/www/clients/client5/web71/web && wp theme activate neptune-by-osetin && wp cache flush && wp fastest-cache clear all" </dev/null
