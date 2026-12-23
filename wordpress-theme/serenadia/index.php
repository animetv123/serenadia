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
    $api_config = array(
        'restRoot' => esc_url_raw( rest_url( 'wp/v2/' ) ),
        'customRestRoot' => esc_url_raw( rest_url( 'serenadia/v1/' ) ),
        'avatarBaseUrl' => esc_url_raw( get_stylesheet_directory_uri() . '/assets/avatars/' ),
        'nonce'    => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
        'canEdit'  => is_user_logged_in() && current_user_can( 'edit_posts' ) && post_type_exists( 'serenadia_news' ),
    );
    $prototype_html = str_replace(
        '/*SERENADIA_API_CONFIG*/',
        'window.SERENADIA_API = ' . wp_json_encode( $api_config, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT ) . ';',
        $prototype_html
    );

    $footer_settings = get_option( 'serenadia_site_settings', array() );
    $footer_settings = wp_parse_args( is_array( $footer_settings ) ? $footer_settings : array(), array(
        'x_url' => '', 'youtube_url' => '', 'contact_email' => '',
        'copyright_text' => 'هرگونه استفاده از مطالب وب‌سایت با کسب اجازه مجاز است. کلیه حقوق این وب‌سایت متعلق به سرنادیا است.',
    ) );
    $footer_links = '';
    if ( ! empty( $footer_settings['x_url'] ) ) {
        $footer_links .= '<a class="serenadia-footer-link" href="' . esc_url( $footer_settings['x_url'] ) . '" target="_blank" rel="noopener noreferrer" aria-label="Serenadia on X"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3L12 14.6 5.5 22H2.3l7.3-8.4L1.8 2h6.5l4.5 6.8L18.9 2Zm-1.1 18h1.7L7.3 3.9H5.5L17.8 20Z"/></svg><span>X</span></a>';
    }
    if ( ! empty( $footer_settings['youtube_url'] ) ) {
        $footer_links .= '<a class="serenadia-footer-link" href="' . esc_url( $footer_settings['youtube_url'] ) . '" target="_blank" rel="noopener noreferrer" aria-label="Serenadia on YouTube"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8ZM9.6 15.6V8.4l6.3 3.6-6.3 3.6Z"/></svg><span>YouTube</span></a>';
    }
    if ( ! empty( $footer_settings['contact_email'] ) ) {
        $footer_links .= '<a class="serenadia-footer-link" href="mailto:' . esc_attr( sanitize_email( $footer_settings['contact_email'] ) ) . '" aria-label="Email Serenadia"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Zm9 8L3 7v10h18V7l-9 6Zm0-2 8-4H4l8 4Z"/></svg><span>Email</span></a>';
    }
    $footer_copy = trim( (string) $footer_settings['copyright_text'] );
    $footer_markup = '<style>.serenadia-site-footer{box-sizing:border-box;width:100%;padding:24px 20px 30px;background:#101014;border-top:1px solid #29292f;color:#a1a1aa;text-align:center;font-size:13px;line-height:1.8}.serenadia-footer-links{display:flex;justify-content:center;align-items:center;gap:22px;flex-wrap:wrap;margin-bottom:14px}.serenadia-footer-link{display:inline-flex;align-items:center;gap:7px;color:#e4e4e7;text-decoration:none}.serenadia-footer-link:hover{color:#fff}.serenadia-footer-link svg{width:18px;height:18px;fill:currentColor}.serenadia-footer-copy{max-width:760px;margin:0 auto;white-space:pre-line}</style><footer class="serenadia-site-footer">';
    if ( '' !== $footer_links ) {
        $footer_markup .= '<nav class="serenadia-footer-links" aria-label="Serenadia social links">' . $footer_links . '</nav>';
    }
    if ( '' !== $footer_copy ) {
        $footer_markup .= '<div class="serenadia-footer-copy">' . esc_html( $footer_copy ) . '</div>';
    }
    $footer_markup .= '</footer>';
    $prototype_html = str_replace( '</body>', $footer_markup . '</body>', $prototype_html );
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
