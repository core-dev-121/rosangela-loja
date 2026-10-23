<?php
/**
 * Abandoned-cart recovery (plugin "Cart Abandonment Recovery for WooCommerce"):
 * settings and three Portuguese reminder e-mails in the store's style.
 *
 * Included by setup.php. Idempotent: templates are matched by name and updated.
 * No discount coupons: the store has not approved any.
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'CARTFLOWS_CA_EMAIL_TEMPLATE_TABLE' ) ) {
	rs_log( 'Recuperação de carrinho: plugin não está ativo, etapa ignorada' );
	return;
}

global $wpdb;
$rs_tpl_table  = $wpdb->prefix . CARTFLOWS_CA_EMAIL_TEMPLATE_TABLE;
$rs_meta_table = $wpdb->prefix . CARTFLOWS_CA_EMAIL_TEMPLATE_META_TABLE;
if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $rs_tpl_table ) ) ) {
	rs_log( 'Recuperação de carrinho: tabelas do plugin ainda não existem, rode o setup de novo' );
	return;
}

$rs_store_email = get_theme_mod( 'rosangela_email', '' ) ?: get_option( 'admin_email' );
foreach ( array(
	'wcf_ca_status'                => 'on',
	'wcf_ca_cart_lost_time'        => 30,
	'wcf_ca_from_name'             => 'Rosangela Óptica e Relojoaria',
	'wcf_ca_from_email'            => $rs_store_email,
	'wcf_ca_reply_email'           => $rs_store_email,
	'wcf_ca_ignore_users'          => array( 'administrator', 'shop_manager' ),
	'wcf_ca_gdpr_status'           => 'on',
	'wcf_ca_gdpr_message'          => 'Salvamos o seu e-mail e o seu carrinho para lembrar você caso não finalize a compra.',
	'wcf_ca_coupon_code_status'    => 'off',
	'wcf_ca_zapier_tracking_status'=> 'off',
	'wcf_ca_send_recovery_report_emails_to_admin' => 'off',
) as $rs_key => $rs_value ) {
	update_option( $rs_key, $rs_value );
}

/** E-mail body: black header with the logo, cream box with the cart, gold button. */
function rs_cart_email( $title, $intro, $button, $outro ) {
	$logo = esc_url( rs_url( get_template_directory_uri() . '/assets/img/logo-dourado.png' ) );
	return '<div style="margin:0;padding:24px 0;background:#F4F0EA;font-family:Arial,Helvetica,sans-serif;color:#1A1714">'
		. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:0 auto;background:#ffffff;border:1px solid #E3DACB">'
		. '<tr><td style="background:#0B0A09;padding:26px;text-align:center"><img src="' . $logo . '" alt="Rosangela Óptica e Relojoaria" width="240" style="display:inline-block;width:240px;max-width:80%;height:auto"></td></tr>'
		. '<tr><td style="padding:32px 32px 8px">'
		. '<p style="margin:0 0 6px;font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#9A6A1E">Olá, {{customer.firstname}}</p>'
		. '<h1 style="margin:0 0 16px;font-family:Georgia,serif;font-weight:normal;font-size:26px;line-height:1.25">' . $title . '</h1>'
		. '<p style="margin:0 0 22px;font-size:15px;line-height:1.6;color:#4A443C">' . $intro . '</p>'
		. '{{cart.product.table}}'
		. '<p style="margin:28px 0;text-align:center"><a href="{{cart.checkout_url}}" style="display:inline-block;background:#E4A541;color:#000000;text-decoration:none;font-weight:bold;font-size:13px;letter-spacing:2px;text-transform:uppercase;padding:16px 34px">' . $button . '</a></p>'
		. '<p style="margin:0 0 24px;font-size:14px;line-height:1.6;color:#4A443C">' . $outro . '</p>'
		. '</td></tr>'
		. '<tr><td style="padding:20px 32px;background:#F8F5EF;border-top:1px solid #E3DACB;font-size:12px;line-height:1.6;color:#6E655A;text-align:center">'
		. 'Rosangela Óptica e Relojoaria · Desde 2001, eternizando momentos<br>'
		. 'Av. Cuiabá, 370 · Centro · Primavera do Leste/MT · WhatsApp ' . esc_html( get_theme_mod( 'rosangela_whatsapp_display', '(66) 9 9697-2638' ) ) . '<br>'
		. '<a href="{{cart.unsubscribe}}" style="color:#6E655A">Não quero mais receber estes lembretes</a>'
		. '</td></tr></table></div>';
}

