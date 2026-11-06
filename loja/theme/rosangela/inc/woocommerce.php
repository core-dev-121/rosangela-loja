<?php
/**
 * WooCommerce customisations.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/* ---------- Layout wrappers ---------- */

remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );

add_action( 'woocommerce_before_main_content', function () {
	echo '<div class="wrap">';
	if ( is_product() ) {
		woocommerce_breadcrumb();
	}
}, 10 );
add_action( 'woocommerce_after_main_content', fn() => print( '</div>' ), 10 );

add_filter( 'woocommerce_breadcrumb_defaults', function ( $args ) {
	$args['delimiter']   = '<span class="sep">/</span>';
	$args['wrap_before'] = '<nav class="crumbs" aria-label="' . esc_attr__( 'Você está em', 'rosangela' ) . '">';
	$args['wrap_after']  = '</nav>';
	$args['home']        = __( 'Início', 'rosangela' );
	return $args;
} );

/* The theme styles everything itself; WooCommerce's float-based layout CSS would fight the grid. */
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

add_filter( 'loop_shop_per_page', fn() => 12 );
add_filter( 'loop_shop_columns', fn() => 3 );

/* ---------- Prices: installments and Pix ---------- */

/** Number of interest-free installments for a price, honouring the minimum installment value. */
function rosangela_installments( $price ) {
	$max = max( 1, (int) rosangela_info( 'installments_max' ) );
	$min = max( 1, (float) rosangela_info( 'installment_min' ) );
	return (int) max( 1, min( $max, floor( (float) $price / $min ) ) );
}

function rosangela_price_extras_html( WC_Product $product, $context = 'loop' ) {
	$price = $product->is_type( 'variable' ) ? $product->get_variation_price( 'min', true ) : wc_get_price_to_display( $product );
	if ( ! $price ) {
		return '';
	}
	$html = '';
	$n    = rosangela_installments( $price );
	if ( $n > 1 ) {
		$html .= '<span class="inst">' . sprintf(
			/* translators: 1: installments, 2: installment value */
			esc_html__( '%1$sx de %2$s sem juros', 'rosangela' ),
			$n,
			wp_strip_all_tags( wc_price( $price / $n ) )
		) . ( 'single' === $context ? ' ' . esc_html__( 'no cartão', 'rosangela' ) : '' ) . '</span>';
	}
	$pix = (float) rosangela_info( 'pix_discount' );
	if ( $pix > 0 && 'single' === $context ) {
		$html .= '<span class="pix">' . sprintf(
			/* translators: 1: price with discount, 2: discount percent */
			esc_html__( '%1$s no Pix (%2$s%% de desconto)', 'rosangela' ),
			wp_strip_all_tags( wc_price( $price * ( 1 - $pix / 100 ) ) ),
			wc_format_localized_decimal( $pix )
		) . '</span>';
	}
	return $html;
}

/** Pix discount at checkout, when the chosen gateway is a Pix gateway. */
add_action( 'woocommerce_cart_calculate_fees', function ( WC_Cart $cart ) {
	$pix = (float) rosangela_info( 'pix_discount' );
	if ( $pix <= 0 || ! apply_filters( 'rosangela_apply_pix_discount', true ) ) {
		return;
	}
	$method = WC()->session ? (string) WC()->session->get( 'chosen_payment_method' ) : '';
	if ( false === stripos( $method, 'pix' ) ) {
		return;
	}
	$base = $cart->get_subtotal() - $cart->get_discount_total();
	if ( $base > 0 ) {
		$cart->add_fee( sprintf( __( 'Desconto Pix (%s%%)', 'rosangela' ), wc_format_localized_decimal( $pix ) ), -round( $base * $pix / 100, 2 ) );
	}
} );

add_action( 'wp_footer', function () {
	if ( ! is_checkout() || (float) rosangela_info( 'pix_discount' ) <= 0 ) {
		return;
	}
	?>
	<script>
	jQuery( function ( $ ) {
		$( 'form.checkout' ).on( 'change', 'input[name="payment_method"]', function () {
			$( document.body ).trigger( 'update_checkout' );
		} );
	} );
	</script>
	<?php
}, 30 );

add_filter( 'woocommerce_product_single_add_to_cart_text', fn() => __( 'Adicionar à sacola', 'rosangela' ) );

