<?php
/**
 * Import products from produtos.json (made by catalogo/importar.py).
 *
 * Production:  wp eval-file import.php /caminho/importacao
 * Local dev:   /?rosangela_dev=importar  (reads /setup/import/)
 *
 * The folder holds produtos.json and fotos/. Products are matched by SKU, so running it
 * again updates prices, stock and texts instead of duplicating products.
 */

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
@set_time_limit( 0 );

$ri_dir = isset( $args[0] ) ? rtrim( $args[0], '/\\' ) : ( defined( 'ROSANGELA_IMPORT_DIR' ) ? ROSANGELA_IMPORT_DIR : __DIR__ . '/import' );
$ri_json = $ri_dir . '/produtos.json';
if ( ! file_exists( $ri_json ) ) {
	echo "produtos.json não encontrado em $ri_dir\n";
	return;
}
$ri_data = json_decode( file_get_contents( $ri_json ), true );

function ri_log( $msg ) {
	echo $msg . "\n"; // phpcs:ignore
	@ob_flush(); @flush();
}

/* Spreadsheet column -> attribute taxonomy slug, per top-level category. */
function ri_attr_slug( $key, $category ) {
	$map = array(
		'gender'   => 'genero',
		'color'    => 'cor',
		'dial'     => 'cor-do-mostrador',
		'material' => 'material',
		'brand'    => 'marca',
		'size'     => array( 'relogios' => 'tamanho-da-caixa', 'joias' => 'aro', 'semijoias' => 'aro' ),
		'lens_stone' => array( 'oculos-solares' => 'lente', 'joias' => 'pedra', 'semijoias' => 'pedra' ),
	);
	$slug = $map[ $key ] ?? null;
	return is_array( $slug ) ? ( $slug[ $category ] ?? null ) : $slug;
}

function ri_local_label( $key ) {
	return array( 'size' => 'Tamanho', 'lens_stone' => 'Lente', 'lens_type' => 'Tipo de lente' )[ $key ] ?? ucfirst( $key );
}

function ri_attr_taxonomy( $slug ) {
	$taxonomy = wc_attribute_taxonomy_name( $slug );
	if ( ! wc_attribute_taxonomy_id_by_name( $taxonomy ) ) {
		$labels = array( 'marca' => 'Marca', 'genero' => 'Gênero', 'cor' => 'Cor', 'cor-do-mostrador' => 'Cor do mostrador', 'tamanho-da-caixa' => 'Tamanho da caixa', 'material' => 'Material', 'lente' => 'Lente', 'aro' => 'Aro', 'pedra' => 'Pedra' );
		wc_create_attribute( array( 'name' => $labels[ $slug ] ?? ucfirst( $slug ), 'slug' => $slug, 'type' => 'select', 'order_by' => 'name', 'has_archives' => false ) );
		delete_transient( 'wc_attribute_taxonomies' );
	}
	if ( ! taxonomy_exists( $taxonomy ) ) {
		register_taxonomy( $taxonomy, array( 'product' ), array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => true, 'rewrite' => false ) );
	}
	return $taxonomy;
}

function ri_term_id( $taxonomy, $name ) {
	$term = get_term_by( 'slug', sanitize_title( $name ), $taxonomy ) ?: get_term_by( 'name', $name, $taxonomy );
	if ( $term ) {
		return (int) $term->term_id;
	}
	$new = wp_insert_term( $name, $taxonomy );
	return is_wp_error( $new ) ? 0 : (int) $new['term_id'];
}

function ri_image( $dir, $file ) {
	if ( ! $file ) {
		return 0;
	}
	$found = get_posts( array( 'post_type' => 'attachment', 'meta_key' => '_rosangela_import_src', 'meta_value' => $file, 'numberposts' => 1, 'fields' => 'ids' ) );
	if ( $found ) {
		return (int) $found[0];
	}
	$src = $dir . '/fotos/' . $file;
	if ( ! file_exists( $src ) ) {
		return 0;
	}
	$tmp = wp_tempnam( $file );
	copy( $src, $tmp );
	$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), 0 );
	if ( is_wp_error( $id ) ) {
		ri_log( "  foto $file: " . $id->get_error_message() );
		return 0;
	}
	update_post_meta( $id, '_rosangela_import_src', $file );
	return (int) $id;
}

function ri_category_ids( $slugs ) {
	$ids = array();
	foreach ( $slugs as $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $term ) {
			$ids[] = (int) $term->term_id;
		}
	}
	return $ids;
}

function ri_description( $p ) {
	$html = $p['description'] ? '<p>' . esc_html( $p['description'] ) . '</p>' : '';
	if ( $p['specs'] ) {
		$html .= '<ul class="specs-list"><li>' . implode( '</li><li>', array_map( 'esc_html', $p['specs'] ) ) . '</li></ul>';
	}
	return $html;
}

function ri_product_attributes( $p, $variation_keys = array(), $variation_values = array() ) {
	$attrs = array();
	$pos   = 0;
	$all   = array();
	foreach ( $variation_keys as $key ) {
		$all[ $key ] = array( array_values( array_unique( array_filter( $variation_values[ $key ] ) ) ), true );
	}
	foreach ( $p['attrs'] as $key => $value ) {
		$all[ $key ] = array( (array) $value, false );
	}
	if ( ! empty( $p['brand'] ) ) {
		$all['brand'] = array( array( $p['brand'] ), false );
	}
	foreach ( $all as $key => list( $values, $is_variation ) ) {
		$slug = ri_attr_slug( $key, $p['category'] );
		$attr = new WC_Product_Attribute();
		if ( $slug ) {
			$taxonomy = ri_attr_taxonomy( $slug );
			$attr->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
			$attr->set_name( $taxonomy );
			$attr->set_options( array_map( fn( $v ) => ri_term_id( $taxonomy, $v ), $values ) );
		} else {
			$attr->set_name( ri_local_label( $key ) );
			$attr->set_options( $values );
		}
		$attr->set_visible( true );
		$attr->set_variation( $is_variation );
		$attr->set_position( $pos++ );
		$attrs[] = $attr;
	}
	return $attrs;
}

