<?php
// Local: delete products created by the importer (meta _rosangela_imported) and their imported photos.
header( 'Content-Type: text/plain; charset=utf-8' );
$ids = wc_get_products( array( 'limit' => -1, 'return' => 'ids', 'status' => 'any', 'meta_key' => '_rosangela_imported', 'meta_compare' => 'EXISTS' ) );
foreach ( $ids as $id ) {
	$p = wc_get_product( $id );
	foreach ( $p->get_children() as $child ) {
		wp_delete_post( $child, true );
	}
	$p->delete( true );
}
$imgs = get_posts( array( 'post_type' => 'attachment', 'meta_key' => '_rosangela_import_src', 'numberposts' => -1, 'fields' => 'ids' ) );
foreach ( $imgs as $img ) {
	wp_delete_attachment( $img, true );
}
update_option( 'rosangela_catalog_version', time(), false );
echo count( $ids ) . " produtos e " . count( $imgs ) . " fotos apagados\n";
