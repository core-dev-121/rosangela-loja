<?php
// Local: configure the Mercado Pago plugin. Credentials come in a POST body (test_pk, test_at and,
// optionally, prod_pk, prod_at), never from this file, and are never printed.
//   curl -b cookies --data-urlencode test_pk@- ... "/?rosangela_dev=mercadopago"
header( 'Content-Type: text/plain; charset=utf-8' );
if ( 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
	exit( "Use POST com test_pk, test_at (e opcionalmente prod_pk, prod_at).\n" );
}
$mp = $GLOBALS['mercadopago'] ?? null;
if ( ! $mp ) {
	exit( "Plugin Mercado Pago inativo.\n" );
}
$seller = $mp->sellerConfig;
$store  = $mp->storeConfig;
$in     = fn( $k ) => isset( $_POST[ $k ] ) ? trim( wp_unslash( $_POST[ $k ] ) ) : ''; // phpcs:ignore

$client_id = '';
foreach ( array( 'test', 'prod' ) as $kind ) {
	$pk = $in( $kind . '_pk' );
	$at = $in( $kind . '_at' );
	if ( ! $pk || ! $at ) {
		continue;
	}
	$v = $seller->validateCredentials( $at, $pk );
	echo "$kind: status {$v['status']}, is_test " . var_export( $v['data']['is_test'] ?? null, true ) . ', homologated ' . var_export( $v['data']['homologated'] ?? null, true ) . "\n"; // phpcs:ignore
	if ( 'test' === $kind ) {
		$seller->setCredentialsPublicKeyTest( $pk );
		$seller->setCredentialsAccessTokenTest( $at );
	} else {
		$seller->setCredentialsPublicKeyProd( $pk );
		$seller->setCredentialsAccessTokenProd( $at );
	}
	$client_id = $v['data']['client_id'] ?? $client_id;
	$info      = $seller->getSellerInfo( $at );
	if ( 200 === ( $info['status'] ?? 0 ) ) {
		$store->setCheckoutCountry( $info['data']['site_id'] );
		$seller->setSiteId( $info['data']['site_id'] );
		$seller->setTestUser( in_array( 'test_user', $info['data']['tags'] ?? array(), true ) );
		echo "$kind: conta " . $info['data']['site_id'] . "\n"; // phpcs:ignore
	}
}
if ( $client_id ) {
	$seller->setClientId( (string) $client_id );
	$seller->setHomologValidate( true );
}

$mode = $in( 'mode' ) ?: 'yes';
$store->setCheckboxCheckoutTestMode( $mode );
echo 'Modo de teste: ' . $mode . "\n"; // phpcs:ignore

if ( $in( 'enable' ) ) {
	foreach ( array( 'woo-mercado-pago-pix', 'woo-mercado-pago-custom', 'woo-mercado-pago-ticket' ) as $id ) {
		$g = WC()->payment_gateways()->payment_gateways()[ $id ] ?? null;
		if ( $g ) {
			$g->update_option( 'enabled', 'yes' );
			echo "ativado: $id\n"; // phpcs:ignore
		}
	}
}
wp_cache_flush();
