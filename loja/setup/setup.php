<?php
/**
 * Rosangela Óptica e Relojoaria — store setup.
 *
 * Idempotent: safe to run again. Creates settings, pages, categories, attributes,
 * example products (tagged "exemplo"), menus, shipping and a test payment method.
 *
 * Run as admin: local dev via /?rosangela_setup=1, production via
 * `wp eval-file setup.php` (keep the images/ and content/ folders next to it).
 */

defined( 'ABSPATH' ) || exit;

@set_time_limit( 0 );
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/nav-menu.php';

defined( 'ROSANGELA_SETUP_DIR' ) || define( 'ROSANGELA_SETUP_DIR', __DIR__ );
$dir = ROSANGELA_SETUP_DIR;
function rs_log( $msg ) {
	echo $msg . "\n"; // phpcs:ignore
	@ob_flush(); @flush();
}

/* ---------- 1. Theme ---------- */
if ( 'rosangela' !== get_stylesheet() ) {
	switch_theme( 'rosangela' );
	rs_log( 'Tema ativado: rosangela' );
}

/* ---------- 1b. Plugins (installed from wordpress.org if missing) ---------- */
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
$rs_plugins = array(
	'woocommerce/woocommerce.php',
	'woocommerce-extra-checkout-fields-for-brazil/woocommerce-extra-checkout-fields-for-brazil.php',
	'woo-cart-abandonment-recovery/woo-cart-abandonment-recovery.php',
	'webp-uploads/load.php',
	'woocommerce-mercadopago/woocommerce-mercadopago.php',
	'melhor-envio-cotacao/melhor-envio-beta.php',
);
foreach ( $rs_plugins as $file ) {
	$slug = dirname( $file );
	if ( ! file_exists( WP_PLUGIN_DIR . '/' . $file ) ) {
		$api = plugins_api( 'plugin_information', array( 'slug' => $slug, 'fields' => array( 'sections' => false ) ) );
		if ( is_wp_error( $api ) ) {
			rs_log( "  plugin $slug: " . $api->get_error_message() );
			continue;
		}
		$ok = ( new Plugin_Upgrader( new Automatic_Upgrader_Skin() ) )->install( $api->download_link );
		rs_log( "  plugin $slug: " . ( true === $ok ? 'instalado' : 'falhou' ) );
	}
	if ( ! is_plugin_active( $file ) ) {
		$result = activate_plugin( $file );
		rs_log( "  plugin $slug: " . ( is_wp_error( $result ) ? $result->get_error_message() : 'ativado' ) );
	}
}

/* Hostinger Reach (e-mail marketing, unused) loads a third-party script that sets a cookie before consent (LGPD). */
foreach ( array( 'hostinger-reach/hostinger-reach.php' ) as $file ) {
	if ( is_plugin_active( $file ) ) {
		deactivate_plugins( $file );
		rs_log( '  plugin ' . dirname( $file ) . ': desativado' );
	}
}

/* ---------- 2. Translations (WordPress, WooCommerce, plugins) ---------- */
$rs_l10n_key = md5( implode( ',', (array) get_option( 'active_plugins' ) ) . get_locale() );
if ( get_option( 'rosangela_setup_l10n' ) !== $rs_l10n_key ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	require_once ABSPATH . 'wp-admin/includes/translation-install.php';
	wp_clean_update_cache();
	wp_update_plugins();
	wp_update_themes();
	$updates = wp_get_translation_updates();
	if ( $updates ) {
		$upgrader = new Language_Pack_Upgrader( new Automatic_Upgrader_Skin() );
		$result   = $upgrader->bulk_upgrade( $updates );
		rs_log( 'Traduções instaladas: ' . count( array_filter( (array) $result ) ) . ' de ' . count( $updates ) );
	} else {
		rs_log( 'Traduções: nenhuma atualização disponível' );
	}
	update_option( 'rosangela_setup_l10n', $rs_l10n_key );
}

