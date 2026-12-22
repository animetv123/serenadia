<?php
/**
 * Main template for the initial Serenadia prototype wrapper.
 *
 * The original approved prototype is served unchanged in this first milestone.
 * WordPress content/API integration will be added in later iterations.
 */
defined( 'ABSPATH' ) || exit;

$prototype_file = get_template_directory() . '/prototype.html';

if ( is_readable( $prototype_file ) ) {
    readfile( $prototype_file );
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
