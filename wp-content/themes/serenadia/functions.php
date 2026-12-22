<?php
/**
 * Serenadia theme bootstrap.
 *
 * @package Serenadia
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function serenadia_theme_setup() {
	load_theme_textdomain( 'serenadia', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 240, 'flex-height' => true, 'flex-width' => true ) );
	register_nav_menus( array( 'primary' => __( 'Primary navigation', 'serenadia' ) ) );
}
add_action( 'after_setup_theme', 'serenadia_theme_setup' );

function serenadia_enqueue_assets() {
	$version = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'serenadia-style', get_stylesheet_uri(), array(), $version );
	wp_enqueue_script( 'serenadia-main', get_template_directory_uri() . '/assets/js/main.js', array(), $version, true );
}
add_action( 'wp_enqueue_scripts', 'serenadia_enqueue_assets' );

function serenadia_excerpt_length( $length ) {
	return 28;
}
add_filter( 'excerpt_length', 'serenadia_excerpt_length' );