/* ---------- 3. WooCommerce settings ---------- */
$options = array(
	'blogname'                                     => 'Rosangela Óptica e Relojoaria',
	'blogdescription'                              => 'Desde 2001, eternizando momentos',
	'timezone_string'                              => 'America/Cuiaba',
	'date_format'                                  => 'd/m/Y',
	'time_format'                                  => 'H:i',
	'permalink_structure'                          => '/%postname%/',
	'woocommerce_store_address'                    => 'Av. Cuiabá, 370',
	'woocommerce_store_address_2'                  => 'Centro',
	'woocommerce_store_city'                       => 'Primavera do Leste',
	'woocommerce_default_country'                  => 'BR:MT',
	'woocommerce_store_postcode'                   => '78850-000',
	'woocommerce_allowed_countries'                => 'specific',
	'woocommerce_specific_allowed_countries'       => array( 'BR' ),
	'woocommerce_ship_to_countries'                => '',
	'woocommerce_default_customer_address'         => '',
	'woocommerce_currency'                         => 'BRL',
	'woocommerce_currency_pos'                     => 'left_space',
	'woocommerce_price_thousand_sep'               => '.',
	'woocommerce_price_decimal_sep'                => ',',
	'woocommerce_price_num_decimals'               => 2,
	'woocommerce_weight_unit'                      => 'kg',
	'woocommerce_dimension_unit'                   => 'cm',
	'woocommerce_calc_taxes'                       => 'no',
	'woocommerce_enable_reviews'                   => 'yes',
	'woocommerce_review_rating_verification_label' => 'yes',
	'woocommerce_enable_guest_checkout'            => 'yes',
	'woocommerce_enable_checkout_login_reminder'   => 'yes',
	'woocommerce_enable_signup_and_login_from_checkout' => 'yes',
	'woocommerce_enable_myaccount_registration'    => 'yes',
	'woocommerce_registration_generate_password'   => 'no', // customer picks a password: login never depends on an e-mail arriving
	'woocommerce_registration_generate_username'   => 'yes',
	'woocommerce_enable_ajax_add_to_cart'          => 'yes',
	'woocommerce_cart_redirect_after_add'          => 'no',
	'woocommerce_thumbnail_cropping'               => '1:1',
	'woocommerce_coming_soon'                      => 'no',
	'woocommerce_store_pages_only'                 => 'no',
	'woocommerce_email_from_name'                  => 'Rosangela Óptica e Relojoaria',
	'woocommerce_show_marketplace_suggestions'     => 'no',
	'woocommerce_task_list_hidden'                 => 'yes',
	'woocommerce_task_list_complete'               => 'yes',
	'woocommerce_onboarding_profile'               => array( 'skipped' => true ),
	'woocommerce_hold_stock_minutes'               => 60,
	/* Saved by WooCommerce in English before the translation existed. */
	'woocommerce_checkout_privacy_policy_text'     => 'Seus dados pessoais serão usados para processar o seu pedido, apoiar a sua experiência neste site e para outros fins descritos na nossa [privacy_policy].',
	'woocommerce_registration_privacy_policy_text' => 'Seus dados pessoais serão usados para apoiar a sua experiência neste site, gerenciar o acesso à sua conta e para outros fins descritos na nossa [privacy_policy].',
);
foreach ( $options as $key => $value ) {
	update_option( $key, $value );
}
rs_log( 'Configurações da loja aplicadas' );

/* ---------- helpers ---------- */
/** Absolute URL with the site's own scheme (WP-CLI has no HTTPS request, so core would return http://). */
function rs_url( $url ) {
	return set_url_scheme( $url, wp_parse_url( home_url(), PHP_URL_SCHEME ) );
}

function rs_image( $name ) {
	$found = get_posts( array( 'post_type' => 'attachment', 'meta_key' => '_rosangela_src', 'meta_value' => $name, 'numberposts' => 1, 'fields' => 'ids' ) );
	if ( $found ) {
		return $found[0];
	}
	$src = ROSANGELA_SETUP_DIR . '/images/' . $name . '.png';
	if ( ! file_exists( $src ) ) {
		rs_log( "  imagem não encontrada: $name" );
		return 0;
	}
	$tmp = wp_tempnam( $name . '.png' );
	copy( $src, $tmp );
	$id = media_handle_sideload( array( 'name' => $name . '.png', 'tmp_name' => $tmp ), 0, ucfirst( str_replace( '-', ' ', $name ) ) );
	if ( is_wp_error( $id ) ) {
		rs_log( '  erro na imagem ' . $name . ': ' . $id->get_error_message() );
		return 0;
	}
	update_post_meta( $id, '_rosangela_src', $name );
	return $id;
}

function rs_page( $slug, $title, $content, $extra = array() ) {
	$page = get_page_by_path( $slug, OBJECT, 'page' );
	$data = array_merge( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_content' => $content,
	), $extra );
	if ( $page ) {
		$data['ID'] = $page->ID;
		return wp_update_post( $data );
	}
	return wp_insert_post( $data );
}

function rs_term( $taxonomy, $name, $slug, $parent = 0, $args = array() ) {
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( $term ) {
		wp_update_term( $term->term_id, $taxonomy, array_merge( array( 'name' => $name, 'parent' => $parent ), $args ) );
		return $term->term_id;
	}
	$result = wp_insert_term( $name, $taxonomy, array_merge( array( 'slug' => $slug, 'parent' => $parent ), $args ) );
	return is_wp_error( $result ) ? 0 : $result['term_id'];
}

/* ---------- 4. Pages ---------- */
WC_Install::create_pages();
$read = fn( $f ) => file_get_contents( $dir . '/content/' . $f );

