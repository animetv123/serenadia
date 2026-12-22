<?php
/**
 * Single Serenadia post.
 *
 * @package Serenadia
 */
get_header();
while ( have_posts() ) :
	the_post();
	$source = get_post_meta( get_the_ID(), '_serenadia_source_url', true );
	$verification = get_post_meta( get_the_ID(), '_serenadia_verification', true );
	?>
	<article <?php post_class( 'single-post' ); ?>>
		<a class="back-link" href="<?php echo esc_url( home_url( '/' ) ); ?>">← <?php esc_html_e( 'Back to feed', 'serenadia' ); ?></a>
		<p class="eyebrow"><?php echo esc_html( ucfirst( get_post_meta( get_the_ID(), '_serenadia_post_type', true ) ?: 'Update' ) ); ?></p>
		<h1><?php the_title(); ?></h1>
		<div class="single-meta"><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time><?php if ( $verification ) : ?><span class="verification"><?php echo esc_html( ucfirst( $verification ) ); ?></span><?php endif; ?></div>
		<?php if ( has_post_thumbnail() ) : ?><div class="single-image"><?php the_post_thumbnail( 'full' ); ?></div><?php endif; ?>
		<div class="entry-content"><?php the_content(); ?></div>
		<?php if ( $source && esc_url( $source ) ) : ?><p class="source-link"><?php esc_html_e( 'Source:', 'serenadia' ); ?> <a href="<?php echo esc_url( $source ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( wp_parse_url( $source, PHP_URL_HOST ) ); ?></a></p><?php endif; ?>
		<section id="comments" class="comments-area"><?php comments_template(); ?></section>
	</article>
	<?php
endwhile;
get_footer();
