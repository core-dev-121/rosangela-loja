<?php
/**
 * Fallback template (blog, search outside the shop).
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="wrap page-text">
	<header class="page-head">
		<h1><?php echo is_search() ? esc_html( sprintf( __( 'Resultados para "%s"', 'rosangela' ), get_search_query() ) ) : esc_html( wp_get_document_title() ); ?></h1>
	</header>
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<article class="entry-card">
				<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
				<?php the_excerpt(); ?>
			</article>
		<?php endwhile; ?>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nada encontrado.', 'rosangela' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
