<?php
/**
 * Search and sharing metadata: meta description, Open Graph (WhatsApp, Instagram, Facebook
 * previews) and the store as a LocalBusiness for Google. WooCommerce already prints the
 * Product structured data. Steps aside if an SEO plugin is active.
 */

defined( 'ABSPATH' ) || exit;

function rosangela_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || class_exists( 'The_SEO_Framework\Load' );
}

function rosangela_trim_text( $text, $length = 160 ) {
	$text = strip_shortcodes( (string) $text );
	$text = preg_replace( '#</li>#i', ' · ', $text );
	$text = preg_replace( '#</(p|h[1-6]|div|ul|ol|tr)>|<br\s*/?>#i', ' ', $text );
	$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $text ) ), " ·\t\n" );
	if ( mb_strlen( $text ) <= $length ) {
		return $text;
	}
	$cut = mb_substr( $text, 0, $length - 1 );
	return preg_replace( '/\s+\S*$/u', '', $cut ) . '…';
}

/** Title, description, image and type for the current page. */
function rosangela_seo_data() {
	$default_desc = __( 'Relógios de grife, óculos solares, joias e semijoias em Primavera do Leste/MT. Produtos originais, com nota fiscal e garantia de fábrica. Desde 2001, eternizando momentos.', 'rosangela' );
	$data         = array(
		'title'       => wp_get_document_title(),
		'description' => $default_desc,
		'image'       => get_template_directory_uri() . '/assets/img/og-default.jpg',
		'type'        => 'website',
		'url'         => home_url( add_query_arg( array() ) ),
	);

	if ( function_exists( 'is_product' ) && is_product() ) {
		$product = wc_get_product( get_queried_object_id() );
		if ( $product ) {
			$data['type']        = 'product';
			$data['description'] = rosangela_trim_text( $product->get_short_description() ?: $product->get_description() ?: $default_desc );
			$data['url']         = get_permalink( $product->get_id() );
			if ( $product->get_image_id() ) {
				$data['image'] = wp_get_attachment_image_url( $product->get_image_id(), 'large' );
			}
			$data['price'] = wc_get_price_to_display( $product );
		}
	} elseif ( function_exists( 'is_product_category' ) && is_product_category() ) {
		$term = get_queried_object();
		$data['description'] = rosangela_trim_text( $term->description ?: $default_desc );
		$data['url']         = get_term_link( $term );
		$thumb               = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		if ( $thumb ) {
			$data['image'] = wp_get_attachment_image_url( $thumb, 'large' );
		}
	} elseif ( is_singular() && ! is_front_page() ) {
		$post                = get_queried_object();
		$data['description'] = rosangela_trim_text( has_excerpt( $post ) ? $post->post_excerpt : $post->post_content ) ?: $default_desc;
		$data['url']         = get_permalink( $post );
	} elseif ( is_front_page() ) {
		$data['url'] = home_url( '/' );
	}
	return $data;
}

add_action( 'wp_head', function () {
	if ( rosangela_seo_plugin_active() || is_admin() ) {
		return;
	}
	$d = rosangela_seo_data();
	printf( '<meta name="description" content="%s">' . "\n", esc_attr( $d['description'] ) );
	if ( ! is_search() && ! is_404() ) {
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( is_paged() ? get_pagenum_link( get_query_var( 'paged' ) ) : $d['url'] ) );
	}
	$og = array(
		'og:locale'      => 'pt_BR',
		'og:site_name'   => get_bloginfo( 'name' ),
		'og:type'        => $d['type'],
		'og:title'       => $d['title'],
		'og:description' => $d['description'],
		'og:url'         => $d['url'],
		'og:image'       => $d['image'],
	);
	if ( isset( $d['price'] ) && $d['price'] ) {
		$og['product:price:amount']   = wc_format_decimal( $d['price'], 2 );
		$og['product:price:currency'] = get_woocommerce_currency();
	}
	foreach ( $og as $property => $content ) {
		if ( $content ) {
			printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $property ), esc_attr( $content ) );
		}
	}
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
}, 3 );

/* WordPress prints its own canonical on singular pages; ours covers every page type. */
add_action( 'wp', function () {
	if ( ! rosangela_seo_plugin_active() ) {
		remove_action( 'wp_head', 'rel_canonical' );
	}
} );

/* The physical store as a LocalBusiness (home page only). */
add_action( 'wp_head', function () {
	if ( rosangela_seo_plugin_active() || ! is_front_page() ) {
		return;
	}
	$hours = array(
		array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday' ), 'opens' => '08:00', 'closes' => '12:00' ),
		array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday' ), 'opens' => '13:00', 'closes' => '18:00' ),
		array( '@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'Saturday', 'opens' => '08:00', 'closes' => '13:00' ),
	);
	$data  = array(
		'@context'                  => 'https://schema.org',
		'@type'                     => 'JewelryStore',
		'name'                      => get_bloginfo( 'name' ),
		'description'               => rosangela_seo_data()['description'],
		'url'                       => home_url( '/' ),
		'logo'                      => get_template_directory_uri() . '/assets/img/logo-preto.png',
		'image'                     => get_template_directory_uri() . '/assets/img/og-default.jpg',
		'telephone'                 => '+' . preg_replace( '/\D/', '', rosangela_info( 'whatsapp' ) ),
		'priceRange'                => '$$',
		'foundingDate'              => rosangela_info( 'since' ),
		'address'                   => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => 'Av. Cuiabá, 370',
			'addressLocality' => 'Primavera do Leste',
			'addressRegion'   => 'MT',
			'postalCode'      => '78850-000',
			'addressCountry'  => 'BR',
		),
		'openingHoursSpecification' => $hours,
		'sameAs'                    => array_values( array_filter( array( rosangela_info( 'instagram' ) ? 'https://www.instagram.com/' . rosangela_info( 'instagram' ) . '/' : '' ) ) ),
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}, 4 );
