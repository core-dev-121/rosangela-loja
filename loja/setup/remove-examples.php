<?php
/**
 * Remove the example products (tag "exemplo") before the real catalog goes in.
 *
 * Production: wp --user=1 eval-file remove-examples.php
 *
 * Also deletes the example images, except those still used as category tiles (they stay
 * until real photos replace them), and records that setup.php must not recreate examples.
 */

defined( 'ABSPATH' ) || exit;

$re_ids = wc_get_products( array( 'tag' => array( 'exemplo' ), 'limit' => -1, 'status' => 'any', 'return' => 'ids' ) );
foreach ( $re_ids as $id ) {
	$product = wc_get_product( $id );
	if ( ! $product ) {
		continue;
	}
	foreach ( $product->get_children() as $child ) {
		wp_delete_post( $child, true );
	}
	$product->delete( true );
}

/* Example images: keep the ones used as category thumbnails. */
$re_in_use = array();
foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) as $term ) {
	$thumb = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $thumb ) {
		$re_in_use[] = $thumb;
	}
}
$re_imgs   = get_posts( array( 'post_type' => 'attachment', 'meta_key' => '_rosangela_src', 'numberposts' => -1, 'fields' => 'ids' ) );
$re_gone   = 0;
foreach ( $re_imgs as $img ) {
	if ( ! in_array( (int) $img, $re_in_use, true ) ) {
		wp_delete_attachment( $img, true );
		$re_gone++;
	}
}

$re_tag = get_term_by( 'slug', 'exemplo', 'product_tag' );
if ( $re_tag ) {
	wp_delete_term( $re_tag->term_id, 'product_tag' );
}

update_option( 'rosangela_examples_removed', 1 );
update_option( 'rosangela_catalog_version', time(), false );
wc_delete_product_transients();
wp_cache_flush();

echo count( $re_ids ) . " produtos de exemplo apagados, $re_gone imagens apagadas, " . count( $re_in_use ) . " imagens mantidas nas categorias.\n"; // phpcs:ignore
