<?php
// Local: render a WooCommerce customer e-mail for the latest order. ?rosangela_dev=email-preview&type=processing|completed|new_account
$type   = sanitize_key( $_GET['type'] ?? 'processing' );
$orders = wc_get_orders( array( 'limit' => 1, 'orderby' => 'date', 'order' => 'DESC' ) );
$mailer = WC()->mailer();
$map    = array( 'processing' => 'WC_Email_Customer_Processing_Order', 'completed' => 'WC_Email_Customer_Completed_Order', 'on_hold' => 'WC_Email_Customer_On_Hold_Order' );
$email  = $mailer->emails[ $map[ $type ] ?? 'WC_Email_Customer_Processing_Order' ];
$email->object                         = $orders[0];
$email->placeholders['{order_number}'] = $orders[0]->get_order_number();
$email->placeholders['{order_date}']   = wc_format_datetime( $orders[0]->get_date_created() );
echo $email->style_inline( $email->get_content() ); // phpcs:ignore
