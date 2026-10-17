<?php
/**
 * Small template helpers.
 */

defined( 'ABSPATH' ) || exit;

function rosangela_logo( $variant = 'dourado' ) {
	$file = 'preto' === $variant ? 'logo-preto.svg' : 'logo-dourado.svg';
	printf(
		'<img src="%s" alt="%s" width="1430" height="254">',
		esc_url( ROSANGELA_URI . '/assets/img/' . $file ),
		esc_attr( get_bloginfo( 'name' ) )
	);
}

function rosangela_search_form( $class = '' ) {
	?>
	<form class="search <?php echo esc_attr( $class ); ?>" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<?php echo rosangela_icon( 'search' ); ?>
		<label class="screen-reader-text" for="s-<?php echo esc_attr( $class ); ?>"><?php esc_html_e( 'Buscar produtos', 'rosangela' ); ?></label>
		<input id="s-<?php echo esc_attr( $class ); ?>" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Buscar relógios, óculos, joias…', 'rosangela' ); ?>">
		<input type="hidden" name="post_type" value="product">
	</form>
	<?php
}

/** Fallback for the primary menu: top-level product categories. */
function rosangela_menu_fallback() {
	$cats = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => false, 'exclude' => get_option( 'default_product_cat' ) ) );
	echo '<ul class="menu">';
	foreach ( is_wp_error( $cats ) ? array() : $cats as $cat ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( get_term_link( $cat ) ), esc_html( $cat->name ) );
	}
	echo '</ul>';
}

function rosangela_hours_html() {
	$lines = array_filter( array_map( 'trim', explode( "\n", rosangela_info( 'hours' ) ) ) );
	return implode( '<br>', array_map( 'esc_html', $lines ) );
}

function rosangela_cart_count() {
	return function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
}

/** [rosangela_contato]: contact block built from the store details. */
add_shortcode( 'rosangela_contato', function () {
	ob_start();
	?>
	<div class="contact-block">
		<p><?php esc_html_e( 'Fale com a gente pelo WhatsApp, por e-mail ou visite a nossa loja.', 'rosangela' ); ?></p>
		<dl class="contact-dl">
			<dt><?php esc_html_e( 'WhatsApp', 'rosangela' ); ?></dt><dd><a href="<?php echo esc_url( rosangela_whatsapp_url() ); ?>" target="_blank" rel="noopener"><?php echo esc_html( rosangela_info( 'whatsapp_display' ) ); ?></a></dd>
			<?php if ( rosangela_info( 'email' ) ) : ?>
				<dt><?php esc_html_e( 'E-mail', 'rosangela' ); ?></dt><dd><a href="mailto:<?php echo esc_attr( rosangela_info( 'email' ) ); ?>"><?php echo esc_html( rosangela_info( 'email' ) ); ?></a></dd>
			<?php endif; ?>
			<dt><?php esc_html_e( 'Endereço', 'rosangela' ); ?></dt><dd><a href="<?php echo esc_url( rosangela_info( 'maps_url' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( rosangela_info( 'address' ) . ' · ' . rosangela_info( 'city' ) ); ?></a></dd>
			<dt><?php esc_html_e( 'Horário', 'rosangela' ); ?></dt><dd><?php echo rosangela_hours_html(); ?></dd>
			<?php if ( rosangela_info( 'instagram' ) ) : ?>
				<dt><?php esc_html_e( 'Instagram', 'rosangela' ); ?></dt><dd><a href="<?php echo esc_url( 'https://www.instagram.com/' . rosangela_info( 'instagram' ) . '/' ); ?>" target="_blank" rel="noopener">@<?php echo esc_html( rosangela_info( 'instagram' ) ); ?></a></dd>
			<?php endif; ?>
		</dl>
		<div class="btns">
			<a class="btn dark" href="<?php echo esc_url( rosangela_whatsapp_url( __( 'Olá! Vim pelo site e gostaria de ajuda.', 'rosangela' ) ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Falar no WhatsApp', 'rosangela' ); ?></a>
			<a class="btn line" href="<?php echo esc_url( rosangela_info( 'maps_url' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Como chegar', 'rosangela' ); ?></a>
		</div>
	</div>
	<?php
	return ob_get_clean();
} );
