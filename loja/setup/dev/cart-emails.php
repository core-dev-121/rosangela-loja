<?php
// Local check: list recovery templates and print the first e-mail body with sample data.
global $wpdb;
$rows = $wpdb->get_results( "SELECT id, template_name, email_subject, is_activated, frequency, frequency_unit FROM {$wpdb->prefix}cartflows_ca_email_templates ORDER BY id" );
if ( isset( $_GET['list'] ) ) {
	header( 'Content-Type: text/plain; charset=utf-8' );
	foreach ( $rows as $r ) {
		echo "{$r->id} | {$r->template_name} | {$r->email_subject} | active={$r->is_activated} | {$r->frequency} {$r->frequency_unit}\n";
	}
	echo 'status=' . get_option( 'wcf_ca_status' ) . ' gdpr=' . get_option( 'wcf_ca_gdpr_status' ) . ' from=' . get_option( 'wcf_ca_from_email' ) . "\n";
	return;
}
$body = $wpdb->get_var( "SELECT email_body FROM {$wpdb->prefix}cartflows_ca_email_templates WHERE template_name LIKE 'Rosangela 1%'" );
$table = '<table width="100%" cellpadding="8" style="border-collapse:collapse;font-size:14px"><tr style="background:#F8F5EF"><td><img src="' . esc_url( content_url( 'uploads/' ) ) . '" width="0"></td><td><b>Relógio Clássico Dourado 36 mm - Verde</b></td><td>1</td><td style="text-align:right">R$ 1.990,00</td></tr></table>';
echo strtr( $body, array( '{{customer.firstname}}' => 'Maria', '{{cart.product.table}}' => $table, '{{cart.checkout_url}}' => '#', '{{cart.unsubscribe}}' => '#' ) );
