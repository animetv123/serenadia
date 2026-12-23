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
    $android_apk_id = isset( $footer_settings['android_apk_id'] ) ? absint( $footer_settings['android_apk_id'] ) : 0;
    $android_apk_url = $android_apk_id ? wp_get_attachment_url( $android_apk_id ) : false;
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
            'androidApkUrl' => $android_apk_url ? esc_url_raw( $android_apk_url ) : '',
            'pages' => array(
                'about' => array(
                    'titleEn' => isset( $footer_settings['about_title_en'] ) ? sanitize_text_field( $footer_settings['about_title_en'] ) : 'About Serenadia',
                    'titleFa' => isset( $footer_settings['about_title_fa'] ) ? sanitize_text_field( $footer_settings['about_title_fa'] ) : 'درباره سرنادیا',
                    'contentEn' => isset( $footer_settings['about_content_en'] ) ? sanitize_textarea_field( $footer_settings['about_content_en'] ) : "Serenadia is an independent platform for concise news and announcements from the anime industry.\n\nOur goal is to make the latest updates easier to follow through a clean reading experience and bilingual Persian and English content.\n\nEach news post includes its source and an editorial verification status, so readers can understand where the information comes from.",
                    'contentFa' => isset( $footer_settings['about_content_fa'] ) ? sanitize_textarea_field( $footer_settings['about_content_fa'] ) : "سرنادیا یک پلتفرم مستقل برای انتشار خبرها و اطلاعیه‌های کوتاه از صنعت انیمه است.\n\nهدف ما این است که دنبال‌کردن تازه‌ترین خبرها را با تجربه‌ای ساده و خوانا و محتوای فارسی و انگلیسی آسان‌تر کنیم.\n\nهر خبر همراه با منبع و وضعیت بررسی تحریریه منتشر می‌شود تا خوانندگان بتوانند منشأ اطلاعات را بهتر بشناسند.",
                ),
                'installation' => array(
                    'titleEn' => isset( $footer_settings['installation_title_en'] ) ? sanitize_text_field( $footer_settings['installation_title_en'] ) : 'Installation Guide',
                    'titleFa' => isset( $footer_settings['installation_title_fa'] ) ? sanitize_text_field( $footer_settings['installation_title_fa'] ) : 'راهنمای نصب',
                    'contentEn' => isset( $footer_settings['installation_content_en'] ) ? sanitize_textarea_field( $footer_settings['installation_content_en'] ) : "Android\nThe Android app is designed for Android 8.0 and later. The updated APK will be published here after the staging version has been tested and approved.\n\niPhone and iPad\nYou can add Serenadia to your Home Screen as a web app using Safari.\n1. Open the Serenadia website in Safari.\n2. Tap the Share button.\n3. Choose “Add to Home Screen”, then tap “Add”.\n\nWindows\nYou can install Serenadia as a web app in Microsoft Edge or Google Chrome.\n1. Open Serenadia in Edge or Chrome.\n2. Select the Install icon in the address bar, or choose the install option from the browser menu.\n3. Confirm by selecting Install.",
                    'contentFa' => isset( $footer_settings['installation_content_fa'] ) ? sanitize_textarea_field( $footer_settings['installation_content_fa'] ) : "اندروید\nاپلیکیشن اندروید سرنادیا برای Android 8.0 و نسخه‌های جدیدتر طراحی شده است. فایل APK پس از آزمایش و تأیید نسخه آزمایشی در همین بخش منتشر می‌شود.\n\nآیفون و آیپد\nمی‌توانید سرنادیا را با مرورگر Safari به‌صورت وب‌اپلیکیشن به صفحه اصلی اضافه کنید.\n۱. وب‌سایت سرنادیا را در Safari باز کنید.\n۲. روی دکمه Share بزنید.\n۳. گزینه Add to Home Screen و سپس Add را انتخاب کنید.\n\nویندوز\nمی‌توانید سرنادیا را در مرورگرهای Microsoft Edge یا Google Chrome نصب کنید.\n۱. وب‌سایت سرنادیا را در Edge یا Chrome باز کنید.\n۲. آیکون Install در نوار نشانی یا گزینه نصب در منوی مرورگر را انتخاب کنید.\n۳. نصب را تأیید کنید.",
                ),
                'contact' => array(
                    'titleEn' => isset( $footer_settings['contact_title_en'] ) ? sanitize_text_field( $footer_settings['contact_title_en'] ) : 'Contact Us',
                    'titleFa' => isset( $footer_settings['contact_title_fa'] ) ? sanitize_text_field( $footer_settings['contact_title_fa'] ) : 'تماس با ما',
                    'contentEn' => isset( $footer_settings['contact_content_en'] ) ? sanitize_textarea_field( $footer_settings['contact_content_en'] ) : 'For questions, feedback or collaboration enquiries, you can reach the Serenadia team using the contact details below.',
                    'contentFa' => isset( $footer_settings['contact_content_fa'] ) ? sanitize_textarea_field( $footer_settings['contact_content_fa'] ) : 'برای طرح پرسش، ارسال بازخورد یا پیشنهاد همکاری می‌توانید از راه‌های ارتباطی زیر با تیم سرنادیا در تماس باشید.',
                ),
            ),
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
