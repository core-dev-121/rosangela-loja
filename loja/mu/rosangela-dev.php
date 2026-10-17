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
