#!/usr/bin/env bash
# Launch the store: removes the "noindex" (blog_public=1) and switches Pix, card and boleto ON.
# Only run after the checklist in loja/LANCAMENTO.md and the client's OK. Asks for confirmation.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
SITE='~/domains/rosangelaotica.com.br/public_html'

printf 'Isto PUBLICA a loja para o Google e liga os pagamentos de verdade. Digite LANCAR para continuar: '
read -r ANSWER
[ "$ANSWER" = "LANCAR" ] || { echo "Cancelado. Nada foi alterado."; exit 1; }

ssh -o LogLevel=ERROR rosangela "cd $SITE && wp option update blog_public 1"
bash "$HERE/mercadopago.sh" ligar
ssh -o LogLevel=ERROR rosangela "cd $SITE && wp cache flush --quiet && wp litespeed-purge all --quiet"
echo "--- conferindo como visitante"
curl -s https://rosangelaotica.com.br/ | grep -io "<meta name='robots'[^>]*>" || echo "(sem meta robots: indexável)"
curl -s -o /dev/null -w "wp-sitemap.xml: %{http_code}\n" https://rosangelaotica.com.br/wp-sitemap.xml