/* Variable products: "A partir de R$ X" instead of a price range. */
add_filter( 'woocommerce_variable_price_html', function ( $html, $product ) {
	$min = $product->get_variation_price( 'min', true );
	$max = $product->get_variation_price( 'max', true );
	if ( $min === $max ) {
		return $html;
	}
	return '<span class="from">' . esc_html__( 'A partir de', 'rosangela' ) . '</span> ' . wc_price( $min );
}, 10, 2 );

/* ---------- Photo style ---------- */

/**
 * Cut-out images (transparent PNGs, like the example products) sit padded on a cream tile;
 * real photos fill the tile edge to edge. Tag a product "recorte" to force the cut-out style.
 */
function rosangela_is_cutout( WC_Product $product ) {
	return has_term( array( 'exemplo', 'recorte' ), 'product_tag', $product->get_id() );
}

add_filter( 'body_class', function ( $classes ) {
	if ( is_product() ) {
		$product = wc_get_product( get_queried_object_id() );
		if ( $product && rosangela_is_cutout( $product ) ) {
			$classes[] = 'product-cutout';
		}
	}
	return $classes;
} );

/* ---------- Product loop (cards) ---------- */

remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );

add_filter( 'woocommerce_sale_flash', fn() => '<span class="tag">' . esc_html__( 'Oferta', 'rosangela' ) . '</span>' );

/** "Category · Subcategory" label shown above the product name. */
function rosangela_product_label( WC_Product $product ) {
	$terms = get_the_terms( $product->get_id(), 'product_cat' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}
	usort( $terms, fn( $a, $b ) => count( get_ancestors( $b->term_id, 'product_cat' ) ) <=> count( get_ancestors( $a->term_id, 'product_cat' ) ) );
	$deepest = $terms[0];
	$names   = array_reverse( array_map( fn( $id ) => get_term( $id )->name, get_ancestors( $deepest->term_id, 'product_cat' ) ) );
	$names[] = $deepest->name;
	return implode( ' · ', $names );
}

/** Top-level category slugs, for the home page tabs. */
function rosangela_product_top_cats( WC_Product $product ) {
	$slugs = array();
	foreach ( $product->get_category_ids() as $id ) {
		$ancestors = get_ancestors( $id, 'product_cat' );
		$top       = get_term( $ancestors ? end( $ancestors ) : $id, 'product_cat' );
		if ( $top && ! is_wp_error( $top ) ) {
			$slugs[] = $top->slug;
		}
	}
	return array_unique( $slugs );
}

/* ---------- Single product ---------- */

remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_sharing', 50 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );

add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	$label = rosangela_product_label( $product );
	if ( $label ) {
		echo '<span class="eyebrow">' . esc_html( $label ) . '</span>';
	}
}, 4 );

add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	$bits = array();
	if ( $product->get_sku() ) {
		$bits[] = sprintf( esc_html__( 'Ref. %s', 'rosangela' ), '<span class="sku">' . esc_html( $product->get_sku() ) . '</span>' );
	}
	if ( $product->is_in_stock() ) {
		$bits[] = esc_html__( 'Em estoque', 'rosangela' );
	}
	if ( $bits ) {
		echo '<p class="ref">' . implode( ' · ', $bits ) . '</p>';
	}
}, 6 );

add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	echo '<div class="price-box">';
	woocommerce_template_single_price();
	echo '<div class="price-extras">' . rosangela_price_extras_html( $product, 'single' ) . '</div>';
	echo '</div>';
	if ( $product->get_short_description() ) {
		echo '<div class="short-desc">';
		woocommerce_template_single_excerpt();
		echo '</div>';
	}
}, 12 );

add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	$message = sprintf( __( 'Olá! Tenho interesse no produto: %1$s (%2$s)', 'rosangela' ), $product->get_name(), get_permalink( $product->get_id() ) );
	printf(
		'<a class="btn wa-btn" href="%s" target="_blank" rel="noopener">%s%s</a>',
		esc_url( rosangela_whatsapp_url( $message ) ),
		rosangela_icon( 'whatsapp' ),
		esc_html__( 'Tirar dúvidas no WhatsApp', 'rosangela' )
	);
}, 32 );

add_action( 'woocommerce_single_product_summary', function () {
	get_template_part( 'template-parts/assurance', null, array( 'product' => $GLOBALS['product'] ) );
}, 40 );