$pages = array();
$pages['inicio']        = rs_page( 'inicio', 'Início', '' );
$pages['a-loja']        = rs_page( 'a-loja', 'A Loja', '<p>Desde 2001, a Rosangela Óptica e Relojoaria faz parte de momentos importantes das famílias de Primavera do Leste: o primeiro relógio, o presente de formatura, a aliança, o óculos certo para cada estilo.</p><p>Agora a nossa vitrine também está online. Você escolhe com calma, compra com segurança e recebe em casa ou retira na loja, com o mesmo atendimento de sempre.</p><h2>Nosso compromisso</h2><ul><li>Produtos originais, com nota fiscal.</li><li>Relógios com certificado de autenticidade e número de série.</li><li>Garantia de fábrica em todos os produtos, com a nossa ajuda para acionar.</li><li>Atendimento próximo, pelo WhatsApp ou no balcão.</li></ul>' );
$pages['autenticidade'] = rs_page( 'autenticidade', 'Como garantimos a autenticidade', '<p>Relógio de grife é um dos produtos mais falsificados do mundo. Por isso, cada peça vendida pela Rosangela passa pelos mesmos cuidados da nossa loja física.</p><h2>O que você recebe</h2><ul><li><strong>Nota fiscal</strong> emitida pela loja, com o <strong>número de série</strong> do relógio.</li><li><strong>Certificado de autenticidade</strong> e manual do fabricante.</li><li><strong>Embalagem original</strong> da marca e embalagem de presente da Rosangela.</li><li><strong>Garantia de fábrica</strong>, com o prazo informado no certificado da marca.</li></ul><h2>Ficou com dúvida?</h2><p>Fale com a gente pelo WhatsApp antes de comprar. Podemos enviar fotos e vídeos da peça, do certificado e do número de série.</p>' );
$pages['contato']       = rs_page( 'contato', 'Contato', '[rosangela_contato]' );
$pages['trocas']        = rs_page( 'politica-de-trocas-e-devolucoes', 'Política de Trocas e Devoluções', $read( 'trocas.html' ) );
$pages['entrega']       = rs_page( 'politica-de-entrega', 'Política de Entrega', $read( 'entrega.html' ) );
$pages['privacidade']   = rs_page( 'politica-de-privacidade', 'Política de Privacidade', $read( 'privacidade.html' ) );

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $pages['inicio'] );
update_option( 'wp_page_for_privacy_policy', $pages['privacidade'] );

/* Classic cart and checkout: most compatible with Mercado Pago and the Brazilian checkout fields. */
wp_update_post( array( 'ID' => wc_get_page_id( 'cart' ), 'post_content' => '<!-- wp:shortcode -->[woocommerce_cart]<!-- /wp:shortcode -->', 'post_title' => 'Sacola' ) );
wp_update_post( array( 'ID' => wc_get_page_id( 'checkout' ), 'post_content' => '<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->', 'post_title' => 'Finalizar compra' ) );
wp_update_post( array( 'ID' => wc_get_page_id( 'myaccount' ), 'post_content' => '<!-- wp:shortcode -->[woocommerce_my_account]<!-- /wp:shortcode -->', 'post_title' => 'Minha conta' ) );
wp_update_post( array( 'ID' => wc_get_page_id( 'shop' ), 'post_title' => 'Loja' ) );
foreach ( array( 'shop' => 'loja', 'cart' => 'sacola', 'checkout' => 'finalizar-compra', 'myaccount' => 'minha-conta' ) as $wc_page => $slug ) {
	wp_update_post( array( 'ID' => wc_get_page_id( $wc_page ), 'post_name' => $slug ) );
}
update_option( 'woocommerce_permalinks', array(
	'product_base'           => '/produto',
	'category_base'          => 'categoria-produto',
	'tag_base'               => 'tag-produto',
	'attribute_base'         => '',
	'use_verbose_page_rules' => false,
) );

/* Remove WordPress sample content. */
foreach ( array( 'hello-world', 'ola-mundo' ) as $slug ) {
	$p = get_page_by_path( $slug, OBJECT, 'post' );
	if ( $p ) {
		wp_delete_post( $p->ID, true );
	}
}
foreach ( array( 'sample-page', 'pagina-exemplo', 'privacy-policy' ) as $slug ) {
	$p = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $p && ! in_array( $p->ID, $pages, true ) ) {
		wp_delete_post( $p->ID, true );
	}
}
rs_log( 'Páginas criadas: ' . count( $pages ) . ' + páginas da WooCommerce' );

/* ---------- 5. Categories ---------- */
$cats = array(
	'relogios'       => array( 'Relógios', 'Relógios de grife masculinos e femininos, com certificado de autenticidade e garantia.', 'relogio-prata', 1, array( 'relogios-masculinos' => 'Masculinos', 'relogios-femininos' => 'Femininos' ) ),
	'oculos-solares' => array( 'Óculos Solares', 'Óculos de sol com proteção UV, das armações clássicas às mais atuais.', 'oculos-dourado', 2, array( 'oculos-masculinos' => 'Masculinos', 'oculos-femininos' => 'Femininos' ) ),
	'joias'          => array( 'Joias', 'Joias em ouro 18k e prata 925 para presentear e marcar momentos.', 'anel-solitario', 3, array( 'joias-aneis' => 'Anéis', 'joias-brincos' => 'Brincos', 'joias-colares' => 'Colares', 'joias-pulseiras' => 'Pulseiras' ) ),
	'semijoias'      => array( 'Semijoias', 'Semijoias com banho de ouro 18k e ródio, para usar todos os dias.', 'colar-gota', 4, array( 'semijoias-aneis' => 'Anéis', 'semijoias-brincos' => 'Brincos', 'semijoias-colares' => 'Colares', 'semijoias-pulseiras' => 'Pulseiras' ) ),
);
$cat_ids = array();
foreach ( $cats as $slug => list( $name, $desc, $image, $order, $children ) ) {
	$id = rs_term( 'product_cat', $name, $slug, 0, array( 'description' => $desc ) );
	$cat_ids[ $slug ] = $id;
	update_term_meta( $id, 'order', $order );
	if ( $image ) {
		update_term_meta( $id, 'thumbnail_id', rs_image( $image ) );
	}
	$i = 0;
	foreach ( $children as $child_slug => $child_name ) {
		$cat_ids[ $child_slug ] = rs_term( 'product_cat', $child_name, $child_slug, $id );
		update_term_meta( $cat_ids[ $child_slug ], 'order', ++$i );
	}
}
rs_log( 'Categorias: ' . count( $cat_ids ) );

