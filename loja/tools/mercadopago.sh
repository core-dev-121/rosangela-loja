#!/usr/bin/env bash
# Mercado Pago on the live store. Run from the project folder (Git Bash):
#
#   bash loja/tools/mercadopago.sh credenciais      asks for the production keys without showing them
#   bash loja/tools/mercadopago.sh ligar            turns Pix, card and boleto on
#   bash loja/tools/mercadopago.sh desligar         turns them off
#   bash loja/tools/mercadopago.sh produto-criar    hidden R$ 1 product for the payment test
#   bash loja/tools/mercadopago.sh produto-apagar
#   bash loja/tools/mercadopago.sh status
#
# The keys travel on stdin over SSH, so they never appear in a command line or a file. They are
# saved only if Mercado Pago confirms them as active production credentials of a Brazilian account.
# Keys piped into this script are used as they are (first line Public Key, second Access Token).
set -euo pipefail

HERE="$(cd "$(dirname "$0")" && pwd)"
HOST_ALIAS="rosangela"
SITE='~/domains/rosangelaotica.com.br/public_html'
CMD="${1:-status}"

scp -q -o LogLevel=ERROR "$HERE/mercadopago-remote.php" "$HOST_ALIAS":~/mercadopago-remote.php
if [ "$CMD" = "credenciais" ]; then
	if [ -t 0 ]; then
		printf 'Public Key (não aparece ao digitar): '; IFS= read -rs PK; echo
		printf 'Access Token (não aparece ao digitar): '; IFS= read -rs AT; echo
	else
		IFS= read -r PK; IFS= read -r AT
	fi
	printf '%s\n%s\n' "$PK" "$AT" | ssh -o LogLevel=ERROR "$HOST_ALIAS" "cd $SITE && wp --user=1 eval-file ~/mercadopago-remote.php credenciais; rm -f ~/mercadopago-remote.php"
	unset PK AT
else
	ssh -o LogLevel=ERROR "$HOST_ALIAS" "cd $SITE && wp --user=1 eval-file ~/mercadopago-remote.php $CMD; rm -f ~/mercadopago-remote.php"
fi
ssh -o LogLevel=ERROR "$HOST_ALIAS" "cd $SITE && wp cache flush --quiet && wp litespeed-purge all --quiet" 2>/dev/null || true
