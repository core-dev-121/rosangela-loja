<?php
// Server side: set the standard shipping box and apply it to every product and variation.
//   wp --user=1 eval-file embalagem-remote.php <comprimento> <largura> <altura> <peso_kg>
// Without arguments it only shows the current box. Freight quotes (Melhor Envio) use these values;
// the theme hides them from the product page.
defined( 'ABSPATH' ) || exit;
if ( 4 === count( $args ) ) {
	$box = array_combine( array( 'length', 'width', 'height', 'weight' ), array_map( 'wc_format_decimal', $args ) );
	update_option( 'rosangela_package', $box, false );
	$n = 0;
	foreach ( wc_get_products( array( 'limit' => -1, 'status' => array( 'publish', 'private', 'draft' ), 'type' => array( 'simple', 'variable', 'variation' ) ) ) as $p ) {
		$items = array( $p );
		if ( $p->is_type( 'variable' ) ) {
			foreach ( $p->get_children() as $vid ) {
				$items[] = wc_get_product( $vid );
			}
		}
		foreach ( $items as $it ) {
			$it->set_length( $box['length'] );
			$it->set_width( $box['width'] );
			$it->set_height( $box['height'] );
			$it->set_weight( $box['weight'] );
			$it->save();
			$n++;
		}
	}
	echo "Caixa aplicada em $n produtos/variações.\n"; // phpcs:ignore
	wp_cache_flush();
}
$box = get_option( 'rosangela_package' );
echo $box ? "Caixa padrão: {$box['length']} x {$box['width']} x {$box['height']} cm, {$box['weight']} kg\n" : "Sem caixa padrão.\n"; // phpcs:ignore
