<?php
/**
 * Server side of the Mercado Pago tools. Run with: wp --user=1 eval-file mercadopago-remote.php <command>
 *
 *   credenciais   read production Public Key and Access Token from stdin (one per line), check them
 *                 with Mercado Pago and save them. Payment methods stay as they are.
 *   ligar         turn Pix, card and boleto on
 *   desligar      turn them off
 *   produto-criar / produto-apagar    hidden R$ 1 product for the real payment test
 *   status        show the current state (never prints credentials)
 */

defined( 'ABSPATH' ) || exit;

$rm_gateways = array( 'woo-mercado-pago-pix', 'woo-mercado-pago-custom', 'woo-mercado-pago-ticket' );
$rm_sku      = 'TESTE-PAGAMENTO';
$rm_cmd      = $args[0] ?? 'status';
$rm_mp       = $GLOBALS['mercadopago'] ?? null;
if ( ! $rm_mp ) {
	WP_CLI::error( 'Plugin Mercado Pago inativo.' );
}

function rm_set_gateways( $ids, $value ) {
	$all = WC()->payment_gateways()->payment_gateways();
	foreach ( $ids as $id ) {
		if ( isset( $all[ $id ] ) ) {
			$all[ $id ]->update_option( 'enabled', $value );
			echo "$id: enabled=$value\n"; // phpcs:ignore
		} else {
			echo "$id: indisponível nesta conta\n"; // phpcs:ignore
		}
	}
}

switch ( $rm_cmd ) {
	case 'credenciais':
		$in = fopen( 'php://stdin', 'r' );
		$pk = trim( (string) fgets( $in ) );
		$at = trim( (string) fgets( $in ) );
		fclose( $in );
		if ( ! $pk || ! $at ) {
			WP_CLI::error( 'Faltou a Public Key ou o Access Token. Nada foi alterado.' );
		}
		$seller = $rm_mp->sellerConfig;
		$check  = $seller->validateCredentials( $at, $pk );
		$data   = $check['data'] ?? array();
		if ( 200 !== ( $check['status'] ?? 0 ) || empty( $data['homologated'] ) || ! empty( $data['is_test'] ) ) {
			WP_CLI::error( 'O Mercado Pago não confirmou estas credenciais como de produção ativas. Nada foi alterado.' );
		}
		$info = $seller->getSellerInfo( $at );
		if ( 200 !== ( $info['status'] ?? 0 ) || 'MLB' !== ( $info['data']['site_id'] ?? '' ) ) {
			WP_CLI::error( 'Conta não confirmada como Mercado Pago Brasil. Nada foi alterado.' );
		}
		$rm_mp->storeConfig->setCheckoutCountry( 'MLB' );
		$rm_mp->storeConfig->setCheckboxCheckoutTestMode( 'no' );
		$seller->setSiteId( 'MLB' );
		$seller->setTestUser( false );
		$seller->setHomologValidate( true );
		$seller->setClientId( (string) $data['client_id'] );
		$seller->setCredentialsPublicKeyProd( $pk );
		$seller->setCredentialsAccessTokenProd( $at );
		do_action( 'mercadopago_plugin_credentials_updated' );
		$seller->updatePaymentMethods( $pk );
		echo "Credenciais de produção salvas (app {$data['client_id']}).\n"; // phpcs:ignore
		break;

	case 'ligar':
		rm_set_gateways( $rm_gateways, 'yes' );
		break;

	case 'desligar':
		rm_set_gateways( $rm_gateways, 'no' );
		break;

	case 'produto-criar':
		if ( wc_get_product_id_by_sku( $rm_sku ) ) {
			echo "Produto de teste já existe.\n";
			break;
		}
		$p = new WC_Product_Simple();
		$p->set_name( 'Produto de teste (não comprar)' );
		$p->set_sku( $rm_sku );
		$p->set_regular_price( '1' );
		$p->set_virtual( true );
		$p->set_manage_stock( true );
		$p->set_stock_quantity( 5 );
		$p->set_catalog_visibility( 'hidden' );
		$p->set_reviews_allowed( false );
		$p->set_status( 'publish' );
		$p->save();
		echo 'Produto de teste criado: ' . get_permalink( $p->get_id() ) . "\n"; // phpcs:ignore
		break;

	case 'produto-apagar':
		$id = wc_get_product_id_by_sku( $rm_sku );
		if ( $id ) {
			wc_get_product( $id )->delete( true );
			echo "Produto de teste apagado.\n";
		} else {
			echo "Produto de teste não existe.\n";
		}
		break;
}

$rm_seller = $rm_mp->sellerConfig;
echo "--- status\n";
echo 'modo de teste: ' . $rm_mp->storeConfig->getCheckboxCheckoutTestMode() . "\n"; // phpcs:ignore
echo 'credenciais de produção salvas: ' . ( $rm_seller->getCredentialsAccessTokenProd() ? 'sim' : 'não' ) . ', país: ' . $rm_seller->getSiteId() . "\n"; // phpcs:ignore
echo 'boleto/lotérica disponíveis na conta: ' . count( $rm_seller->getCheckoutTicketPaymentMethods() ) . ', pix: ' . count( $rm_seller->getCheckoutPixPaymentMethods() ) . "\n"; // phpcs:ignore
foreach ( WC()->payment_gateways()->payment_gateways() as $id => $g ) {
	if ( 'yes' === $g->enabled ) {
		echo "método LIGADO: $id\n"; // phpcs:ignore
	}
}
wp_cache_flush();
