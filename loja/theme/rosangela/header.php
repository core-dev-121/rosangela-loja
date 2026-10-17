<?php defined( 'ABSPATH' ) || exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Pular para o conteúdo', 'rosangela' ); ?></a>

<?php if ( rosangela_info( 'announcement' ) ) : ?>
	<div class="announce"><?php echo esc_html( rosangela_info( 'announcement' ) ); ?></div>
<?php endif; ?>

<header class="header">
	<div class="wrap">
		<div class="header-row">
			<button class="menu-btn" type="button" aria-controls="drawer" aria-expanded="false" aria-label="<?php esc_attr_e( 'Abrir menu', 'rosangela' ); ?>"><?php echo rosangela_icon( 'menu' ); ?></button>
			<?php rosangela_search_form( 'search-d' ); ?>
			<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php rosangela_logo(); ?></a>
			<div class="header-actions">
				<?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
					<a class="hide-m" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">
						<?php echo rosangela_icon( 'user' ); ?><span><?php echo is_user_logged_in() ? esc_html__( 'Minha conta', 'rosangela' ) : esc_html__( 'Entrar', 'rosangela' ); ?></span>
					</a>
					<a class="bag" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="<?php esc_attr_e( 'Sacola', 'rosangela' ); ?>">
						<?php echo rosangela_icon( 'bag' ); ?><b class="bag-count" <?php echo rosangela_cart_count() ? '' : 'hidden'; ?>><?php echo esc_html( rosangela_cart_count() ); ?></b>
					</a>
				<?php endif; ?>
			</div>
		</div>
		<?php rosangela_search_form( 'search-m' ); ?>
		<nav class="nav" aria-label="<?php esc_attr_e( 'Principal', 'rosangela' ); ?>">
			<?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'depth' => 1, 'fallback_cb' => 'rosangela_menu_fallback' ) ); ?>
		</nav>
	</div>
</header>

<div class="drawer" id="drawer" hidden>
	<div class="drawer-panel">
		<div class="drawer-head">
			<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php rosangela_logo(); ?></a>
			<button class="drawer-close" type="button" aria-label="<?php esc_attr_e( 'Fechar menu', 'rosangela' ); ?>"><?php echo rosangela_icon( 'close' ); ?></button>
		</div>
		<?php wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'depth' => 2, 'menu_class' => 'drawer-menu', 'fallback_cb' => 'rosangela_menu_fallback' ) ); ?>
		<div class="drawer-foot">
			<?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
				<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php echo rosangela_icon( 'user' ); ?><?php esc_html_e( 'Minha conta', 'rosangela' ); ?></a>
			<?php endif; ?>
			<a href="<?php echo esc_url( rosangela_whatsapp_url() ); ?>" target="_blank" rel="noopener"><?php echo rosangela_icon( 'whatsapp' ); ?><?php echo esc_html( rosangela_info( 'whatsapp_display' ) ); ?></a>
		</div>
	</div>
</div>

<main id="main" class="site-main">
