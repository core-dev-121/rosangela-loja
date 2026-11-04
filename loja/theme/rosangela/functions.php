<?php
/**
 * Rosangela Óptica e Relojoaria — theme setup.
 */

defined( 'ABSPATH' ) || exit;

define( 'ROSANGELA_VERSION', '1.5.7' );
define( 'ROSANGELA_DIR', get_template_directory() );
define( 'ROSANGELA_URI', get_template_directory_uri() );

require ROSANGELA_DIR . '/inc/store-info.php';
require ROSANGELA_DIR . '/inc/icons.php';
require ROSANGELA_DIR . '/inc/template-tags.php';
require ROSANGELA_DIR . '/inc/woocommerce.php';
require ROSANGELA_DIR . '/inc/consent.php';
require ROSANGELA_DIR . '/inc/mail.php';
require ROSANGELA_DIR . '/inc/seo.php';

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'rosangela', ROSANGELA_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );

	add_theme_support( 'woocommerce', array(
		'thumbnail_image_width' => 600,
		'single_image_width'    => 1000,
		'product_grid'          => array( 'default_columns' => 4, 'default_rows' => 3 ),
	) );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus( array(
		'primary'          => __( 'Menu principal', 'rosangela' ),
		'footer-shop'      => __( 'Rodapé: Loja', 'rosangela' ),
		'footer-service'   => __( 'Rodapé: Atendimento', 'rosangela' ),
	) );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'rosangela-fonts', 'https://fonts.googleapis.com/css2?family=Marcellus&family=Montserrat:wght@400;500;600&display=swap', array(), null );
	wp_enqueue_style( 'rosangela', ROSANGELA_URI . '/assets/css/theme.css', array(), ROSANGELA_VERSION );
	wp_enqueue_script( 'rosangela', ROSANGELA_URI . '/assets/js/theme.js', array(), ROSANGELA_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
} );

add_action( 'wp_head', function () {
	echo "<script>document.documentElement.classList.add('js');</script>
";
	echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
	echo '<meta name="theme-color" content="#0B0A09">' . "\n";
}, 1 );

/* Favicon: RR emblem, unless a Site Icon was set in the Customizer. */
add_action( 'wp_head', function () {
	if ( ! has_site_icon() ) {
		printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( ROSANGELA_URI . '/assets/img/emblema-dourado.svg' ) );
	}
} );

add_filter( 'excerpt_length', fn() => 24 );
