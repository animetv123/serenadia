<?php
/**
 * Plugin Name: Serenadia Core
 * Description: Core content model and editorial fields for Serenadia V1.
 * Version: 0.1.0
 * Requires at least: 6.2
 * Requires PHP: 8.0
 * Text Domain: serenadia-core
 *
 * @package SerenadiaCore
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function serenadia_core_register_post_type() {
	register_post_type( 'serenadia_post', array(
		'labels' => array(
			'name'          => __( 'Serenadia Posts', 'serenadia-core' ),
			'singular_name' => __( 'Serenadia Post', 'serenadia-core' ),
			'add_new_item'  => __( 'Add Serenadia Post', 'serenadia-core' ),
			'edit_item'     => __( 'Edit Serenadia Post', 'serenadia-core' ),
		),
		'public'       => true,
		'has_archive'  => true,
		'rewrite'      => array( 'slug' => 'post' ),
		'menu_icon'    => 'dashicons-megaphone',
		'show_in_rest' => true,
		'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'comments', 'revisions', 'author' ),
	) );
	register_taxonomy( 'serenadia_category', 'serenadia_post', array(
		'labels' => array( 'name' => __( 'Serenadia Categories', 'serenadia-core' ) ),
		'public' => true,
		'hierarchical' => true,
		'show_in_rest' => true,
		'rewrite' => array( 'slug' => 'serenadia-category' ),
	) );
}
add_action( 'init', 'serenadia_core_register_post_type' );

function serenadia_core_add_meta_boxes() {
	add_meta_box( 'serenadia_editorial', __( 'Serenadia editorial details', 'serenadia-core' ), 'serenadia_core_render_meta_box', 'serenadia_post', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'serenadia_core_add_meta_boxes' );

function serenadia_core_render_meta_box( $post ) {
	wp_nonce_field( 'serenadia_core_save_meta', 'serenadia_core_nonce' );
	$fields = array(
		'_serenadia_post_type' => array( 'Post type', 'select', array( 'announcement' => 'Announcement', 'update' => 'Update' ) ),
		'_serenadia_title_fa' => array( 'Persian title', 'text' ),
		'_serenadia_summary_fa' => array( 'Persian summary', 'textarea' ),
		'_serenadia_title_en' => array( 'English title', 'text' ),
		'_serenadia_summary_en' => array( 'English summary', 'textarea' ),
		'_serenadia_source_url' => array( 'Source URL', 'url' ),
		'_serenadia_image_source' => array( 'Image source', 'text' ),
		'_serenadia_verification' => array( 'Verification', 'select', array( 'verified' => 'Verified', 'reported' => 'Reported', 'unconfirmed' => 'Unconfirmed' ) ),
	);
	echo '<style>.serenadia-field{margin:12px 0}.serenadia-field label{display:block;font-weight:600;margin-bottom:5px}.serenadia-field input,.serenadia-field textarea,.serenadia-field select{width:100%;max-width:620px}</style>';
	foreach ( $fields as $key => $field ) {
		$value = get_post_meta( $post->ID, $key, true );
		echo '<div class="serenadia-field"><label for="' . esc_attr( $key ) . '">' . esc_html( $field[0] ) . '</label>';
		if ( 'select' === $field[1] ) {
			echo '<select id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">';
			foreach ( $field[2] as $option => $label ) {
				echo '<option value="' . esc_attr( $option ) . '" ' . selected( $value, $option, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'textarea' === $field[1] ) {
			echo '<textarea rows="3" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">' . esc_textarea( $value ) . '</textarea>';
		} else {
			echo '<input type="' . esc_attr( $field[1] ) . '" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '">';
		}
		echo '</div>';
	}
}
function serenadia_core_save_meta( $post_id ) {
	if ( ! isset( $_POST['serenadia_core_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['serenadia_core_nonce'] ) ), 'serenadia_core_save_meta' ) ) { return; }
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
	if ( ! current_user_can( 'edit_post', $post_id ) ) { return; }
	$keys = array( '_serenadia_post_type', '_serenadia_title_fa', '_serenadia_summary_fa', '_serenadia_title_en', '_serenadia_summary_en', '_serenadia_source_url', '_serenadia_image_source', '_serenadia_verification' );
	foreach ( $keys as $key ) {
		if ( ! isset( $_POST[ $key ] ) ) { continue; }
		$value = wp_unslash( $_POST[ $key ] );
		if ( '_serenadia_source_url' === $key ) { $value = esc_url_raw( $value ); }
		elseif ( false !== strpos( $key, 'summary' ) ) { $value = sanitize_textarea_field( $value ); }
		else { $value = sanitize_text_field( $value ); }
		update_post_meta( $post_id, $key, $value );
	}
}
add_action( 'save_post_serenadia_post', 'serenadia_core_save_meta' );

function serenadia_core_prevent_incomplete_publish( $data, $postarr ) {
	if ( 'serenadia_post' !== $data['post_type'] || ! in_array( $data['post_status'], array( 'publish', 'future' ), true ) ) { return $data; }
	$id = isset( $postarr['ID'] ) ? absint( $postarr['ID'] ) : 0;
	$fa = isset( $_POST['_serenadia_title_fa'] ) ? sanitize_text_field( wp_unslash( $_POST['_serenadia_title_fa'] ) ) : get_post_meta( $id, '_serenadia_title_fa', true );
	$en = isset( $_POST['_serenadia_title_en'] ) ? sanitize_text_field( wp_unslash( $_POST['_serenadia_title_en'] ) ) : get_post_meta( $id, '_serenadia_title_en', true );
	if ( '' === trim( $fa ) || '' === trim( $en ) ) {
		$data['post_status'] = 'draft';
		if ( ! empty( $_POST['post_status'] ) ) { add_filter( 'redirect_post_location', function( $location ) { return add_query_arg( 'serenadia_translation_required', '1', $location ); } ); }
	}
	return $data;
}
add_filter( 'wp_insert_post_data', 'serenadia_core_prevent_incomplete_publish', 10, 2 );
function serenadia_core_admin_notice() {
	if ( isset( $_GET['serenadia_translation_required'] ) ) {
		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'Add both Persian and English titles before publishing this post.', 'serenadia-core' ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'serenadia_core_admin_notice' );
