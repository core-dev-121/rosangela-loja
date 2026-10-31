<?php
/**
 * Dev helper: runs the store setup script when an admin opens /?rosangela_setup=1.
 * Not deployed to production.
 */
add_action( 'init', function () {
	if ( empty( $_GET['rosangela_setup'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	header( 'Content-Type: text/plain; charset=utf-8' );
	require '/setup/setup.php';
	exit;
}, 99 );

/* Dev helper: /?rosangela_dev=name runs /setup/dev/name.php (admin only, local only). */
add_action( 'init', function () {
	if ( empty( $_GET['rosangela_dev'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$file = '/setup/dev/' . sanitize_file_name( wp_unslash( $_GET['rosangela_dev'] ) ) . '.php';
	if ( file_exists( $file ) ) {
		require $file;
		exit;
	}
}, 99 );

/* Local SQLite can't run WooCommerce's MySQL-only stock reservation query, which fails every checkout of a stock-managed product. */
add_filter( 'pre_option_woocommerce_hold_stock_minutes', fn() => 0 );