function ri_common( WC_Product $product, $p, $dir ) {
	$images = array_values( array_filter( array_map( fn( $f ) => ri_image( $dir, $f ), $p['images'] ) ) );
	$product->set_name( $p['name'] );
	$product->set_sku( $p['sku'] );
	$product->set_status( 'publish' );
	$product->set_description( ri_description( $p ) );
	$product->set_category_ids( ri_category_ids( $p['categories'] ) );
	$product->set_featured( ! empty( $p['featured'] ) );
	if ( $images ) {
		$product->set_image_id( $images[0] );
		$product->set_gallery_image_ids( array_slice( $images, 1 ) );
	}
	if ( ! empty( $p['warranty'] ) ) {
		$product->update_meta_data( '_rosangela_warranty', $p['warranty'] );
	} else {
		$product->delete_meta_data( '_rosangela_warranty' );
	}
	$product->update_meta_data( '_rosangela_imported', current_time( 'mysql' ) );
}

function ri_stock( WC_Product $product, $row ) {
	if ( null === $row['stock'] ) {
		$product->set_manage_stock( false );
		$product->set_stock_status( 'instock' );
		return;
	}
	$product->set_manage_stock( true );
	$product->set_stock_quantity( (int) $row['stock'] );
}

function ri_prices( WC_Product $product, $row ) {
	$product->set_regular_price( wc_format_decimal( $row['price'] ) );
	$product->set_sale_price( $row['sale_price'] ? wc_format_decimal( $row['sale_price'] ) : '' );
	if ( ! empty( $row['weight_g'] ) ) {
		$product->set_weight( wc_format_decimal( $row['weight_g'] / 1000 ) );
	}
	ri_package( $product );
}

/**
 * Standard shipping box (option rosangela_package: length/width/height in cm, weight in kg with the
 * product inside). When set, it wins over the spreadsheet weight, because freight is quoted on the box.
 */
function ri_package( WC_Product $product ) {
	$box = get_option( 'rosangela_package' );
	if ( ! is_array( $box ) || empty( $box['weight'] ) ) {
		return;
	}
	$product->set_length( $box['length'] );
	$product->set_width( $box['width'] );
	$product->set_height( $box['height'] );
	$product->set_weight( $box['weight'] );
}

$ri_created = $ri_updated = 0;
foreach ( $ri_data['products'] as $p ) {
	$existing = wc_get_product_id_by_sku( $p['sku'] );
	$want     = 'variable' === $p['type'] ? 'variable' : 'simple';
	$product  = $existing ? wc_get_product( $existing ) : null;
	if ( $product && $product->get_type() !== $want ) {
		$product->delete( true );
		$product = null;
	}
	if ( ! $product ) {
		$product = 'variable' === $want ? new WC_Product_Variable() : new WC_Product_Simple();
	}
	$is_new = ! $product->get_id();
	ri_common( $product, $p, $ri_dir );
	ri_package( $product );

	if ( 'simple' === $want ) {
		ri_prices( $product, $p );
		ri_stock( $product, $p );
		$product->set_attributes( ri_product_attributes( $p ) );
		$product->save();
	} else {
		$values = array();
		foreach ( $p['variation_attrs'] as $key ) {
			$values[ $key ] = array_column( array_column( $p['variations'], 'options' ), $key );
		}
		$product->set_attributes( ri_product_attributes( $p, $p['variation_attrs'], $values ) );
		$parent_id = $product->save();

		$keep = array();
		foreach ( $p['variations'] as $v ) {
			$var_id    = wc_get_product_id_by_sku( $v['sku'] );
			$variation = $var_id ? wc_get_product( $var_id ) : null;
			if ( ! $variation || ! $variation->is_type( 'variation' ) || $variation->get_parent_id() !== $parent_id ) {
				$variation = new WC_Product_Variation();
			}
			$variation->set_parent_id( $parent_id );
			$variation->set_sku( $v['sku'] );
			$atts = array();
			foreach ( $v['options'] as $key => $value ) {
				$slug = ri_attr_slug( $key, $p['category'] );
				if ( $slug ) {
					$atts[ wc_attribute_taxonomy_name( $slug ) ] = get_term( ri_term_id( wc_attribute_taxonomy_name( $slug ), $value ) )->slug;
				} else {
					$atts[ sanitize_title( ri_local_label( $key ) ) ] = $value;
				}
			}
			$variation->set_attributes( $atts );
			ri_prices( $variation, $v );
			ri_stock( $variation, $v );
			$variation->set_image_id( ri_image( $ri_dir, $v['image'] ) );
			$keep[] = $variation->save();
		}
		foreach ( array_diff( $product->get_children(), $keep ) as $old ) {
			wp_delete_post( $old, true );
		}
		WC_Product_Variable::sync( $parent_id );
	}
	$is_new ? $ri_created++ : $ri_updated++;
	ri_log( ( $is_new ? '  criado: ' : '  atualizado: ' ) . $p['name'] . ' [' . $p['sku'] . ']' . ( 'variable' === $want ? ' — ' . count( $p['variations'] ) . ' variações' : '' ) );
}

update_option( 'rosangela_catalog_version', time(), false );
wc_delete_product_transients();
ri_log( "Importação concluída: $ri_created criados, $ri_updated atualizados." );
