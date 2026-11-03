<?php
// Server side: list the latest orders with status, payment method and Mercado Pago info (never prints credentials).
defined( 'ABSPATH' ) || exit;
$orders = wc_get_orders( array( 'type' => 'shop_order', 'limit' => 5, 'orderby' => 'date', 'order' => 'DESC' ) );
if ( ! $orders ) {
	echo "Nenhum pedido.\n";
	return;
}
foreach ( $orders as $o ) {
	printf(
		"#%d | %s | %s | R$ %s | %s | criado %s | pago %s\n",
		$o->get_id(), $o->get_status(), $o->get_payment_method(), $o->get_total(), $o->get_payment_method_title(),
		$o->get_date_created() ? $o->get_date_created()->date( 'd/m H:i' ) . ' UTC' : '-',
		$o->get_date_paid() ? $o->get_date_paid()->date( 'd/m H:i' ) . ' UTC' : 'não'
	); // phpcs:ignore
	foreach ( array( '_payment_method_id', 'mp_status', '_mp_payment_id', 'mp_payment_id', 'payment_status', '_transaction_id' ) as $k ) {
		$v = $o->get_meta( $k ) ?: ( '_transaction_id' === $k ? $o->get_transaction_id() : '' );
		if ( $v ) {
			echo "   $k: $v\n"; // phpcs:ignore
		}
	}
	foreach ( wc_get_order_notes( array( 'order_id' => $o->get_id(), 'limit' => 8 ) ) as $n ) {
		echo '   nota: ' . mb_substr( wp_strip_all_tags( $n->content ), 0, 140 ) . "\n"; // phpcs:ignore
	}
}