add_filter( 'woocommerce_product_tabs', function ( $tabs ) {
	if ( isset( $tabs['additional_information'] ) ) {
		$tabs['additional_information']['title'] = __( 'Especificações', 'rosangela' );
	}
	$tabs['assurance'] = array(
		'title'    => __( 'Garantia e autenticidade', 'rosangela' ),
		'priority' => 25,
		'callback' => function () {
			$page = get_page_by_path( 'autenticidade' );
			echo '<p>' . esc_html__( 'Todos os produtos vendidos pela Rosangela são originais e acompanham nota fiscal. Os relógios acompanham certificado de autenticidade e têm o número de série informado na nota.', 'rosangela' ) . '</p>';
			echo '<p>' . esc_html__( 'Todos os produtos têm a garantia de fábrica, com o prazo informado pela marca, e a garantia legal de 90 dias. Para acionar a garantia, fale com a gente pelo WhatsApp. Você também pode desistir da compra em até 7 dias após o recebimento.', 'rosangela' ) . '</p>';
			$links = array();
			foreach ( array( 'autenticidade' => __( 'Como garantimos a autenticidade', 'rosangela' ), 'politica-de-trocas-e-devolucoes' => __( 'Política de trocas e garantia', 'rosangela' ), 'politica-de-entrega' => __( 'Política de entrega', 'rosangela' ) ) as $slug => $label ) {
				$p = get_page_by_path( $slug );
				if ( $p ) {
					$links[] = '<a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $label ) . '</a>';
				}
			}
			if ( $links ) {
				echo '<p class="tab-links">' . implode( ' · ', $links ) . '</p>';
			}
		},
	);
	if ( isset( $tabs['description'] ) ) {
		$tabs['description']['title'] = __( 'Descrição', 'rosangela' );
	}
	return $tabs;
} );

add_filter( 'woocommerce_product_description_heading', '__return_empty_string' );
add_filter( 'woocommerce_product_additional_information_heading', '__return_empty_string' );

/* Weight and dimensions are the shipping box (for freight quotes), not the product: keep them out of "Especificações". */
add_filter( 'wc_product_enable_dimensions_display', '__return_false' );

add_filter( 'woocommerce_output_related_products_args', function ( $args ) {
	$args['posts_per_page'] = 4;
	$args['columns']        = 4;
	return $args;
} );
add_filter( 'woocommerce_product_related_products_heading', fn() => __( 'Você também pode gostar', 'rosangela' ) );

add_filter( 'woocommerce_single_product_image_gallery_classes', function ( $classes ) {
	$classes[] = 'gallery';
	return $classes;
} );
add_filter( 'woocommerce_single_product_carousel_options', function ( $options ) {
	$options['directionNav'] = false;
	$options['smoothHeight'] = false; // animating height from 0 shifts the page while the slider starts
	return $options;
} );

/* ---------- Header cart counter ---------- */

add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
	$count = rosangela_cart_count();
	$fragments['b.bag-count'] = '<b class="bag-count"' . ( $count ? '' : ' hidden' ) . '>' . esc_html( $count ) . '</b>';
	return $fragments;
} );

/* ---------- Shop filters ---------- */

/** Attribute filters shown for each top-level category (taxonomy => label). */
function rosangela_filter_attributes( $top_slug ) {
	$map = array(
		'relogios'       => array( 'pa_marca', 'pa_genero', 'pa_cor', 'pa_cor-do-mostrador', 'pa_tamanho-da-caixa', 'pa_material' ),
		'oculos-solares' => array( 'pa_marca', 'pa_genero', 'pa_cor', 'pa_lente', 'pa_formato' ),
		'joias'          => array( 'pa_material', 'pa_cor', 'pa_aro', 'pa_pedra' ),
		'semijoias'      => array( 'pa_material', 'pa_cor', 'pa_aro', 'pa_pedra' ),
	);
	$taxonomies = $map[ $top_slug ] ?? array( 'pa_cor', 'pa_material', 'pa_genero' );
	return array_values( array_filter( $taxonomies, 'taxonomy_exists' ) );
}

/** Current listing URL with the shop filter query args kept, minus pagination. */
function rosangela_listing_url( $args = array(), $remove = array() ) {
	if ( is_product_category() || is_product_tag() ) {
		$base = get_term_link( get_queried_object() );
	} elseif ( is_search() ) {
		$base = add_query_arg( array( 's' => get_search_query(), 'post_type' => 'product' ), home_url( '/' ) );
	} else {
		$base = wc_get_page_permalink( 'shop' );
	}
	$keep = array();
	foreach ( $_GET as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification
		if ( preg_match( '/^(filter_|query_type_|min_price|max_price|orderby)/', $key ) ) {
			$keep[ $key ] = sanitize_text_field( wp_unslash( $value ) );
		}
	}
	$keep = array_diff_key( array_merge( $keep, $args ), array_flip( $remove ) );
	return add_query_arg( array_filter( $keep, 'strlen' ), $base );
}

