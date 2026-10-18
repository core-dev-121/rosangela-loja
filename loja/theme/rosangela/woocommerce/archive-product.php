<?php
/**
 * Shop, category and product search listing with filters.
 *
 * Overrides woocommerce/templates/archive-product.php.
 *
 * @version 8.6.0
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );

$top_slug   = rosangela_top_category_slug();
$current    = is_product_category() ? get_queried_object() : null;
$clear_url  = $current ? get_term_link( $current ) : wc_get_page_permalink( 'shop' );
$chip_terms = get_terms( array(
	'taxonomy'   => 'product_cat',
	'parent'     => $current ? $current->term_id : 0,
	'hide_empty' => true,
	'exclude'    => get_option( 'default_product_cat' ),
) );
if ( $current && $current->parent && ( is_wp_error( $chip_terms ) || ! $chip_terms ) ) {
	$chip_terms = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $current->parent, 'hide_empty' => true ) );
}
$chip_terms = is_wp_error( $chip_terms ) ? array() : $chip_terms;
$active     = rosangela_active_filters();
$chosen     = WC_Query::get_layered_nav_chosen_attributes();
$min_price  = isset( $_GET['min_price'] ) ? wc_clean( wp_unslash( $_GET['min_price'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification
$max_price  = isset( $_GET['max_price'] ) ? wc_clean( wp_unslash( $_GET['max_price'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
?>
<div class="wrap shop">
	<?php woocommerce_breadcrumb(); ?>

	<header class="shop-head">
		<h1><?php woocommerce_page_title(); ?></h1>
		<?php do_action( 'woocommerce_archive_description' ); ?>
		<?php if ( $chip_terms ) : ?>
			<nav class="chips" aria-label="<?php esc_attr_e( 'Subcategorias', 'rosangela' ); ?>">
				<?php foreach ( $chip_terms as $term ) : ?>
					<a class="<?php echo $current && $current->term_id === $term->term_id ? 'on' : ''; ?>" href="<?php echo esc_url( get_term_link( $term ) ); ?>"><?php echo esc_html( $term->name ); ?></a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>
	</header>

	<div class="shop-layout">
		<aside class="filters" id="filters" aria-label="<?php esc_attr_e( 'Filtros', 'rosangela' ); ?>">
			<div class="filters-head">
				<b><?php esc_html_e( 'Filtrar', 'rosangela' ); ?></b>
				<button class="filters-close" type="button" aria-label="<?php esc_attr_e( 'Fechar filtros', 'rosangela' ); ?>"><?php echo rosangela_icon( 'close' ); ?></button>
			</div>

			<?php if ( $active ) : ?>
				<div class="filter-group">
					<h2><?php esc_html_e( 'Selecionados', 'rosangela' ); ?></h2>
					<ul class="active-filters">
						<?php foreach ( $active as $item ) : ?>
							<li><a href="<?php echo esc_url( $item[1] ); ?>"><?php echo esc_html( $item[0] ); ?> <span aria-hidden="true">&times;</span></a></li>
						<?php endforeach; ?>
					</ul>
					<a class="link" href="<?php echo esc_url( $clear_url ); ?>"><?php esc_html_e( 'Limpar filtros', 'rosangela' ); ?></a>
				</div>
			<?php endif; ?>

			<?php
			foreach ( rosangela_filter_attributes( $top_slug ) as $taxonomy ) :
				$terms = rosangela_terms_in_scope( $taxonomy );
				if ( count( $terms ) < 2 && empty( $chosen[ $taxonomy ] ) ) {
					continue;
				}
				?>
				<div class="filter-group">
					<h2><?php echo esc_html( wc_attribute_label( $taxonomy ) ); ?></h2>
					<ul>
						<?php
						foreach ( $terms as $term ) :
							$on = in_array( $term->slug, $chosen[ $taxonomy ]['terms'] ?? array(), true );
							?>
							<li><a class="<?php echo $on ? 'on' : ''; ?>" href="<?php echo esc_url( rosangela_filter_toggle_url( $taxonomy, $term->slug ) ); ?>" rel="nofollow"><span class="box" aria-hidden="true"></span><?php echo esc_html( $term->name ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>

			<div class="filter-group">
				<h2><?php esc_html_e( 'Preço', 'rosangela' ); ?></h2>
				<ul>
					<?php
					foreach ( rosangela_price_ranges() as $range ) :
						list( $min, $max, $label ) = $range;
						$on = null !== $min_price && (string) $min === $min_price && (string) ( $max ? $max : '' ) === $max_price;
						if ( $on ) {
							$url = rosangela_listing_url( array(), array( 'min_price', 'max_price' ) );
						} elseif ( $max ) {
							$url = rosangela_listing_url( array( 'min_price' => (string) $min, 'max_price' => (string) $max ) );
						} else {
							$url = rosangela_listing_url( array( 'min_price' => (string) $min ), array( 'max_price' ) );
						}
						?>
						<li><a class="<?php echo $on ? 'on' : ''; ?>" href="<?php echo esc_url( $url ); ?>" rel="nofollow"><span class="box" aria-hidden="true"></span><?php echo esc_html( $label ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</div>

			<?php $rs_total = (int) $GLOBALS['wp_query']->found_posts; ?>
			<button type="button" class="btn dark filters-apply filters-close">
				<?php echo esc_html( sprintf( _n( 'Ver %s produto', 'Ver %s produtos', $rs_total, 'rosangela' ), number_format_i18n( $rs_total ) ) ); ?>
			</button>
		</aside>

		<div class="shop-main">
			<div class="toolbar">
				<button class="btn line filters-open" type="button" aria-controls="filters"><?php echo rosangela_icon( 'filter' ); ?><?php esc_html_e( 'Filtrar', 'rosangela' ); ?><?php echo $active ? ' (' . count( $active ) . ')' : ''; ?></button>
				<?php woocommerce_result_count(); ?>
				<?php woocommerce_catalog_ordering(); ?>
			</div>
			<?php
			woocommerce_output_all_notices();
			if ( woocommerce_product_loop() && wc_get_loop_prop( 'total' ) ) {
				echo '<ul class="products grid grid-3">';
				while ( have_posts() ) {
					the_post();
					do_action( 'woocommerce_shop_loop' );
					wc_get_template_part( 'content', 'product' );
				}
				echo '</ul>';
				woocommerce_pagination();
			} else {
				?>
				<div class="empty-state">
					<p><?php esc_html_e( 'Nenhum produto encontrado.', 'rosangela' ); ?></p>
					<?php if ( $active ) : ?>
						<a class="btn line" href="<?php echo esc_url( $clear_url ); ?>"><?php esc_html_e( 'Limpar filtros', 'rosangela' ); ?></a>
					<?php endif; ?>
				</div>
				<?php
			}
			?>
		</div>
	</div>
</div>
<?php
get_footer( 'shop' );
