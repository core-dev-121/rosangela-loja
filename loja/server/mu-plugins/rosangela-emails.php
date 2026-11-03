<?php
/**
 * Plugin Name: Rosangela — e-mails de pedido
 * Description: Evita e-mails repetidos ao cliente com as notas automáticas do Mercado Pago.
 *
 * Must-use plugin (wp-content/mu-plugins).
 */

defined( 'ABSPATH' ) || exit;

/*
 * The Mercado Pago plugin adds a customer-visible note for every payment status ("Mercado Pago:
 * Pagamento aprovado.") and WooCommerce e-mails the customer each one: several near-identical
 * "Uma nota foi adicionada ao seu pedido" messages per purchase. The order confirmation and
 * Mercado Pago's own e-mails already say the same, so those notes stay on the order but are not
 * e-mailed. Notes written by the store team are still sent.
 */
add_filter( 'woocommerce_email_enabled_customer_note', function ( $enabled, $order, $email ) {
	if ( $enabled && isset( $email->customer_note ) && 0 === strpos( trim( wp_strip_all_tags( (string) $email->customer_note ) ), 'Mercado Pago:' ) ) {
		return false;
	}
	return $enabled;
}, 10, 3 );