/* ---------- 6. Attributes ---------- */
$attributes = array(
	'genero'            => array( 'Gênero', array( 'Feminino', 'Masculino', 'Unissex' ) ),
	'cor'               => array( 'Cor', array( 'Dourado', 'Prateado', 'Rosé', 'Preto' ) ),
	'cor-do-mostrador'  => array( 'Cor do mostrador', array( 'Champagne', 'Preto', 'Branco', 'Verde' ) ),
	'tamanho-da-caixa'  => array( 'Tamanho da caixa', array( '34 mm', '36 mm', '40 mm', '42 mm' ) ),
	'material'          => array( 'Material', array( 'Aço inoxidável', 'Aço com banho dourado', 'Aço com banho rosé', 'Ouro 18k', 'Banho de ouro 18k', 'Banho de ródio', 'Metal' ) ),
	'lente'             => array( 'Lente', array( 'Marrom degradê', 'Fumê' ) ),
	'formato'           => array( 'Formato', array( 'Quadrado', 'Redondo', 'Aviador' ) ),
	'aro'               => array( 'Aro', array( '12', '14', '16', '18', '20', '22' ) ),
	'pedra'             => array( 'Pedra', array( 'Zircônia', 'Sem pedra' ) ),
);
foreach ( $attributes as $slug => list( $label, $terms ) ) {
	$taxonomy = wc_attribute_taxonomy_name( $slug );
	if ( ! wc_attribute_taxonomy_id_by_name( $taxonomy ) ) {
		wc_create_attribute( array( 'name' => $label, 'slug' => $slug, 'type' => 'select', 'order_by' => 'menu_order', 'has_archives' => false ) );
	}
	if ( ! taxonomy_exists( $taxonomy ) ) {
		register_taxonomy( $taxonomy, array( 'product' ), array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => true, 'rewrite' => false ) );
	}
	foreach ( $terms as $order => $term ) {
		$term_id = rs_term( $taxonomy, $term, sanitize_title( $term ) );
		update_term_meta( $term_id, 'order', $order );
	}
}
delete_transient( 'wc_attribute_taxonomies' );
rs_log( 'Atributos: ' . count( $attributes ) );

