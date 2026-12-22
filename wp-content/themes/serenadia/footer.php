<?php
/**
 * Footer template.
 *
 * @package Serenadia
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
</main>
<footer class="site-footer">
	<span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> SERENADIA</span>
	<span><?php esc_html_e( 'Anime industry updates', 'serenadia' ); ?></span>
</footer>
<?php wp_footer(); ?>
</body>
</html>
