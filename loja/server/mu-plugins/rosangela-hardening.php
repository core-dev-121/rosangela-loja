<?php
/**
 * Plugin Name: Rosangela — segurança
 * Description: Bloqueia XML-RPC, esconde nomes de usuário e a versão do WordPress, e padroniza as mensagens de erro de login.
 *
 * Must-use plugin (wp-content/mu-plugins): active regardless of theme, cannot be switched off in wp-admin.
 */

defined( 'ABSPATH' ) || exit;

/* XML-RPC: unused by the store, frequent target of password-guessing attacks. */
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'wp_headers', function ( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
} );

/* WordPress version: not printed in the page or feeds. */
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

/* Usernames: no public user list in the REST API, the sitemap or ?author= archives. */
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}
	return $endpoints;
} );
add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) {
	return 'users' === $name ? false : $provider;
}, 10, 2 );
/* ?author=N would otherwise be redirected by core to /author/<username>/, revealing the login name. */
add_action( 'init', function () {
	if ( ! is_admin() && isset( $_GET['author'] ) && ! current_user_can( 'list_users' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 1 );
add_action( 'template_redirect', function () {
	if ( is_author() && ! current_user_can( 'list_users' ) ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 1 );
add_filter( 'oembed_response_data', function ( $data ) {
	unset( $data['author_name'], $data['author_url'] );
	return $data;
} );

/* Login errors: same message whether the username or the password is wrong. */
add_filter( 'login_errors', function ( $error ) {
	global $errors;
	$codes = ( $errors instanceof WP_Error ) ? $errors->get_error_codes() : array();
	if ( array_intersect( $codes, array( 'invalid_username', 'invalid_email', 'incorrect_password' ) ) ) {
		return __( '<strong>Erro:</strong> usuário ou senha incorretos.', 'rosangela' );
	}
	return $error;
} );
add_filter( 'authenticate', function ( $user ) {
	if ( is_wp_error( $user ) && array_intersect( $user->get_error_codes(), array( 'invalid_username', 'invalid_email', 'incorrect_password' ) ) && did_action( 'woocommerce_init' ) && ! is_admin() && isset( $_POST['woocommerce-login-nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return new WP_Error( 'rosangela_login_failed', __( 'E-mail/usuário ou senha incorretos.', 'rosangela' ) );
	}
	return $user;
}, 100 );