/* ---------- 7. Example products ---------- */
if ( get_option( 'rosangela_examples_removed' ) ) {
	rs_log( 'Produtos de exemplo: removidos pela loja, etapa ignorada' );
} else {
rs_term( 'product_tag', 'Novidade', 'novidade' );
rs_term( 'product_tag', 'Exemplo', 'exemplo', 0, array( 'description' => 'Produtos de exemplo do ambiente de teste. Apague todos antes de publicar a loja.' ) );

$watch_specs = array( 'Movimento' => 'Quartzo', 'Vidro' => 'Mineral', 'Resistência à água' => '5 ATM', 'Pulseira' => 'Aço com fecho dobrável' );
$products = array(
	array(
		'sku' => 'RC-3621', 'name' => 'Relógio Clássico Dourado 36 mm', 'cats' => array( 'relogios-femininos' ), 'price' => 1890,
		'images' => array( 'relogio-dourado', 'relogio-dourado-detalhe', 'relogio-dourado-pulseira', 'certificado', 'embalagem' ),
		'featured' => true, 'tags' => array( 'novidade' ),
		'short' => 'Clássico para usar todos os dias e passar de geração em geração.',
		'desc' => '<p>Caixa de 36 mm em aço com banho dourado, mostrador com índices aplicados e calendário às 3 horas.</p><p>Acompanha certificado de autenticidade, manual e a embalagem de presente da Rosangela. O ajuste da pulseira pode ser feito gratuitamente na nossa loja.</p>',
		'attrs' => array( 'genero' => array( 'Feminino' ), 'cor' => array( 'Dourado' ), 'material' => array( 'Aço com banho dourado' ), 'tamanho-da-caixa' => array( '36 mm' ) ),
		'specs' => $watch_specs,
		'variations' => array( 'cor-do-mostrador' => array( 'Champagne' => array( 1890, 'relogio-dourado' ), 'Verde' => array( 1990, 'relogio-verde' ) ) ),
	),
	array(
		'sku' => 'RC-4210', 'name' => 'Relógio Aço Mostrador Preto 42 mm', 'cats' => array( 'relogios-masculinos' ), 'price' => 1450,
		'images' => array( 'relogio-prata', 'certificado', 'embalagem' ), 'featured' => true,
		'short' => 'Aço inoxidável escovado e mostrador preto: elegante no trabalho e no fim de semana.',
		'desc' => '<p>Caixa de 42 mm em aço inoxidável, mostrador preto com subdial de segundos e calendário.</p>',
		'attrs' => array( 'genero' => array( 'Masculino' ), 'cor' => array( 'Prateado' ), 'material' => array( 'Aço inoxidável' ), 'cor-do-mostrador' => array( 'Preto' ), 'tamanho-da-caixa' => array( '42 mm' ) ),
		'specs' => array_merge( $watch_specs, array( 'Resistência à água' => '10 ATM' ) ),
	),
	array(
		'sku' => 'RC-3405', 'name' => 'Relógio Rosé Mostrador Branco 34 mm', 'cats' => array( 'relogios-femininos' ), 'price' => 1290,
		'images' => array( 'relogio-rose', 'certificado', 'embalagem' ), 'featured' => true,
		'short' => 'Delicado, com caixa de 34 mm e acabamento rosé.',
		'desc' => '<p>Caixa de 34 mm em aço com banho rosé e mostrador branco.</p>',
		'attrs' => array( 'genero' => array( 'Feminino' ), 'cor' => array( 'Rosé' ), 'material' => array( 'Aço com banho rosé' ), 'cor-do-mostrador' => array( 'Branco' ), 'tamanho-da-caixa' => array( '34 mm' ) ),
		'specs' => $watch_specs,
	),
	array(
		'sku' => 'RC-4030', 'name' => 'Relógio Dourado Mostrador Verde 40 mm', 'cats' => array( 'relogios-masculinos' ), 'price' => 1990, 'sale' => 1790,
		'images' => array( 'relogio-verde', 'certificado', 'embalagem' ), 'featured' => false,
		'short' => 'Mostrador verde profundo com caixa dourada de 40 mm.',
		'desc' => '<p>Caixa de 40 mm em aço com banho dourado e mostrador verde com calendário.</p>',
		'attrs' => array( 'genero' => array( 'Masculino' ), 'cor' => array( 'Dourado' ), 'material' => array( 'Aço com banho dourado' ), 'cor-do-mostrador' => array( 'Verde' ), 'tamanho-da-caixa' => array( '40 mm' ) ),
		'specs' => $watch_specs,
	),
	array(
		'sku' => 'OC-1201', 'name' => 'Óculos Solar Quadrado Metal Dourado', 'cats' => array( 'oculos-femininos' ), 'price' => 890,
		'images' => array( 'oculos-dourado', 'embalagem' ), 'featured' => true, 'tags' => array( 'novidade' ),
		'short' => 'Armação quadrada em metal dourado e lentes marrom degradê com proteção UV400.',
		'desc' => '<p>Acompanha estojo e flanela de limpeza.</p>',
		'attrs' => array( 'genero' => array( 'Feminino' ), 'cor' => array( 'Dourado' ), 'material' => array( 'Metal' ), 'lente' => array( 'Marrom degradê' ), 'formato' => array( 'Quadrado' ) ),
		'specs' => array( 'Proteção' => 'UV400', 'Acompanha' => 'Estojo e flanela' ),
	),
	array(
		'sku' => 'OC-1202', 'name' => 'Óculos Solar Quadrado Lente Fumê', 'cats' => array( 'oculos-masculinos' ), 'price' => 790,
		'images' => array( 'oculos-preto', 'embalagem' ), 'featured' => true,
		'short' => 'Armação em metal prateado e lentes fumê com proteção UV400.',
		'desc' => '<p>Acompanha estojo e flanela de limpeza.</p>',
		'attrs' => array( 'genero' => array( 'Unissex' ), 'cor' => array( 'Prateado' ), 'material' => array( 'Metal' ), 'lente' => array( 'Fumê' ), 'formato' => array( 'Quadrado' ) ),
		'specs' => array( 'Proteção' => 'UV400', 'Acompanha' => 'Estojo e flanela' ),
	),
	array(
		'sku' => 'JO-0101', 'name' => 'Anel Solitário Ouro 18k', 'cats' => array( 'joias-aneis' ), 'price' => 2390,
		'images' => array( 'anel-solitario', 'embalagem' ), 'featured' => true, 'tags' => array( 'novidade' ),
		'short' => 'Solitário clássico em ouro 18k com zircônia. Escolha o tamanho do aro.',
		'desc' => '<p>Não sabe o tamanho do aro? Fale com a gente pelo WhatsApp que te ajudamos a medir.</p>',
		'attrs' => array( 'material' => array( 'Ouro 18k' ), 'cor' => array( 'Dourado' ), 'pedra' => array( 'Zircônia' ) ),
		'specs' => array( 'Teor' => 'Ouro 750 (18k)' ),
		'variations' => array( 'aro' => array( '12' => array( 2390 ), '14' => array( 2390 ), '16' => array( 2390 ), '18' => array( 2390 ), '20' => array( 2390 ), '22' => array( 2390 ) ) ),
	),
	array(
		'sku' => 'JO-0102', 'name' => 'Brinco Argola Ouro 18k', 'cats' => array( 'joias-brincos' ), 'price' => 1290,
		'images' => array( 'brinco-argola', 'embalagem' ), 'featured' => false,
		'short' => 'Argola média em ouro 18k, para usar todos os dias.',
		'desc' => '<p>Fecho click, leve e confortável.</p>',
		'attrs' => array( 'material' => array( 'Ouro 18k' ), 'cor' => array( 'Dourado' ), 'pedra' => array( 'Sem pedra' ) ),
		'specs' => array( 'Teor' => 'Ouro 750 (18k)', 'Fecho' => 'Click' ),
	),
	array(
		'sku' => 'JO-0103', 'name' => 'Colar Gota Ouro 18k', 'cats' => array( 'joias-colares' ), 'price' => 1690,
		'images' => array( 'colar-gota', 'embalagem' ), 'featured' => false,
		'short' => 'Corrente fina com pingente gota em ouro 18k.',
		'desc' => '<p>Corrente de 45 cm.</p>',
		'attrs' => array( 'material' => array( 'Ouro 18k' ), 'cor' => array( 'Dourado' ), 'pedra' => array( 'Sem pedra' ) ),
		'specs' => array( 'Teor' => 'Ouro 750 (18k)', 'Comprimento' => '45 cm' ),
	),
	array(
		'sku' => 'SJ-0201', 'name' => 'Colar Gota', 'cats' => array( 'semijoias-colares' ), 'price' => 289,
		'images' => array( 'colar-gota', 'embalagem' ), 'featured' => true,
		'short' => 'Semijoia com banho de ouro 18k e pingente gota.',
		'desc' => '<p>Corrente de 45 cm com extensor.</p>',
		'attrs' => array( 'material' => array( 'Banho de ouro 18k' ), 'cor' => array( 'Dourado' ), 'pedra' => array( 'Sem pedra' ) ),
		'specs' => array( 'Banho' => 'Ouro 18k', 'Comprimento' => '45 cm + extensor' ),
	),
	array(
		'sku' => 'SJ-0202', 'name' => 'Brinco Argola Média', 'cats' => array( 'semijoias-brincos' ), 'price' => 189,
		'images' => array( 'brinco-argola', 'embalagem' ), 'featured' => true,
		'short' => 'Argola média com banho de ouro 18k.',
		'desc' => '<p>Leve e hipoalergênica.</p>',
		'attrs' => array( 'material' => array( 'Banho de ouro 18k' ), 'cor' => array( 'Dourado' ), 'pedra' => array( 'Sem pedra' ) ),
		'specs' => array( 'Banho' => 'Ouro 18k' ),
	),
	array(
		'sku' => 'SJ-0203', 'name' => 'Pulseira Rígida com Zircônias', 'cats' => array( 'semijoias-pulseiras' ), 'price' => 249,
		'images' => array( 'pulseira-zirconia', 'embalagem' ), 'featured' => false,
		'short' => 'Pulseira rígida com banho de ródio e zircônias.',
		'desc' => '<p>Abertura lateral para colocar e tirar com facilidade.</p>',
		'attrs' => array( 'material' => array( 'Banho de ródio' ), 'cor' => array( 'Prateado' ), 'pedra' => array( 'Zircônia' ) ),
		'specs' => array( 'Banho' => 'Ródio' ),
	),
);

$tax_attr = function ( $slug, $values, $variation = false, $position = 0 ) {
	$taxonomy = wc_attribute_taxonomy_name( $slug );
	$attr     = new WC_Product_Attribute();
	$attr->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
	$attr->set_name( $taxonomy );
	$attr->set_options( array_map( fn( $v ) => get_term_by( 'slug', sanitize_title( $v ), $taxonomy )->term_id, $values ) );
	$attr->set_visible( true );
	$attr->set_variation( $variation );
	$attr->set_position( $position );
	return $attr;
};

$order = 0;
foreach ( $products as $p ) {
	$existing = wc_get_product_id_by_sku( $p['sku'] );
	$variable = ! empty( $p['variations'] );
	if ( $existing ) {
		$product = wc_get_product( $existing );
		if ( $variable && ! $product->is_type( 'variable' ) ) {
			wp_delete_post( $existing, true );
			$product = new WC_Product_Variable();
		}
	} else {
		$product = $variable ? new WC_Product_Variable() : new WC_Product_Simple();
	}

	$images = array_map( 'rs_image', $p['images'] );
	$product->set_name( $p['name'] );
	$product->set_sku( $p['sku'] );
	$product->set_status( 'publish' );
	$product->set_menu_order( $order++ );
	$product->set_short_description( '<p>' . $p['short'] . '</p>' );
	$product->set_description( $p['desc'] );
	$product->set_category_ids( array_map( fn( $c ) => $cat_ids[ $c ], $p['cats'] ) );
	$product->set_tag_ids( array_map( fn( $t ) => get_term_by( 'slug', $t, 'product_tag' )->term_id, array_merge( $p['tags'] ?? array(), array( 'exemplo' ) ) ) );
	$product->set_featured( ! empty( $p['featured'] ) );
	$product->set_image_id( $images[0] );
	$product->set_gallery_image_ids( array_slice( $images, 1 ) );
	$product->set_manage_stock( false );
	$product->set_stock_status( 'instock' );
	$product->set_reviews_allowed( true );
	if ( ! $variable ) {
		$product->set_regular_price( (string) $p['price'] );
		$product->set_sale_price( isset( $p['sale'] ) ? (string) $p['sale'] : '' );
	}

	$attrs = array();
	$pos   = 0;
	if ( $variable ) {
		foreach ( $p['variations'] as $slug => $values ) {
			$attrs[] = $tax_attr( $slug, array_map( 'strval', array_keys( $values ) ), true, $pos++ );
		}
	}
	foreach ( $p['attrs'] as $slug => $values ) {
		$attrs[] = $tax_attr( $slug, $values, false, $pos++ );
	}
	foreach ( $p['specs'] as $label => $value ) {
		$local = new WC_Product_Attribute();
		$local->set_name( $label );
		$local->set_options( array( $value ) );
		$local->set_visible( true );
		$local->set_position( $pos++ );
		$attrs[] = $local;
	}
	$product->set_attributes( $attrs );
	if ( ! empty( $p['warranty'] ) ) {
		$product->update_meta_data( '_rosangela_warranty', $p['warranty'] );
	} else {
		$product->delete_meta_data( '_rosangela_warranty' );
	}
	$product_id = $product->save();

	if ( $variable ) {
		foreach ( $p['variations'] as $slug => $values ) {
			$taxonomy = wc_attribute_taxonomy_name( $slug );
			$keep     = array();
			foreach ( $values as $value => $data ) {
				$term_slug = sanitize_title( (string) $value );
				$var_id    = 0;
				foreach ( $product->get_children() as $child_id ) {
					if ( get_post_meta( $child_id, 'attribute_' . $taxonomy, true ) === $term_slug ) {
						$var_id = $child_id;
					}
				}
				$variation = $var_id ? wc_get_product( $var_id ) : new WC_Product_Variation();
				$variation->set_parent_id( $product_id );
				$variation->set_attributes( array( $taxonomy => $term_slug ) );
				$variation->set_regular_price( (string) $data[0] );
				$variation->set_stock_status( 'instock' );
				$variation->set_manage_stock( false );
				$variation->set_sku( $p['sku'] . '-' . strtoupper( $term_slug ) );
				if ( ! empty( $data[1] ) ) {
					$variation->set_image_id( rs_image( $data[1] ) );
				}
				$keep[] = $variation->save();
			}
			$default = sanitize_title( (string) array_key_first( $values ) );
			$product->set_default_attributes( 'pa_aro' === $taxonomy ? array() : array( $taxonomy => $default ) );
			$product->save();
		}
		WC_Product_Variable::sync( $product_id );
	}
	rs_log( "  produto: {$p['name']} (#$product_id)" );
}
update_option( 'rosangela_catalog_version', time(), false );
rs_log( 'Produtos de exemplo: ' . count( $products ) );
} // examples

