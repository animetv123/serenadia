<?php
/**
 * Main template for the approved Serenadia prototype.
 * Editorial access is injected from the authenticated WordPress session.
 */
defined( 'ABSPATH' ) || exit;

$prototype_file = get_template_directory() . '/prototype.html';

if ( is_readable( $prototype_file ) ) {
    $prototype_html = file_get_contents( $prototype_file );
    $editorial_allowed = serenadia_user_can_access_editorial() ? 'true' : 'false';
    $prototype_html = str_replace(
        '/*SERENADIA_EDITORIAL_ACCESS*/',
        'window.SERENADIA_EDITORIAL_ALLOWED = ' . $editorial_allowed . ';',
        $prototype_html
    );
    $footer_settings = get_option( 'serenadia_site_settings', array() );
    $footer_settings = wp_parse_args( is_array( $footer_settings ) ? $footer_settings : array(), array(
        'x_url' => '', 'youtube_url' => '', 'contact_email' => '',
        'copyright_text' => 'هرگونه استفاده از مطالب وب‌سایت با کسب اجازه مجاز است. کلیه حقوق این وب‌سایت متعلق به سرنادیا است.',
    ) );
    $api_config = array(
        'restRoot' => esc_url_raw( rest_url( 'wp/v2/' ) ),
        'customRestRoot' => esc_url_raw( rest_url( 'serenadia/v1/' ) ),
        'avatarBaseUrl' => esc_url_raw( get_stylesheet_directory_uri() . '/assets/avatars/' ),
        'nonce'    => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
        'canEdit'  => is_user_logged_in() && current_user_can( 'edit_posts' ) && post_type_exists( 'serenadia_news' ),
        'siteInfo' => array(
            'xUrl' => ! empty( $footer_settings['x_url'] ) ? esc_url_raw( $footer_settings['x_url'] ) : '',
            'youtubeUrl' => ! empty( $footer_settings['youtube_url'] ) ? esc_url_raw( $footer_settings['youtube_url'] ) : '',
            'contactEmail' => ! empty( $footer_settings['contact_email'] ) ? sanitize_email( $footer_settings['contact_email'] ) : '',
            'copyrightText' => isset( $footer_settings['copyright_text'] ) ? sanitize_textarea_field( $footer_settings['copyright_text'] ) : '',
        ),
    );
    $prototype_html = str_replace(
        '/*SERENADIA_API_CONFIG*/',
        'window.SERENADIA_API = ' . wp_json_encode( $api_config, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT ) . ';',
        $prototype_html
    );

    nocache_headers();
    echo $prototype_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted theme template.
    exit;
}

status_header( 500 );
?><!doctype html>
<html lang="en">
<head>
    <meta charset="<?php echo esc_attr( get_bloginfo( 'charset' ) ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html( get_bloginfo( 'name' ) ); ?></title>
</head>
<body>
    <p>Serenadia prototype file is missing. Please reinstall the theme package.</p>
</body>
</html>
