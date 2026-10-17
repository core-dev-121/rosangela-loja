<?php
defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="wrap page-text empty-state">
	<span class="eyebrow">404</span>
	<h1><?php esc_html_e( 'Página não encontrada', 'rosangela' ); ?></h1>
	<p><?php esc_html_e( 'O endereço pode ter mudado. Tente buscar o produto ou volte para a loja.', 'rosangela' ); ?></p>
	<?php rosangela_search_form( 'search-404' ); ?>
	<p><a class="btn" href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ); ?>"><?php esc_html_e( 'Ir para a loja', 'rosangela' ); ?></a></p>
</div>
<?php
get_footer();