/* ---------- 8. Menus ---------- */
function rs_menu( $name, $items ) {
	$menu = wp_get_nav_menu_object( $name );
	$id   = $menu ? $menu->term_id : wp_create_nav_menu( $name );
	foreach ( wp_get_nav_menu_items( $id ) ?: array() as $item ) {
		wp_delete_post( $item->ID, true );
	}
	foreach ( $items as $item ) {
		$parent = wp_update_nav_menu_item( $id, 0, $item[0] );
		foreach ( $item[1] ?? array() as $child ) {
			wp_update_nav_menu_item( $id, 0, array_merge( $child, array( 'menu-item-parent-id' => $parent ) ) );
		}
	}
	return $id;
}
$cat_item  = fn( $slug ) => array( 'menu-item-type' => 'taxonomy', 'menu-item-object' => 'product_cat', 'menu-item-object-id' => $cat_ids[ $slug ], 'menu-item-status' => 'publish' );
$page_item = fn( $id, $title = '' ) => array_filter( array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $id, 'menu-item-status' => 'publish', 'menu-item-title' => $title ) );

$primary = rs_menu( 'Principal', array(
	array( $cat_item( 'relogios' ), array( $cat_item( 'relogios-masculinos' ), $cat_item( 'relogios-femininos' ) ) ),
	array( $cat_item( 'oculos-solares' ), array( $cat_item( 'oculos-masculinos' ), $cat_item( 'oculos-femininos' ) ) ),
	array( $cat_item( 'joias' ), array( $cat_item( 'joias-aneis' ), $cat_item( 'joias-brincos' ), $cat_item( 'joias-colares' ), $cat_item( 'joias-pulseiras' ) ) ),
	array( $cat_item( 'semijoias' ), array( $cat_item( 'semijoias-aneis' ), $cat_item( 'semijoias-brincos' ), $cat_item( 'semijoias-colares' ), $cat_item( 'semijoias-pulseiras' ) ) ),
	array( $page_item( $pages['a-loja'] ) ),
) );
$shop_menu = rs_menu( 'Rodapé: Loja', array(
	array( $cat_item( 'relogios' ) ), array( $cat_item( 'oculos-solares' ) ), array( $cat_item( 'joias' ) ), array( $cat_item( 'semijoias' ) ),
	array( $page_item( $pages['a-loja'] ) ),
) );
$service_menu = rs_menu( 'Rodapé: Atendimento', array(
	array( $page_item( $pages['trocas'], 'Trocas e devoluções' ) ),
	array( $page_item( $pages['entrega'], 'Entrega' ) ),
	array( $page_item( $pages['autenticidade'], 'Autenticidade' ) ),
	array( $page_item( $pages['privacidade'], 'Privacidade' ) ),
	array( $page_item( wc_get_page_id( 'myaccount' ), 'Minha conta' ) ),
	array( $page_item( $pages['contato'] ) ),
) );
set_theme_mod( 'nav_menu_locations', array( 'primary' => $primary, 'footer-shop' => $shop_menu, 'footer-service' => $service_menu ) );
rs_log( 'Menus criados' );

