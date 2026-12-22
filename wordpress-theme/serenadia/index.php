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
