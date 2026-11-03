<?php
/**
 * Authenticated SMTP for every e-mail the site sends (WooCommerce, cart recovery, password resets).
 *
 * Without it, mail leaves through the server's sendmail claiming to be "@gmail.com" and fails
 * SPF/DKIM, so it lands in spam or disappears. Enable by adding to wp-config.php:
 *
 *   define( 'ROSANGELA_SMTP_HOST', 'smtp.hostinger.com' );
 *   define( 'ROSANGELA_SMTP_PORT', 465 );
 *   define( 'ROSANGELA_SMTP_USER', 'contato@dominio-da-loja.com.br' );
 *   define( 'ROSANGELA_SMTP_PASS', '...' );
 *
 * The mailbox becomes the sender of all messages; the store's e-mail stays as Reply-To.
 */

defined( 'ABSPATH' ) || exit;

function rosangela_smtp_enabled() {
	return defined( 'ROSANGELA_SMTP_HOST' ) && defined( 'ROSANGELA_SMTP_USER' ) && defined( 'ROSANGELA_SMTP_PASS' );
}

add_action( 'phpmailer_init', function ( $mailer ) {
	if ( ! rosangela_smtp_enabled() ) {
		return;
	}
	$port = defined( 'ROSANGELA_SMTP_PORT' ) ? (int) ROSANGELA_SMTP_PORT : 465;
	$mailer->isSMTP();
	$mailer->Host       = ROSANGELA_SMTP_HOST;
	$mailer->Port       = $port;
	$mailer->SMTPAuth   = true;
	$mailer->Username   = ROSANGELA_SMTP_USER;
	$mailer->Password   = ROSANGELA_SMTP_PASS;
	$mailer->SMTPSecure = 465 === $port ? 'ssl' : 'tls';

	/* Send as the authenticated mailbox so SPF/DKIM align; keep the original sender as Reply-To,
	 * except WordPress's default wordpress@ address, which is not a real mailbox. */
	$original_from = $mailer->From;
	$mailer->setFrom( ROSANGELA_SMTP_USER, get_bloginfo( 'name' ), false );
	$mailer->Sender = ROSANGELA_SMTP_USER;
	if ( $original_from && 0 !== stripos( $original_from, 'wordpress@' ) && strcasecmp( $original_from, ROSANGELA_SMTP_USER ) !== 0 && ! $mailer->getReplyToAddresses() ) {
		$mailer->addReplyTo( $original_from, get_bloginfo( 'name' ) );
	}
} );

/* Surface delivery failures in the PHP error log instead of failing silently. */
add_action( 'wp_mail_failed', function ( WP_Error $error ) {
	error_log( '[rosangela mail] ' . $error->get_error_message() );
} );
