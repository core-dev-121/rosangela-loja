#!/usr/bin/env bash
# Server side of conectar-email.sh. Reads the mailbox password from stdin.
# Args: <mailbox> <test-recipient>
set -euo pipefail

MAILBOX="$1"
TEST_TO="$2"
cd ~/domains/rosangelaotica.com.br/public_html

IFS= read -r SMTP_PASS
[ -n "$SMTP_PASS" ] || { echo "Senha vazia."; exit 1; }

wp config set ROSANGELA_SMTP_HOST smtp.hostinger.com --type=constant --quiet
wp config set ROSANGELA_SMTP_PORT 465 --raw --type=constant --quiet
wp config set ROSANGELA_SMTP_USER "$MAILBOX" --type=constant --quiet
wp config set ROSANGELA_SMTP_PASS "$SMTP_PASS" --type=constant --quiet
unset SMTP_PASS

wp option update woocommerce_email_from_address "$MAILBOX" --quiet
wp option update wcf_ca_from_email "$MAILBOX" --quiet
wp option update wcf_ca_reply_email "$MAILBOX" --quiet
wp theme mod set rosangela_email "$MAILBOX" --quiet
wp cache flush --quiet

TEST_TO="$TEST_TO" wp eval '
$to     = getenv( "TEST_TO" );
$errors = array();
add_action( "wp_mail_failed", function ( $e ) use ( &$errors ) { $errors[] = $e->get_error_message(); } );
$ok = wp_mail( $to, "Teste de e-mail da loja", "Se você recebeu esta mensagem, os e-mails da loja Rosangela estão saindo pela caixa " . ROSANGELA_SMTP_USER . "." );
echo $ok ? "OK: o servidor SMTP aceitou o e-mail de teste para $to\n" : "FALHOU: " . implode( "; ", $errors ) . "\n";
'