/** URL toggling one attribute term in the filter. */
function rosangela_filter_toggle_url( $taxonomy, $slug ) {
	$param   = 'filter_' . wc_attribute_taxonomy_slug( $taxonomy );
	$current = isset( $_GET[ $param ] ) ? array_filter( explode( ',', wc_clean( wp_unslash( $_GET[ $param ] ) ) ) ) : array(); // phpcs:ignore
	$next    = in_array( $slug, $current, true ) ? array_diff( $current, array( $slug ) ) : array_merge( $current, array( $slug ) );
	if ( ! $next ) {
		return rosangela_listing_url( array(), array( $param, 'query_type_' . wc_attribute_taxonomy_slug( $taxonomy ) ) );
	}
	return rosangela_listing_url( array( $param => implode( ',', $next ), 'query_type_' . wc_attribute_taxonomy_slug( $taxonomy ) => 'or' ) );
}

/** Terms of a taxonomy actually used by products in the current listing scope. */
function rosangela_terms_in_scope( $taxonomy ) {
	$scope = 'all';
	$args  = array( 'status' => 'publish', 'limit' => -1, 'return' => 'ids', 'visibility' => 'catalog' );
	if ( is_product_category() ) {
		$scope            = get_queried_object()->slug;
		$args['category'] = array( $scope );
	}
	$key = 'rosangela_terms_' . md5( $taxonomy . '|' . $scope . '|' . get_option( 'rosangela_catalog_version', 0 ) );
	$ids = get_transient( $key );
	if ( false === $ids ) {
		$product_ids = wc_get_products( $args );
		$terms       = $product_ids ? wp_get_object_terms( $product_ids, $taxonomy, array( 'fields' => 'ids' ) ) : array();
		$ids         = is_wp_error( $terms ) ? array() : array_values( array_unique( $terms ) );
		set_transient( $key, $ids, DAY_IN_SECONDS );
	}
	return $ids ? get_terms( array( 'taxonomy' => $taxonomy, 'include' => $ids, 'hide_empty' => false, 'orderby' => 'menu_order' ) ) : array();
}

/* Bump the catalog version whenever a product changes, so filter caches refresh. */
add_action( 'woocommerce_update_product', fn() => update_option( 'rosangela_catalog_version', time(), false ) );
add_action( 'woocommerce_new_product', fn() => update_option( 'rosangela_catalog_version', time(), false ) );

function rosangela_price_ranges() {
	return array(
		array( 0, 500, __( 'Até R$ 500', 'rosangela' ) ),
		array( 500, 1000, __( 'R$ 500 a R$ 1.000', 'rosangela' ) ),
		array( 1000, 2000, __( 'R$ 1.000 a R$ 2.000', 'rosangela' ) ),
		array( 2000, 0, __( 'Acima de R$ 2.000', 'rosangela' ) ),
	);
}

function rosangela_top_category_slug() {
	if ( ! is_product_category() ) {
		return '';
	}
	$term      = get_queried_object();
	$ancestors = get_ancestors( $term->term_id, 'product_cat' );
	return $ancestors ? get_term( end( $ancestors ), 'product_cat' )->slug : $term->slug;
}

/** Labels of the active filters, each with its removal URL. */
function rosangela_active_filters() {
	$active = array();
	foreach ( WC_Query::get_layered_nav_chosen_attributes() as $taxonomy => $data ) {
		foreach ( $data['terms'] as $slug ) {
			$term = get_term_by( 'slug', $slug, $taxonomy );
			if ( $term ) {
				$active[] = array( $term->name, rosangela_filter_toggle_url( $taxonomy, $slug ) );
			}
		}
	}
	if ( isset( $_GET['min_price'] ) || isset( $_GET['max_price'] ) ) { // phpcs:ignore
		foreach ( rosangela_price_ranges() as [ $min, $max, $label ] ) {
			if ( (string) $min === ( $_GET['min_price'] ?? '' ) && (string) ( $max ?: '' ) === ( $_GET['max_price'] ?? '' ) ) { // phpcs:ignore
				$active[] = array( $label, rosangela_listing_url( array(), array( 'min_price', 'max_price' ) ) );
			}
		}
	}
	return $active;
}
