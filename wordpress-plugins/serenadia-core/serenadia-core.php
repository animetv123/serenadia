<?php
/**
 * Plugin Name: Serenadia Core
 * Description: Core editorial content model for Serenadia: bilingual news, categories, sources and verification.
 * Version: 0.1.6
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Serenadia
 * Text Domain: serenadia-core
 */

defined( 'ABSPATH' ) || exit;

final class Serenadia_Core {
    const POST_TYPE = 'serenadia_news';
    const TAXONOMY  = 'serenadia_news_category';
    const TYPE_TAXONOMY = 'serenadia_news_type';
    const META_KEYS = array(
        'title_fa',
        'content_fa',
        'content_source',
        'source_account_url',
        'video_url',
        'verification_status',
    );

    public static function init() {
        add_action( 'init', array( __CLASS__, 'register_content_model' ) );
        add_action( 'init', array( __CLASS__, 'register_meta' ) );
        add_action( 'rest_api_init', array( __CLASS__, 'register_comment_routes' ) );
        add_action( 'rest_api_init', array( __CLASS__, 'register_announcement_routes' ) );
        // The editorial fields are classic PHP meta boxes. Keep this CPT on
        // the classic editor so their form values and nonce are submitted
        // together with Save Draft / Publish. The REST API remains enabled
        // for the Serenadia front end.
        add_filter( 'use_block_editor_for_post_type', array( __CLASS__, 'use_classic_editor_for_news' ), 100, 2 );
        add_filter( 'use_block_editor_for_post', array( __CLASS__, 'use_classic_editor_for_news_post' ), 100, 2 );
        add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
        add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_editorial_meta' ), 10, 2 );
        add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'maybe_import_thumbnail_after_save' ), 20, 3 );
        add_action( 'rest_after_insert_' . self::POST_TYPE, array( __CLASS__, 'maybe_import_thumbnail_after_rest' ), 10, 3 );
        add_filter( 'rest_pre_insert_' . self::POST_TYPE, array( __CLASS__, 'validate_rest_publish' ), 10, 2 );
        add_filter( 'rest_pre_dispatch', array( __CLASS__, 'guard_rest_editorial_writes' ), 10, 3 );
        add_filter( 'wp_insert_post_data', array( __CLASS__, 'guard_admin_publish' ), 10, 2 );
        add_action( 'admin_notices', array( __CLASS__, 'publish_notice' ) );
    }

    /**
     * Only invited Serenadia editorial members and administrators may write news
     * or upload media through the REST API used by the public-facing prototype.
     */
    public static function guard_rest_editorial_writes( $result, $server, $request ) {
        $route  = $request->get_route();
        $method = strtoupper( $request->get_method() );

        if ( ! in_array( $method, array( 'POST', 'PUT', 'PATCH', 'DELETE' ), true ) ) {
            return $result;
        }

        $is_editorial_route = (bool) preg_match(
            '#^/wp/v2/(?:serenadia-news(?:/\\d+)?|media(?:/\\d+)?)$#',
            $route
        );

        if ( ! $is_editorial_route ) {
            return $result;
        }

        if ( current_user_can( 'manage_options' ) || current_user_can( 'serenadia_access_editorial' ) ) {
            return $result;
        }

        return new WP_Error(
            'serenadia_editorial_access_required',
            __( 'Only invited Serenadia editorial members can publish news or upload its media.', 'serenadia-core' ),
            array( 'status' => 403 )
        );
    }

    /**
     * Ensure legacy editorial meta-box fields are submitted with admin saves.
     * This does not disable the post type REST API used by the Serenadia UI.
     */
    public static function use_classic_editor_for_news( $use_block_editor, $post_type ) {
        return self::POST_TYPE === $post_type ? false : $use_block_editor;
    }

    /** Force the classic editor for individual news records as well as the post type. */
    public static function use_classic_editor_for_news_post( $use_block_editor, $post ) {
        return ( $post instanceof WP_Post && self::POST_TYPE === $post->post_type ) ? false : $use_block_editor;
    }

    public static function register_content_model() {
        register_post_type( 'serenadia_notice', array(
            'labels' => array( 'name' => __( 'Serenadia Announcements', 'serenadia-core' ), 'singular_name' => __( 'Public Announcement', 'serenadia-core' ) ),
            'public' => false, 'show_ui' => true, 'show_in_rest' => false,
            'supports' => array( 'title', 'editor', 'author' ), 'capability_type' => 'post', 'map_meta_cap' => true,
        ) );

        register_post_type(
            self::POST_TYPE,
            array(
                'labels' => array(
                    'name'               => __( 'Serenadia News', 'serenadia-core' ),
                    'singular_name'      => __( 'News Item', 'serenadia-core' ),
                    'add_new'            => __( 'Add News', 'serenadia-core' ),
                    'add_new_item'       => __( 'Add Serenadia News', 'serenadia-core' ),
                    'edit_item'          => __( 'Edit News Item', 'serenadia-core' ),
                    'new_item'           => __( 'New News Item', 'serenadia-core' ),
                    'view_item'          => __( 'View News Item', 'serenadia-core' ),
                    'search_items'       => __( 'Search Serenadia News', 'serenadia-core' ),
                    'not_found'          => __( 'No news items found.', 'serenadia-core' ),
                    'all_items'          => __( 'All News', 'serenadia-core' ),
                    'menu_name'          => __( 'Serenadia News', 'serenadia-core' ),
                ),
                'public'              => true,
                'show_in_rest'        => true,
                'rest_base'           => 'serenadia-news',
                'has_archive'         => true,
                'rewrite'             => array( 'slug' => 'news', 'with_front' => false ),
                'menu_icon'           => 'dashicons-format-aside',
                'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'author', 'revisions', 'custom-fields' ),
                'capability_type'     => 'post',
                'map_meta_cap'        => true,
                'show_in_nav_menus'   => true,
            )
        );

        register_taxonomy(
            self::TAXONOMY,
            self::POST_TYPE,
            array(
                'labels' => array(
                    'name'          => __( 'News Categories', 'serenadia-core' ),
                    'singular_name' => __( 'News Category', 'serenadia-core' ),
                ),
                'public'            => true,
                'hierarchical'      => true,
                'show_in_rest'      => true,
                'rest_base'         => 'news-categories',
                'rewrite'           => array( 'slug' => 'news-category' ),
            )
        );

        register_taxonomy(
            self::TYPE_TAXONOMY,
            self::POST_TYPE,
            array(
                'labels' => array(
                    'name'          => __( 'News Types', 'serenadia-core' ),
                    'singular_name' => __( 'News Type', 'serenadia-core' ),
                ),
                'public'            => true,
                'hierarchical'      => false,
                'show_in_rest'      => true,
                'show_ui'           => false,
                'show_admin_column' => false,
                'meta_box_cb'       => false,
                'rest_base'         => 'news-types',
                'rewrite'           => array( 'slug' => 'news-type' ),
            )
        );

        if ( ! get_option( 'serenadia_core_terms_seeded' ) ) {
            foreach ( array( 'Anime', 'Anime Events' ) as $term_name ) {
                if ( ! term_exists( $term_name, self::TAXONOMY ) ) {
                    wp_insert_term( $term_name, self::TAXONOMY );
                }
            }
            update_option( 'serenadia_core_terms_seeded', 1 );
        }

        if ( ! get_option( 'serenadia_core_types_seeded' ) ) {
            foreach ( array( 'Announcement', 'Update' ) as $type_name ) {
                if ( ! term_exists( $type_name, self::TYPE_TAXONOMY ) ) {
                    wp_insert_term( $type_name, self::TYPE_TAXONOMY );
                }
            }
            update_option( 'serenadia_core_types_seeded', 1 );
        }
    }

    public static function register_meta() {
        $fields = array(
            'title_fa' => array(
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'description' => 'Persian title; required before publishing.',
            ),
            'content_fa' => array(
                'type' => 'string',
                'sanitize_callback' => 'wp_kses_post',
                'description' => 'Persian body; required before publishing.',
            ),
            'content_source' => array(
                'type' => 'string',
                'sanitize_callback' => 'esc_url_raw',
                'description' => 'Original source URL for the news content.',
            ),
            'source_account_url' => array(
                'type' => 'string',
                'sanitize_callback' => 'esc_url_raw',
                'description' => 'Official studio social account URL.',
            ),
            'video_url' => array(
                'type' => 'string',
                'sanitize_callback' => 'esc_url_raw',
                'description' => 'External YouTube trailer URL; the featured image is used as its preview.',
            ),
            'verification_status' => array(
                'type' => 'string',
                'default' => 'Unconfirmed',
                'sanitize_callback' => array( __CLASS__, 'sanitize_verification_status' ),
                'description' => 'Editorial verification state.',
            ),
        );

        foreach ( $fields as $key => $args ) {
            register_post_meta(
                self::POST_TYPE,
                $key,
                array_merge(
                    $args,
                    array(
                        'single' => true,
                        'show_in_rest' => true,
                        'auth_callback' => function( $allowed, $meta_key, $post_id ) {
                            return $post_id ? current_user_can( 'edit_post', $post_id ) : current_user_can( 'edit_posts' );
                        },
                    )
                )
            );
        }
    }

    /**
     * Import a YouTube thumbnail into the WordPress Media Library when a news
     * item has a trailer URL but no manually selected featured image.
     */
    public static function maybe_import_thumbnail_after_save( $post_id, $post, $update ) {
        if ( wp_is_post_revision( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
            return;
        }
        self::import_youtube_thumbnail( $post_id );
    }

    public static function maybe_import_thumbnail_after_rest( $post, $request, $creating ) {
        if ( $post instanceof WP_Post ) {
            self::import_youtube_thumbnail( $post->ID );
        }
    }

    private static function import_youtube_thumbnail( $post_id ) {
        if ( get_post_thumbnail_id( $post_id ) ) {
            return;
        }
        $video_url = (string) get_post_meta( $post_id, 'video_url', true );
        if ( '' === $video_url || ! preg_match( '~(?:youtu\\.be/|youtube(?:-nocookie)?\\.com/(?:watch\\?(?:[^#]*&)?v=|embed/|shorts/|live/|v/))([A-Za-z0-9_-]{11})~i', $video_url, $matches ) ) {
            return;
        }
        $video_id = $matches[1];
        // Ask YouTube's oEmbed endpoint for the exact official thumbnail URL.
        // This avoids guessing image URLs and lets YouTube choose the available
        // thumbnail for this video. Only accept YouTube's own image CDN and a
        // path containing this validated video ID.
        $candidates = array();
        $oembed_url = add_query_arg(
            array(
                'url'    => 'https://www.youtube.com/watch?v=' . rawurlencode( $video_id ),
                'format' => 'json',
            ),
            'https://www.youtube.com/oembed'
        );
        $oembed_response = wp_remote_get( $oembed_url, array(
            'timeout'     => 12,
            'redirection' => 2,
            'user-agent'  => 'WordPress/Serenadia',
        ) );
        if ( ! is_wp_error( $oembed_response ) && 200 === (int) wp_remote_retrieve_response_code( $oembed_response ) ) {
            $oembed_data = json_decode( wp_remote_retrieve_body( $oembed_response ), true );
            $thumbnail_url = isset( $oembed_data['thumbnail_url'] ) ? esc_url_raw( $oembed_data['thumbnail_url'] ) : '';
            $thumbnail_host = $thumbnail_url ? strtolower( (string) wp_parse_url( $thumbnail_url, PHP_URL_HOST ) ) : '';
            $thumbnail_path = $thumbnail_url ? (string) wp_parse_url( $thumbnail_url, PHP_URL_PATH ) : '';
            if (
                $thumbnail_url &&
                in_array( $thumbnail_host, array( 'i.ytimg.com', 'img.youtube.com' ), true ) &&
                false !== strpos( $thumbnail_path, '/vi/' . $video_id . '/' )
            ) {
                // Try the exact oEmbed image directly, then through image proxies
                // in case the hosting provider cannot reach YouTube's CDN.
                $candidates[] = $thumbnail_url;
                $candidates[] = 'https://images.weserv.nl/?url=' . rawurlencode( $thumbnail_url );
                $candidates[] = 'https://wsrv.nl/?url=' . rawurlencode( $thumbnail_url );
            }
        }

        // Fallbacks for servers where oEmbed itself is unavailable.
        $qualities = array( 'maxresdefault', 'hqdefault', 'sddefault', 'mqdefault', 'default' );
        foreach ( $qualities as $quality ) {
            $image_url = 'https://i.ytimg.com/vi/' . $video_id . '/' . $quality . '.jpg';
            $candidates[] = $image_url;
            $candidates[] = 'https://images.weserv.nl/?url=' . rawurlencode( $image_url );
            $candidates[] = 'https://wsrv.nl/?url=' . rawurlencode( $image_url );
        }
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        foreach ( $candidates as $candidate ) {
            $response = wp_remote_get( $candidate, array(
                'timeout'     => 15,
                'redirection' => 3,
                'user-agent'  => 'WordPress/Serenadia',
            ) );
            if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
                continue;
            }
            $body = wp_remote_retrieve_body( $response );
            // Do not trust a proxy's Content-Type header: accept only bytes that
            // PHP can identify as a real image, never an HTML error page.
            $image_info = '' !== $body ? @getimagesizefromstring( $body ) : false;
            if ( false === $image_info || empty( $image_info['mime'] ) || ! in_array( $image_info['mime'], array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif' ), true ) ) {
                continue;
            }
            $extension = 'image/png' === $image_info['mime'] ? 'png' : ( 'image/webp' === $image_info['mime'] ? 'webp' : ( 'image/gif' === $image_info['mime'] ? 'gif' : 'jpg' ) );
            $tmp = wp_tempnam( 'serenadia-youtube-' . $video_id . '.' . $extension );
            if ( ! $tmp || false === file_put_contents( $tmp, $body ) ) {
                if ( $tmp && file_exists( $tmp ) ) {
                    @unlink( $tmp );
                }
                continue;
            }
            $file = array(
                'name'     => 'serenadia-youtube-' . $video_id . '.' . $extension,
                'tmp_name' => $tmp,
            );
            $attachment_id = media_handle_sideload( $file, $post_id, 'YouTube video thumbnail' );
            if ( is_wp_error( $attachment_id ) ) {
                if ( file_exists( $tmp ) ) {
                    @unlink( $tmp );
                }
                continue;
            }
            set_post_thumbnail( $post_id, $attachment_id );
            return;
        }
    }

    public static function sanitize_verification_status( $value ) {
        $allowed = array( 'Verified', 'Reported', 'Unconfirmed' );
        return in_array( $value, $allowed, true ) ? $value : 'Unconfirmed';
    }

    public static function add_meta_boxes() {
        add_meta_box(
            'serenadia_news_details',
            __( 'Serenadia Editorial Details', 'serenadia-core' ),
            array( __CLASS__, 'render_meta_box' ),
            self::POST_TYPE,
            'normal',
            'high'
        );
    }

    public static function render_meta_box( $post ) {
        wp_nonce_field( 'serenadia_save_news_meta', 'serenadia_news_nonce' );
        $values = array();
        foreach ( self::META_KEYS as $key ) {
            $values[ $key ] = get_post_meta( $post->ID, $key, true );
        }
        if ( ! $values['verification_status'] ) {
            $values['verification_status'] = 'Unconfirmed';
        }
        ?>
        <style>
            .serenadia-field{margin:0 0 16px}.serenadia-field label{display:block;font-weight:600;margin-bottom:6px}
            .serenadia-field input,.serenadia-field textarea,.serenadia-field select{width:100%;max-width:760px}
            .serenadia-field textarea{min-height:110px}.serenadia-help{color:#646970;font-size:12px}
        </style>
        <p class="description">English title and body are entered in the standard WordPress Title and Editor fields. Both language versions are required before a news item can be published.</p>
        <div class="serenadia-field">
            <label for="serenadia_title_fa">Persian title *</label>
            <input required type="text" id="serenadia_title_fa" name="serenadia_news_meta[title_fa]" value="<?php echo esc_attr( $values['title_fa'] ); ?>">
        </div>
        <div class="serenadia-field">
            <label for="serenadia_content_fa">Persian body *</label>
            <textarea required id="serenadia_content_fa" name="serenadia_news_meta[content_fa]"><?php echo esc_textarea( $values['content_fa'] ); ?></textarea>
        </div>
        <div class="serenadia-field">
            <label for="serenadia_content_source">Content source URL *</label>
            <input type="url" id="serenadia_content_source" name="serenadia_news_meta[content_source]" value="<?php echo esc_attr( $values['content_source'] ); ?>">
        </div>
        <div class="serenadia-field">
            <label for="serenadia_source_account_url">Official studio account (X / Twitter)</label>
            <input type="url" id="serenadia_source_account_url" name="serenadia_news_meta[source_account_url]" value="<?php echo esc_attr( $values['source_account_url'] ); ?>">
        </div>
        <div class="serenadia-field">
            <label for="serenadia_video_url">YouTube trailer URL</label>
            <input type="url" id="serenadia_video_url" name="serenadia_news_meta[video_url]" value="<?php echo esc_attr( $values['video_url'] ); ?>">
        </div>
        <div class="serenadia-field">
            <label for="serenadia_verification_status">Verification status</label>
            <select id="serenadia_verification_status" name="serenadia_news_meta[verification_status]">
                <?php foreach ( array( 'Verified', 'Reported', 'Unconfirmed' ) as $status ) : ?>
                    <option value="<?php echo esc_attr( $status ); ?>" <?php selected( $values['verification_status'], $status ); ?>><?php echo esc_html( $status ); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <p class="description">Set the featured image using the WordPress Featured image panel. Select one category: Anime or Anime Events.</p>
        <?php
    }

    public static function save_editorial_meta( $post_id, $post ) {
        if ( ! isset( $_POST['serenadia_news_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['serenadia_news_nonce'] ) ), 'serenadia_save_news_meta' ) ) {
            return;
        }
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        $input = isset( $_POST['serenadia_news_meta'] ) && is_array( $_POST['serenadia_news_meta'] )
            ? wp_unslash( $_POST['serenadia_news_meta'] )
            : array();

        foreach ( self::META_KEYS as $key ) {
            if ( ! array_key_exists( $key, $input ) ) {
                continue;
            }
            $value = 'verification_status' === $key
                ? self::sanitize_verification_status( sanitize_text_field( $input[ $key ] ) )
                : ( 'content_fa' === $key ? wp_kses_post( $input[ $key ] ) : ( 'title_fa' === $key ? sanitize_text_field( $input[ $key ] ) : esc_url_raw( $input[ $key ] ) ) );
            update_post_meta( $post_id, $key, $value );
        }

        if ( 'publish' === $post->post_status && self::has_missing_required_fields( $post, $input ) ) {
            remove_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_editorial_meta' ), 10 );
            wp_update_post( array( 'ID' => $post_id, 'post_status' => 'draft' ) );
            add_action( 'admin_notices', array( __CLASS__, 'publish_notice' ) );
            set_transient( 'serenadia_publish_blocked_' . get_current_user_id(), 1, 60 );
        }
    }

    private static function has_missing_required_fields( $post, $meta ) {
        $title_fa = isset( $meta['title_fa'] ) ? trim( sanitize_text_field( $meta['title_fa'] ) ) : get_post_meta( $post->ID, 'title_fa', true );
        $content_fa = isset( $meta['content_fa'] ) ? trim( wp_strip_all_tags( $meta['content_fa'] ) ) : trim( wp_strip_all_tags( get_post_meta( $post->ID, 'content_fa', true ) ) );
        $content_source = isset( $meta['content_source'] ) ? trim( esc_url_raw( $meta['content_source'] ) ) : get_post_meta( $post->ID, 'content_source', true );
        return '' === trim( $post->post_title ) || '' === trim( wp_strip_all_tags( $post->post_content ) ) || '' === $title_fa || '' === $content_fa || '' === $content_source;
    }

    public static function guard_admin_publish( $data, $postarr ) {
        if ( self::POST_TYPE !== $data['post_type'] || 'publish' !== $data['post_status'] || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
            return $data;
        }
        $input = isset( $_POST['serenadia_news_meta'] ) && is_array( $_POST['serenadia_news_meta'] )
            ? wp_unslash( $_POST['serenadia_news_meta'] )
            : array();
        $existing_id = isset( $postarr['ID'] ) ? absint( $postarr['ID'] ) : 0;
        $existing = $existing_id ? get_post( $existing_id ) : null;
        $title_fa = isset( $input['title_fa'] ) ? trim( sanitize_text_field( $input['title_fa'] ) ) : ( $existing ? get_post_meta( $existing_id, 'title_fa', true ) : '' );
        $content_fa = isset( $input['content_fa'] ) ? trim( wp_strip_all_tags( $input['content_fa'] ) ) : ( $existing ? trim( wp_strip_all_tags( get_post_meta( $existing_id, 'content_fa', true ) ) ) : '' );
        $source = isset( $input['content_source'] ) ? trim( esc_url_raw( $input['content_source'] ) ) : ( $existing ? get_post_meta( $existing_id, 'content_source', true ) : '' );
        if ( '' === trim( $data['post_title'] ) || '' === trim( wp_strip_all_tags( $data['post_content'] ) ) || '' === $title_fa || '' === $content_fa || '' === $source ) {
            $data['post_status'] = 'draft';
            if ( is_admin() && get_current_user_id() ) {
                set_transient( 'serenadia_publish_blocked_' . get_current_user_id(), 1, 60 );
            }
        }
        return $data;
    }

    public static function validate_rest_publish( $prepared_post, $request ) {
        $status = $request->get_param( 'status' );
        if ( 'publish' !== $status ) {
            return $prepared_post;
        }
        $meta = $request->get_param( 'meta' );
        $meta = is_array( $meta ) ? $meta : array();
        $post_id = isset( $prepared_post->ID ) ? absint( $prepared_post->ID ) : 0;
        $title_fa = isset( $meta['title_fa'] ) ? trim( sanitize_text_field( $meta['title_fa'] ) ) : ( $post_id ? get_post_meta( $post_id, 'title_fa', true ) : '' );
        $content_fa = isset( $meta['content_fa'] ) ? trim( wp_strip_all_tags( $meta['content_fa'] ) ) : ( $post_id ? trim( wp_strip_all_tags( get_post_meta( $post_id, 'content_fa', true ) ) ) : '' );
        $source = isset( $meta['content_source'] ) ? trim( esc_url_raw( $meta['content_source'] ) ) : ( $post_id ? get_post_meta( $post_id, 'content_source', true ) : '' );
        $title = $request->get_param( 'title' );
        $content = $request->get_param( 'content' );
        $title = is_array( $title ) && isset( $title['raw'] ) ? $title['raw'] : $title;
        $content = is_array( $content ) && isset( $content['raw'] ) ? $content['raw'] : $content;
        if ( '' === trim( (string) $title ) || '' === trim( wp_strip_all_tags( (string) $content ) ) || '' === $title_fa || '' === $content_fa || '' === $source ) {
            return new WP_Error( 'serenadia_bilingual_fields_required', __( 'English and Persian titles and bodies, plus the content source, are required before publishing.', 'serenadia-core' ), array( 'status' => 400 ) );
        }
        return $prepared_post;
    }


    public static function register_announcement_routes() {
        register_rest_route( 'serenadia/v1', '/announcements', array(
            array( 'methods' => WP_REST_Server::READABLE, 'callback' => array( __CLASS__, 'get_public_announcements' ), 'permission_callback' => '__return_true' ),
            array( 'methods' => WP_REST_Server::CREATABLE, 'callback' => array( __CLASS__, 'create_public_announcement' ), 'permission_callback' => function() {
                return current_user_can( 'manage_options' ) || current_user_can( 'serenadia_access_editorial' );
            } ),
        ) );
    }
    public static function get_public_announcements() {
        $items = get_posts( array( 'post_type' => 'serenadia_notice', 'post_status' => 'publish', 'numberposts' => 100, 'orderby' => 'date', 'order' => 'DESC' ) );
        return rest_ensure_response( array_map( function( $item ) {
            return array( 'id' => (int) $item->ID, 'title' => $item->post_title, 'title_fa' => get_post_meta( $item->ID, 'title_fa', true ), 'content' => $item->post_content, 'content_fa' => get_post_meta( $item->ID, 'content_fa', true ), 'created_at' => get_post_time( 'c', true, $item ) );
        }, $items ) );
    }
    public static function create_public_announcement( $request ) {
        $title = sanitize_text_field( (string) $request->get_param( 'title' ) );
        $title_fa = sanitize_text_field( (string) $request->get_param( 'title_fa' ) );
        $content = trim( wp_kses_post( (string) $request->get_param( 'content' ) ) );
        $content_fa = trim( wp_kses_post( (string) $request->get_param( 'content_fa' ) ) );
        if ( '' === $title || '' === $title_fa || '' === trim( wp_strip_all_tags( $content ) ) || '' === trim( wp_strip_all_tags( $content_fa ) ) ) {
            return new WP_Error( 'serenadia_announcement_fields_required', __( 'Both announcement titles and both announcement texts are required.', 'serenadia-core' ), array( 'status' => 400 ) );
        }
        $id = wp_insert_post( array( 'post_type' => 'serenadia_notice', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $content, 'post_author' => get_current_user_id() ), true );
        if ( is_wp_error( $id ) ) return $id;
        update_post_meta( $id, 'title_fa', $title_fa );
        update_post_meta( $id, 'content_fa', $content_fa );
        return rest_ensure_response( array( 'id' => (int) $id, 'title' => $title, 'title_fa' => $title_fa, 'content' => $content, 'content_fa' => $content_fa, 'created_at' => get_post_time( 'c', true, $id ) ) );
    }

    /**
     * Public readers may submit comments; comments remain pending until an editor approves them.
     */
    public static function register_comment_routes() {
        register_rest_route(
            'serenadia/v1',
            '/comments',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( __CLASS__, 'get_public_comments' ),
                    'permission_callback' => '__return_true',
                    'args'                => array(
                        'post_id' => array( 'required' => true, 'sanitize_callback' => 'absint' ),
                    ),
                ),
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( __CLASS__, 'submit_public_comment' ),
                    'permission_callback' => '__return_true',
                ),
            )
        );
    }

    public static function get_public_comments( $request ) {
        $post_id = absint( $request->get_param( 'post_id' ) );
        $post = get_post( $post_id );
        if ( ! $post || self::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
            return new WP_Error( 'serenadia_comment_post_not_found', __( 'This news item is not available for comments.', 'serenadia-core' ), array( 'status' => 404 ) );
        }
        $comments = get_comments( array(
            'post_id' => $post_id,
            'status'  => 'approve',
            'type'    => 'serenadia',
            'orderby' => 'comment_date_gmt',
            'order'   => 'ASC',
            'number'  => 100,
        ) );
        return rest_ensure_response( array_map( function( $comment ) {
            return array(
                'id'   => (string) $comment->comment_ID,
                'post' => (string) $comment->comment_post_ID,
                'user' => $comment->comment_author,
                'text' => $comment->comment_content,
                'date' => get_date_from_gmt( $comment->comment_date_gmt, 'M j, Y · H:i' ),
            );
        }, $comments ) );
    }

    public static function submit_public_comment( $request ) {
        $post_id = absint( $request->get_param( 'post_id' ) );
        $post = get_post( $post_id );
        if ( ! $post || self::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
            return new WP_Error( 'serenadia_comment_post_not_found', __( 'This news item is not available for comments.', 'serenadia-core' ), array( 'status' => 404 ) );
        }

        $author = sanitize_text_field( (string) $request->get_param( 'author' ) );
        $content = trim( wp_kses( (string) $request->get_param( 'content' ), array() ) );
        if ( function_exists( 'mb_substr' ) ) {
            $author = mb_substr( $author, 0, 60 );
        } else {
            $author = substr( $author, 0, 60 );
        }
        if ( '' === $author || strlen( $author ) < 2 || '' === $content || strlen( $content ) < 2 || strlen( $content ) > 4000 ) {
            return new WP_Error( 'serenadia_comment_invalid', __( 'Please enter a name and a comment between 2 and 1,000 characters.', 'serenadia-core' ), array( 'status' => 400 ) );
        }
        if ( preg_match( '/(.)\\1{9,}/u', $content ) ) {
            return new WP_Error( 'serenadia_comment_invalid', __( 'Please revise your comment before submitting.', 'serenadia-core' ), array( 'status' => 400 ) );
        }

        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
        $rate_key = 'serenadia_comment_rate_' . hash( 'sha256', $ip . '|' . $post_id );
        if ( get_transient( $rate_key ) ) {
            return new WP_Error( 'serenadia_comment_rate_limited', __( 'Please wait a moment before submitting another comment.', 'serenadia-core' ), array( 'status' => 429 ) );
        }

        $comment_id = wp_insert_comment( array(
            'comment_post_ID'      => $post_id,
            'comment_author'       => $author,
            'comment_author_email' => '',
            'comment_content'      => $content,
            'comment_type'         => 'serenadia',
            'comment_approved'     => 0,
            'user_id'              => get_current_user_id(),
        ) );
        if ( ! $comment_id ) {
            return new WP_Error( 'serenadia_comment_save_failed', __( 'Your comment could not be saved. Please try again.', 'serenadia-core' ), array( 'status' => 500 ) );
        }
        set_transient( $rate_key, 1, 20 );
        return new WP_REST_Response( array(
            'id'      => (string) $comment_id,
            'status'  => 'pending',
            'message' => __( 'Your comment was submitted and is waiting for editorial review.', 'serenadia-core' ),
        ), 201 );
    }

    public static function publish_notice() {
        $key = 'serenadia_publish_blocked_' . get_current_user_id();
        if ( get_transient( $key ) ) {
            delete_transient( $key );
            echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'This news item was saved as a draft. Complete both English and Persian titles and bodies, and add the content source before publishing.', 'serenadia-core' ) . '</p></div>';
        }
    }
}

Serenadia_Core::init();
