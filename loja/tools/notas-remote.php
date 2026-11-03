<?php
// Server side: all notes of an order, flagged customer-visible or private, with e-mail template state. No credentials.
defined( 'ABSPATH' ) || exit;
$id = (int) ( $args[0] ?? 0 );
foreach ( wc_get_order_notes( array( 'order_id' => $id ) ) as $n ) {
	printf( "%s | %s | %s | %s\n", $n->date_created->date( 'H:i:s' ), $n->customer_note ? 'CLIENTE ' : 'privada ', $n->added_by, mb_substr( wp_strip_all_tags( $n->content ), 0, 110 ) ); // phpcs:ignore
}
$s = get_option( 'woocommerce_customer_note_settings' );
echo 'e-mail "Observação do cliente" ativo: ' . ( $s['enabled'] ?? '(padrão)' ) . "\n"; // phpcs:ignore
