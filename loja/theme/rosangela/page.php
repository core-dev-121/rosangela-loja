<?php
/**
 * Pages (policies, about, cart, checkout, account).
 */

defined( 'ABSPATH' ) || exit;

get_header();

$is_shop_page = function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );

while ( have_posts() ) :
	the_post();
	?>
	<div class="wrap <?php echo $is_shop_page ? 'page-shop' : 'page-text'; ?>">
		<header class="page-head">
			<?php if ( ! $is_shop_page ) : ?><span class="eyebrow"><?php bloginfo( 'name' ); ?></span><?php endif; ?>
			<h1><?php the_title(); ?></h1>
		</header>
		<div class="entry">
			<?php the_content(); ?>
		</div>
	</div>
	<?php
endwhile;

if ( is_page( 'a-loja' ) ) {
	get_template_part( 'template-parts/store-visit' );
}

get_footer();
