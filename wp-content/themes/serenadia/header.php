<?php
/**
 * Header template.
 *
 * @package Serenadia
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$lang = determine_locale();
$is_rtl = is_rtl();
?><!doctype html>
<html <?php language_attributes(); ?> dir="<?php echo $is_rtl ? 'rtl' : 'ltr'; ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="site-header">
	<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">SERENADIA<span>.</span></a>
	<nav class="primary-nav" aria-label="<?php esc_attr_e( 'Primary navigation', 'serenadia' ); ?>">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'serenadia' ); ?></a>
		<a href="<?php echo esc_url( home_url( '/?s=' ) ); ?>"><?php esc_html_e( 'Search', 'serenadia' ); ?></a>
	</nav>
</header>
<main class="site-main">