/* ---------- 9. Shipping ---------- */
$zone = null;
foreach ( WC_Shipping_Zones::get_zones() as $z ) {
	if ( 'Brasil' === $z['zone_name'] ) {
		$zone = new WC_Shipping_Zone( $z['id'] );
	}
}
if ( ! $zone ) {
	$zone = new WC_Shipping_Zone();
	$zone->set_zone_name( 'Brasil' );
	$zone->add_location( 'BR', 'country' );
	$zone->save();
}
$methods = array_map( fn( $m ) => $m->id, $zone->get_shipping_methods() );
if ( ! in_array( 'local_pickup', $methods, true ) ) {
	$iid = $zone->add_shipping_method( 'local_pickup' );
	update_option( "woocommerce_local_pickup_{$iid}_settings", array( 'title' => 'Retirar na loja (Av. Cuiabá, 370) — grátis', 'tax_status' => 'none', 'cost' => '' ) );
}
if ( ! in_array( 'flat_rate', $methods, true ) ) {
	$iid = $zone->add_shipping_method( 'flat_rate' );
	update_option( "woocommerce_flat_rate_{$iid}_settings", array( 'title' => 'Envio pelos Correios (valor provisório)', 'tax_status' => 'none', 'cost' => '35' ) );
}
rs_log( 'Frete: retirada na loja + Correios provisório' );

