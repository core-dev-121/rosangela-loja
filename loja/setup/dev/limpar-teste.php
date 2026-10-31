<?php
// Local: empty the current cart, delete test orders and release reserved stock.
header( 'Content-Type: text/plain; charset=utf-8' );
WC()->cart->empty_cart( true );
$n = 0;
foreach ( wc_get_orders( array( 'limit' => -1, 'status' => array_keys( wc_get_order_statuses() ), 'return' => 'ids' ) ) as $id ) {
	$o = wc_get_order( $id );
	if ( $o ) {
		$o->delete( true );
		$n++;
	}
}
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->prefix}wc_reserved_stock" ); // phpcs:ignore
wc_delete_product_transients();
wp_cache_flush();
echo "carrinho vazio, $n pedidos apagados, reservas de estoque liberadas\n"; // phpcs:ignore
if ( ! empty( $_GET['estoque'] ) ) { // phpcs:ignore
	$qty = (int) $_GET['estoque']; // phpcs:ignore
	foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'publish', 'type' => array( 'simple', 'variation' ), 'return' => 'objects' ) ) as $p ) {
		if ( $p->get_manage_stock() ) {
			wc_update_product_stock( $p, $qty );
		}
	}
	foreach ( wc_get_products( array( 'limit' => -1, 'type' => 'variable', 'return' => 'objects' ) ) as $parent ) {
		foreach ( $parent->get_children() as $vid ) {
			$v = wc_get_product( $vid );
			if ( $v && $v->get_manage_stock() ) {
				wc_update_product_stock( $v, $qty );
			}
		}
	}
	echo "estoque dos produtos de teste: $qty\n"; // phpcs:ignore
}
