#!/usr/bin/env bash
# Connect the store's e-mails to the Hostinger mailbox (authenticated SMTP).
#
# Usage (Git Bash, from the project folder):
#   bash loja/tools/conectar-email.sh [address-for-test-email]
#
# Asks for the mailbox password without showing it and sends it to the server through
# stdin over SSH, so it never appears in a local command line, a log or a chat. The server
# side (email-remote.sh) then:
#   - writes ROSANGELA_SMTP_* to wp-config.php (read by theme inc/mail.php)
#   - makes the mailbox the sender of WooCommerce and cart-recovery e-mails
#   - sends a test e-mail and reports whether the SMTP server accepted it
set -euo pipefail

HERE="$(cd "$(dirname "$0")" && pwd)"
HOST_ALIAS="rosangela"
MAILBOX="atendimento@rosangelaotica.com.br"
TEST_TO="${1:-$MAILBOX}"

printf 'Senha da caixa %s (não aparece ao digitar): ' "$MAILBOX"
IFS= read -rs PASS
echo
[ -n "$PASS" ] || { echo "Senha vazia, nada foi alterado."; exit 1; }

scp -q -o LogLevel=ERROR "$HERE/email-remote.sh" "$HOST_ALIAS":~/email-remote.sh
# The password travels on stdin; the remote script reads it and deletes itself.
printf '%s\n' "$PASS" | ssh -o LogLevel=ERROR "$HOST_ALIAS" "bash ~/email-remote.sh '$MAILBOX' '$TEST_TO'; rm -f ~/email-remote.sh"
unset PASS
echo "Confira a caixa de entrada (e o spam) de $TEST_TO."