/* ---------- 10. Payments (test only) ---------- */
update_option( 'woocommerce_cheque_settings', array(
	'enabled'      => 'yes',
	'title'        => 'Pedido de teste (ambiente de teste)',
	'description'  => 'Forma de pagamento apenas para testar a loja. Será substituída pelo Mercado Pago (Pix, cartão de crédito, débito e boleto).',
	'instructions' => 'Pedido de teste: nenhum pagamento foi cobrado.',
) );
foreach ( array( 'bacs', 'cod' ) as $gateway ) {
	$settings            = get_option( "woocommerce_{$gateway}_settings", array() );
	$settings['enabled'] = 'no';
	update_option( "woocommerce_{$gateway}_settings", $settings );
}
rs_log( 'Pagamento de teste ativado' );

/* ---------- 9b. Images: WebP copies with JPEG fallback (Modern Image Formats) ---------- */
update_option( 'perflab_modern_image_format', 'webp' );
update_option( 'perflab_generate_webp_and_jpeg', true );
update_option( 'webp_uploads_use_picture_element', true );
update_option( 'perflab_generate_all_fallback_sizes', true ); // JPEG at every size: e-mails and link previews need it
rs_log( 'Imagens: WebP + JPEG' );

/* ---------- 10a. Order e-mails: store branding ---------- */
foreach ( array(
	'woocommerce_email_header_image'         => rs_url( get_template_directory_uri() . '/assets/img/logo-preto.png' ),
	'woocommerce_email_header_image_width'   => 220,
	'woocommerce_email_header_alignment'     => 'center',
	'woocommerce_email_auto_sync_with_theme' => 'no',
	'woocommerce_email_base_color'           => '#0B0A09',
	'woocommerce_email_background_color'     => '#F4F0EA',
	'woocommerce_email_body_background_color'=> '#FFFFFF',
	'woocommerce_email_text_color'           => '#1A1714',
	'woocommerce_email_footer_text_color'    => '#6E655A',
	'woocommerce_email_font_family'          => 'Helvetica',
	'woocommerce_email_footer_text'          => "Rosangela Óptica e Relojoaria · Desde 2001, eternizando momentos
Av. Cuiabá, 370 · Centro · Primavera do Leste/MT · WhatsApp (66) 9 9697-2638
{site_url}",
) as $rs_key => $rs_value ) {
	update_option( $rs_key, $rs_value );
}
rs_log( 'E-mails da loja: logo, cores e rodapé aplicados' );

/* ---------- 10b. Abandoned-cart recovery ---------- */
require ROSANGELA_SETUP_DIR . '/cart-recovery.php';

/* ---------- 11. Finish ---------- */
/* Re-sync variable products last: a persistent object cache can leave the parent's stock/price summary stale. */
foreach ( wc_get_products( array( 'type' => 'variable', 'limit' => -1, 'return' => 'ids' ) ) as $rs_vid ) {
	WC_Product_Variable::sync( $rs_vid );
}
wc_delete_product_transients();
delete_transient( 'wc_attribute_taxonomies' );
flush_rewrite_rules();
/* Hosts with a persistent object cache (Hostinger/LiteSpeed) otherwise keep serving old options. */
wp_cache_flush();
rs_log( 'Pronto.' );
