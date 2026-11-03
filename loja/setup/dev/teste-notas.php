<?php
// Local: customer notes that start with "Mercado Pago:" must not send an e-mail; other notes must.
header( 'Content-Type: text/plain; charset=utf-8' );
$sent = array();
add_filter( 'pre_wp_mail', function ( $null, $atts ) use ( &$sent ) {
	$sent[] = $atts['subject'];
	return true;
}, 10, 2 );
$order = wc_create_order();
$order->set_billing_email( 'cliente@example.com' );
$order->save();
foreach ( array( 'Mercado Pago: Pagamento aprovado.', 'Mercado Pago: Esperando o pagamento via Pix.', 'Seu pedido sai amanhã de manhã.' ) as $text ) {
	$sent = array();
	$order->add_order_note( $text, 1 );
	echo str_pad( mb_substr( $text, 0, 45 ), 47 ) . ' -> e-mails enviados: ' . count( $sent ) . "\n"; // phpcs:ignore
}
$order->delete( true );
