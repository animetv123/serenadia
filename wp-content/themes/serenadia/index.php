<?php
/**
 * Fallback template.
 *
 * @package Serenadia
 */
get_header();
if ( have_posts() ) :
	while ( have_posts() ) :
		the_post();
		?>
		<article class="feed-card">
			<p class="eyebrow"><?php echo esc_html( get_post_type() ); ?></p>
			<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
			<div class="post-summary"><?php the_excerpt(); ?></div>
		</article>
		<?php
	endwhile;
	the_posts_pagination();
else :
	?><div class="empty-state"><?php esc_html_e( 'Nothing found.', 'serenadia' ); ?></div><?php
endif;
get_footer();
