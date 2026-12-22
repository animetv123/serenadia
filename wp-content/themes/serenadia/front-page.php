<?php
/**
 * Homepage feed.
 *
 * @package Serenadia
 */
get_header();
?>
<section class="feed-wrap" aria-labelledby="feed-title">
	<div class="feed-heading">
		<p class="eyebrow">SERENADIA / V1</p>
		<h1 id="feed-title"><?php esc_html_e( 'Latest updates', 'serenadia' ); ?></h1>
		<p class="muted"><?php esc_html_e( 'Short announcements and updates from the anime industry.', 'serenadia' ); ?></p>
	</div>
	<?php
	$feed = new WP_Query( array(
		'post_type'      => 'serenadia_post',
		'post_status'    => 'publish',
		'posts_per_page' => 20,
		'orderby'        => 'date',
		'order'          => 'DESC',
	) );
	if ( $feed->have_posts() ) :
		while ( $feed->have_posts() ) :
			$feed->the_post();
			$type = get_post_meta( get_the_ID(), '_serenadia_post_type', true );
			?>
			<article <?php post_class( 'feed-card' ); ?>>
				<div class="post-meta"><span><?php echo esc_html( $type ? ucfirst( $type ) : 'Update' ); ?></span><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( human_time_diff( get_the_time( 'U' ), current_time( 'timestamp' ) ) ); ?> <?php esc_html_e( 'ago', 'serenadia' ); ?></time></div>
				<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
				<div class="post-summary"><?php the_excerpt(); ?></div>
				<?php if ( has_post_thumbnail() ) : ?><a class="post-image" href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'large' ); ?></a><?php endif; ?>
				<div class="post-actions"><a href="<?php the_permalink(); ?>#comments"><?php echo esc_html( get_comments_number() ); ?> <?php esc_html_e( 'comments', 'serenadia' ); ?></a><a href="<?php the_permalink(); ?>"><?php esc_html_e( 'Read update', 'serenadia' ); ?> →</a></div>
			</article>
			<?php
		endwhile;
		the_posts_pagination();
		wp_reset_postdata();
	else :
		?><div class="empty-state"><?php esc_html_e( 'No updates have been published yet.', 'serenadia' ); ?></div><?php
	endif;
	?>
</section>
<?php get_footer(); ?>