$rs_templates = array(
	array(
		'name'      => 'Rosangela 1 — 1 hora',
		'subject'   => 'Você esqueceu algo na sua sacola',
		'body'      => rs_cart_email(
			'Sua sacola está guardada',
			'Vimos que você começou uma compra e não chegou a finalizar. Separamos os itens para você:',
			'Finalizar minha compra',
			'Ficou alguma dúvida sobre o produto, o tamanho ou a entrega? Responda este e-mail ou chame a gente no WhatsApp, que ajudamos na hora.'
		),
		'frequency' => 1,
		'unit'      => 'HOUR',
	),
	array(
		'name'      => 'Rosangela 2 — 1 dia',
		'subject'   => 'Ainda pensando? A gente ajuda',
		'body'      => rs_cart_email(
			'Ainda está pensando?',
			'Uma compra especial merece calma. Para ajudar na decisão: todos os produtos são originais, vendidos com nota fiscal e com garantia de fábrica. Os relógios acompanham certificado de autenticidade.',
			'Voltar para a minha sacola',
			'Você pode parcelar sem juros no cartão ou pagar no Pix, e também retirar grátis na nossa loja em Primavera do Leste.'
		),
		'frequency' => 1,
		'unit'      => 'DAY',
	),
	array(
		'name'      => 'Rosangela 3 — 3 dias',
		'subject'   => 'Último lembrete sobre a sua sacola',
		'body'      => rs_cart_email(
			'Último lembrete',
			'Seus itens ainda estão na sacola, mas não conseguimos garantir o estoque por muito mais tempo:',
			'Garantir meus itens',
			'Se preferir, finalize pelo WhatsApp com a nossa equipe. Depois deste e-mail, não enviaremos mais lembretes sobre esta sacola.'
		),
		'frequency' => 3,
		'unit'      => 'DAY',
	),
);

/* Drop the plugin's English samples; keep anything else the store may have created. */
$wpdb->query( "DELETE FROM {$rs_tpl_table} WHERE template_name LIKE 'Sample Email Template%'" ); // phpcs:ignore

$rs_meta_defaults = class_exists( 'Cartflows_Ca_Default_Meta' ) ? Cartflows_Ca_Default_Meta::get_instance()->get_email_template_meta_defaults() : array();
$rs_meta_defaults['use_woo_email_style'] = false;
foreach ( $rs_templates as $t ) {
	$data = array(
		'template_name'  => $t['name'],
		'email_subject'  => $t['subject'],
		'email_body'     => $t['body'],
		'is_activated'   => 1,
		'frequency'      => $t['frequency'],
		'frequency_unit' => $t['unit'],
	);
	$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$rs_tpl_table} WHERE template_name = %s", $t['name'] ) ); // phpcs:ignore
	if ( $id ) {
		$wpdb->update( $rs_tpl_table, $data, array( 'id' => $id ) );
	} else {
		$wpdb->insert( $rs_tpl_table, $data );
		$id = (int) $wpdb->insert_id;
		foreach ( $rs_meta_defaults as $meta_key => $meta_value ) {
			$wpdb->insert( $rs_meta_table, array( 'email_template_id' => $id, 'meta_key' => $meta_key, 'meta_value' => is_bool( $meta_value ) ? (int) $meta_value : (string) $meta_value ) );
		}
	}
}
rs_log( 'Recuperação de carrinho: ativada, 3 e-mails (1 h, 1 dia, 3 dias), sem cupom' );
