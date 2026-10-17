<?php
/**
 * Store details and sales rules, editable in Aparência > Personalizar > Dados da loja.
 */

defined( 'ABSPATH' ) || exit;

function rosangela_info_fields() {
	return array(
		'announcement'      => array( __( 'Faixa de avisos (topo)', 'rosangela' ), 'Parcele em até 10x sem juros · 5% de desconto no Pix · Retire grátis na loja', 'text' ),
		'whatsapp'          => array( __( 'WhatsApp (só números, com 55 e DDD)', 'rosangela' ), '556696972638', 'text' ),
		'whatsapp_display'  => array( __( 'WhatsApp (como aparece no site)', 'rosangela' ), '(66) 9 9697-2638', 'text' ),
		'email'             => array( __( 'E-mail de atendimento', 'rosangela' ), '', 'text' ),
		'instagram'         => array( __( 'Instagram (sem @)', 'rosangela' ), 'rosangelaoticaerelojoaria', 'text' ),
		'address'           => array( __( 'Endereço', 'rosangela' ), 'Av. Cuiabá, 370 · Centro', 'text' ),
		'city'              => array( __( 'Cidade', 'rosangela' ), 'Primavera do Leste · MT', 'text' ),
		'maps_url'          => array( __( 'Link do Google Maps', 'rosangela' ), 'https://www.google.com/maps/search/?api=1&query=Av.+Cuiab%C3%A1%2C+370%2C+Primavera+do+Leste+MT', 'url' ),
		'hours'             => array( __( 'Horário de funcionamento', 'rosangela' ), "Seg. a sex.: 8h às 12h e 13h às 18h\nSáb.: 8h às 13h\nDom.: fechado", 'textarea' ),
		'legal_name'        => array( __( 'Razão social', 'rosangela' ), 'Hudson de Souza Sanches Ltda', 'text' ),
		'cnpj'              => array( __( 'CNPJ', 'rosangela' ), '58.328.784/0001-61', 'text' ),
		'since'             => array( __( 'Ano de fundação', 'rosangela' ), '2001', 'text' ),
		'installments_max'  => array( __( 'Parcelas sem juros (máximo)', 'rosangela' ), '10', 'number' ),
		'installment_min'   => array( __( 'Valor mínimo da parcela (R$)', 'rosangela' ), '50', 'number' ),
		'pix_discount'      => array( __( 'Desconto no Pix (%) — 0 para não mostrar', 'rosangela' ), '5', 'number' ),
		'ga4_id'            => array( __( 'Google Analytics 4 (ID G-XXXX) — carrega só após o aceite de cookies', 'rosangela' ), '', 'text' ),
		'meta_pixel_id'     => array( __( 'Meta Pixel (ID) — carrega só após o aceite de cookies', 'rosangela' ), '', 'text' ),
	);
}

function rosangela_info( $key ) {
	$fields = rosangela_info_fields();
	$default = $fields[ $key ][1] ?? '';
	return get_theme_mod( 'rosangela_' . $key, $default );
}

function rosangela_whatsapp_url( $message = '' ) {
	$url = 'https://wa.me/' . preg_replace( '/\D/', '', rosangela_info( 'whatsapp' ) );
	return $message ? $url . '?text=' . rawurlencode( $message ) : $url;
}

add_action( 'customize_register', function ( WP_Customize_Manager $wp_customize ) {
	$wp_customize->add_section( 'rosangela_store', array(
		'title'    => __( 'Dados da loja', 'rosangela' ),
		'priority' => 30,
	) );
	foreach ( rosangela_info_fields() as $key => [ $label, $default, $type ] ) {
		$wp_customize->add_setting( 'rosangela_' . $key, array(
			'default'           => $default,
			'sanitize_callback' => match ( $type ) {
				'url'      => 'esc_url_raw',
				'number'   => fn( $v ) => is_numeric( $v ) ? $v + 0 : 0,
				'textarea' => 'sanitize_textarea_field',
				default    => 'sanitize_text_field',
			},
		) );
		$wp_customize->add_control( 'rosangela_' . $key, array(
			'label'   => $label,
			'section' => 'rosangela_store',
			'type'    => $type,
		) );
	}
} );
