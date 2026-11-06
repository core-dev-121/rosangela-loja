<?php
// Local: install and activate the Melhor Envio plugin (wordpress.org slug melhor-envio-cotacao) and report.
//   /?rosangela_dev=melhorenvio            install + activate
//   /?rosangela_dev=melhorenvio&off=1      deactivate
header( 'Content-Type: text/plain; charset=utf-8' );
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
$slug = 'melhor-envio-cotacao';
$find = function () use ( $slug ) {
	foreach ( array_keys( get_plugins() ) as $f ) {
		if ( 0 === strpos( $f, $slug . '/' ) ) {
			return $f;
		}
	}
	return null;
};
$file = $find();
if ( ! $file ) {
	$api = plugins_api( 'plugin_information', array( 'slug' => $slug, 'fields' => array( 'sections' => false ) ) );
	if ( is_wp_error( $api ) ) {
		exit( 'plugins_api: ' . $api->get_error_message() . "\n" );
	}
	echo "Versão no wordpress.org: {$api->version}\n"; // phpcs:ignore
	$ok = ( new Plugin_Upgrader( new Automatic_Upgrader_Skin() ) )->install( $api->download_link );
	echo 'Instalação: ' . ( true === $ok ? 'ok' : 'falhou' ) . "\n"; // phpcs:ignore
	wp_clean_plugins_cache();
	$file = $find();
}
if ( ! $file ) {
	exit( "Plugin não encontrado depois da instalação.\n" );
}
$data = get_plugin_data( WP_PLUGIN_DIR . '/' . $file, false, false );
echo "Arquivo: $file, versão {$data['Version']}\n"; // phpcs:ignore
if ( ! empty( $_GET['off'] ) ) { // phpcs:ignore
	deactivate_plugins( $file );
	exit( "Desativado.\n" );
}
if ( ! is_plugin_active( $file ) ) {
	$r = activate_plugin( $file );
	echo 'Ativação: ' . ( is_wp_error( $r ) ? $r->get_error_message() : 'ok' ) . "\n"; // phpcs:ignore
} else {
	echo "Já estava ativo.\n";
}
