<?php
/**
 * Plugin Name: Serenadia Core
 * Description: Core editorial content model for Serenadia: bilingual news, categories, sources and verification.
 * Version: 0.2.11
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
        add_action( 'admin_menu', array( __CLASS__, 'register_site_settings_page' ) );
        add_action( 'admin_init', array( __CLASS__, 'register_site_settings' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_settings_media' ) );
        add_filter( 'upload_mimes', array( __CLASS__, 'allow_android_apk_upload' ) );
        add_action( 'init', array( __CLASS__, 'register_content_model' ) );
        add_action( 'init', array( __CLASS__, 'register_meta' ) );
        add_action( 'rest_api_init', array( __CLASS__, 'register_comment_routes' ) );
        add_action( 'rest_api_init', array( __CLASS__, 'register_announcement_routes' ) );
        add_action( 'rest_api_init', array( __CLASS__, 'register_author_rest_field' ) );
        // The editorial fields are classic PHP meta boxes. Keep this CPT on
        // the classic editor so their form values and nonce are submitted
        // together with Save Draft / Publish. The REST API remains enabled
        // for the Serenadia front end.
        add_filter( 'use_block_editor_for_post_type', array( __CLASS__, 'use_classic_editor_for_news' ), 100, 2 );
        add_filter( 'use_block_editor_for_post', array( __CLASS__, 'use_classic_editor_for_news_post' ), 100, 2 );
        add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
        add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_editorial_meta' ), 10, 2 );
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

    /** Expose the public-facing author identity and Serenadia profile image on news REST responses. */
    public static function register_author_rest_field() {
        register_rest_field( self::POST_TYPE, 'serenadia_author', array(
            'get_callback' => function( $post_data ) {
                $post_id = isset( $post_data['id'] ) ? absint( $post_data['id'] ) : 0;
                $post = $post_id ? get_post( $post_id ) : null;
                if ( ! $post ) return array( 'name' => 'Serenadia Editorial', 'avatar_url' => '' );
                $user = get_userdata( (int) $post->post_author );
                if ( ! $user ) return array( 'name' => 'Serenadia Editorial', 'avatar_url' => '' );

                $is_team = user_can( $user, 'manage_options' ) || user_can( $user, 'serenadia_access_editorial' );
                $attachment_id = $is_team ? (int) get_user_meta( $user->ID, 'serenadia_avatar_attachment_id', true ) : 0;
                $avatar_url = $attachment_id ? wp_get_attachment_image_url( $attachment_id, 'thumbnail' ) : false;

                if ( ! $avatar_url ) {
                    $avatar_key = sanitize_key( (string) get_user_meta( $user->ID, 'serenadia_avatar_key', true ) );
                    if ( ! in_array( $avatar_key, array( 'cat', 'fox', 'panda', 'bunny' ), true ) ) $avatar_key = 'cat';
                    $avatar_url = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/avatars/' . $avatar_key . '.svg';
                }

                return array(
                    'name' => sanitize_text_field( $user->display_name ),
                    'avatar_url' => esc_url_raw( $avatar_url ),
                );
            },
            'schema' => array(
                'description' => 'Public Serenadia post author display name and profile avatar.',
                'type' => 'object',
                'context' => array( 'view', 'embed' ),
                'readonly' => true,
                'properties' => array(
                    'name' => array( 'type' => 'string' ),
                    'avatar_url' => array( 'type' => 'string', 'format' => 'uri' ),
                ),
            ),
        ) );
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

    /** Add an administrator-only settings page for public contact links and legal copy. */
    public static function register_site_settings_page() {
        add_options_page( __( 'Serenadia Settings', 'serenadia-core' ), __( 'Serenadia Settings', 'serenadia-core' ), 'manage_options', 'serenadia-site-settings', array( __CLASS__, 'render_site_settings_page' ) );
    }

    public static function register_site_settings() {
        register_setting( 'serenadia_site_settings', 'serenadia_site_settings', array( __CLASS__, 'sanitize_site_settings' ) );
    }

    public static function enqueue_settings_media( $hook ) {
        if ( 'settings_page_serenadia-site-settings' === $hook && current_user_can( 'manage_options' ) ) {
            wp_enqueue_media();
        }
    }

    public static function allow_android_apk_upload( $mimes ) {
        if ( current_user_can( 'manage_options' ) ) {
            $mimes['apk'] = 'application/vnd.android.package-archive';
        }
        return $mimes;
    }

    public static function sanitize_site_settings( $input ) {
        $input = is_array( $input ) ? $input : array();
        $fields = array(
            'about_title_en', 'about_title_fa', 'about_content_en', 'about_content_fa',
            'installation_title_en', 'installation_title_fa', 'installation_content_en', 'installation_content_fa',
            'contact_title_en', 'contact_title_fa', 'contact_content_en', 'contact_content_fa',
        );
        $clean = array();
        foreach ( $fields as $field ) {
            $clean[ $field ] = isset( $input[ $field ] ) ? ( false !== strpos( $field, '_title_' ) ? sanitize_text_field( $input[ $field ] ) : sanitize_textarea_field( $input[ $field ] ) ) : '';
        }
        return array_merge( $clean, array(
            'x_url' => isset( $input['x_url'] ) ? esc_url_raw( trim( $input['x_url'] ) ) : '',
            'youtube_url' => isset( $input['youtube_url'] ) ? esc_url_raw( trim( $input['youtube_url'] ) ) : '',
            'contact_email' => isset( $input['contact_email'] ) ? sanitize_email( trim( $input['contact_email'] ) ) : '',
            'copyright_text' => isset( $input['copyright_text'] ) ? sanitize_textarea_field( $input['copyright_text'] ) : '',
            'android_apk_id' => self::sanitize_android_apk_id( isset( $input['android_apk_id'] ) ? $input['android_apk_id'] : 0 ),
        ) );
    }

    private static function sanitize_android_apk_id( $attachment_id ) {
        $attachment_id = absint( $attachment_id );
        if ( ! $attachment_id || 'attachment' !== get_post_type( $attachment_id ) ) {
            return 0;
        }
        $file = get_attached_file( $attachment_id );
        $type = wp_check_filetype( $file );
        if ( empty( $file ) || ! is_file( $file ) || 'apk' !== strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ) ) {
            return 0;
        }
        return $attachment_id;
    }

    public static function render_site_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to manage Serenadia settings.', 'serenadia-core' ) );
        }
        $settings = get_option( 'serenadia_site_settings', array() );
        $settings = wp_parse_args( is_array( $settings ) ? $settings : array(), array(
            'x_url' => '', 'youtube_url' => '', 'contact_email' => '',
            'copyright_text' => 'هرگونه استفاده از مطالب وب‌سایت با کسب اجازه مجاز است. کلیه حقوق این وب‌سایت متعلق به سرنادیا است.',
            'android_apk_id' => 0,
            'about_title_en' => 'About Serenadia', 'about_title_fa' => 'درباره سرنادیا',
            'about_content_en' => "Serenadia is an independent platform for concise news and announcements from the anime industry.\n\nOur goal is to make the latest updates easier to follow through a clean reading experience and bilingual Persian and English content.\n\nEach news post includes its source and an editorial verification status, so readers can understand where the information comes from.",
            'about_content_fa' => "سرنادیا یک پلتفرم مستقل برای انتشار خبرها و اطلاعیه‌های کوتاه از صنعت انیمه است.\n\nهدف ما این است که دنبال‌کردن تازه‌ترین خبرها را با تجربه‌ای ساده و خوانا و محتوای فارسی و انگلیسی آسان‌تر کنیم.\n\nهر خبر همراه با منبع و وضعیت بررسی تحریریه منتشر می‌شود تا خوانندگان بتوانند منشأ اطلاعات را بهتر بشناسند.",
            'installation_title_en' => 'Installation Guide', 'installation_title_fa' => 'راهنمای نصب',
            'installation_content_en' => "Android\nThe Android app is designed for Android 8.0 and later. The updated APK will be published here after the staging version has been tested and approved.\n\niPhone and iPad\nYou can add Serenadia to your Home Screen as a web app using Safari.\n1. Open the Serenadia website in Safari.\n2. Tap the Share button.\n3. Choose “Add to Home Screen”, then tap “Add”.\n\nWindows\nYou can install Serenadia as a web app in Microsoft Edge or Google Chrome.\n1. Open Serenadia in Edge or Chrome.\n2. Select the Install icon in the address bar, or choose the install option from the browser menu.\n3. Confirm by selecting Install.",
            'installation_content_fa' => "اندروید\nاپلیکیشن اندروید سرنادیا برای Android 8.0 و نسخه‌های جدیدتر طراحی شده است. فایل APK پس از آزمایش و تأیید نسخه آزمایشی در همین بخش منتشر می‌شود.\n\nآیفون و آیپد\nمی‌توانید سرنادیا را با مرورگر Safari به‌صورت وب‌اپلیکیشن به صفحه اصلی اضافه کنید.\n۱. وب‌سایت سرنادیا را در Safari باز کنید.\n۲. روی دکمه Share بزنید.\n۳. گزینه Add to Home Screen و سپس Add را انتخاب کنید.\n\nویندوز\nمی‌توانید سرنادیا را در مرورگرهای Microsoft Edge یا Google Chrome نصب کنید.\n۱. وب‌سایت سرنادیا را در Edge یا Chrome باز کنید.\n۲. آیکون Install در نوار نشانی یا گزینه نصب در منوی مرورگر را انتخاب کنید.\n۳. نصب را تأیید کنید.",
            'contact_title_en' => 'Contact Us', 'contact_title_fa' => 'تماس با ما',
            'contact_content_en' => 'For questions, feedback or collaboration enquiries, you can reach the Serenadia team using the contact details below.',
            'contact_content_fa' => 'برای طرح پرسش، ارسال بازخورد یا پیشنهاد همکاری می‌توانید از راه‌های ارتباطی زیر با تیم سرنادیا در تماس باشید.',
        ) );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Serenadia Settings', 'serenadia-core' ); ?></h1>
            <p><?php esc_html_e( 'Manage the social links, contact email and legal text displayed on the Serenadia About & Contact page.', 'serenadia-core' ); ?></p>
            <form method="post" action="options.php">
                <?php settings_fields( 'serenadia_site_settings' ); ?>
                <table class="form-table" role="presentation">
                    <tr><th scope="row"><label for="serenadia_x_url"><?php esc_html_e( 'X profile URL', 'serenadia-core' ); ?></label></th><td><input class="regular-text" type="url" id="serenadia_x_url" name="serenadia_site_settings[x_url]" value="<?php echo esc_attr( $settings['x_url'] ); ?>" placeholder="https://x.com/your-account"></td></tr>
                    <tr><th scope="row"><label for="serenadia_youtube_url"><?php esc_html_e( 'YouTube channel URL', 'serenadia-core' ); ?></label></th><td><input class="regular-text" type="url" id="serenadia_youtube_url" name="serenadia_site_settings[youtube_url]" value="<?php echo esc_attr( $settings['youtube_url'] ); ?>" placeholder="https://youtube.com/@your-channel"></td></tr>
                    <tr><th scope="row"><label for="serenadia_contact_email"><?php esc_html_e( 'Contact email', 'serenadia-core' ); ?></label></th><td><input class="regular-text" type="email" id="serenadia_contact_email" name="serenadia_site_settings[contact_email]" value="<?php echo esc_attr( $settings['contact_email'] ); ?>" placeholder="hello@example.com"></td></tr>
                    <tr><th scope="row"><label for="serenadia_copyright_text"><?php esc_html_e( 'Copyright text', 'serenadia-core' ); ?></label></th><td><textarea class="large-text" rows="3" id="serenadia_copyright_text" name="serenadia_site_settings[copyright_text]"><?php echo esc_textarea( $settings['copyright_text'] ); ?></textarea></td></tr>
                    <tr><th scope="row"><label for="serenadia_android_apk_id"><?php esc_html_e( 'Android APK file', 'serenadia-core' ); ?></label></th><td><input type="hidden" id="serenadia_android_apk_id" name="serenadia_site_settings[android_apk_id]" value="<?php echo esc_attr( absint( $settings['android_apk_id'] ) ); ?>"><button type="button" class="button" id="serenadia-select-apk"><?php esc_html_e( 'Choose APK file', 'serenadia-core' ); ?></button> <button type="button" class="button" id="serenadia-remove-apk" <?php disabled( empty( $settings['android_apk_id'] ) ); ?>><?php esc_html_e( 'Remove', 'serenadia-core' ); ?></button><p class="description" id="serenadia-apk-name"><?php echo ! empty( $settings['android_apk_id'] ) ? esc_html( basename( get_attached_file( absint( $settings['android_apk_id'] ) ) ) ) : esc_html__( 'No APK selected. The Android download button will stay hidden.', 'serenadia-core' ); ?></p><p class="description"><?php esc_html_e( 'Upload an .apk file here. It will be stored in the WordPress Media Library and linked from the Android installation card.', 'serenadia-core' ); ?></p></td></tr>
                    <tr><th colspan="2"><h2><?php esc_html_e( 'Hamburger menu pages — editable Persian and English content', 'serenadia-core' ); ?></h2></th></tr>
                    <?php
                    $page_fields = array(
                        'about' => array( 'About Serenadia', 'درباره سرنادیا' ),
                        'installation' => array( 'Installation Guide', 'راهنمای نصب' ),
                        'contact' => array( 'Contact Us', 'تماس با ما' ),
                    );
                    foreach ( $page_fields as $prefix => $labels ) :
                    ?>
                    <tr><th colspan="2"><h3><?php echo esc_html( $labels[0] . ' / ' . $labels[1] ); ?></h3></th></tr>
                    <tr><th scope="row"><label for="serenadia_<?php echo esc_attr( $prefix ); ?>_title_en"><?php esc_html_e( 'English title', 'serenadia-core' ); ?></label></th><td><input class="regular-text" type="text" id="serenadia_<?php echo esc_attr( $prefix ); ?>_title_en" name="serenadia_site_settings[<?php echo esc_attr( $prefix ); ?>_title_en]" value="<?php echo esc_attr( $settings[ $prefix . '_title_en' ] ); ?>"></td></tr>
                    <tr><th scope="row"><label for="serenadia_<?php echo esc_attr( $prefix ); ?>_title_fa"><?php esc_html_e( 'Persian title', 'serenadia-core' ); ?></label></th><td><input class="regular-text" type="text" id="serenadia_<?php echo esc_attr( $prefix ); ?>_title_fa" name="serenadia_site_settings[<?php echo esc_attr( $prefix ); ?>_title_fa]" value="<?php echo esc_attr( $settings[ $prefix . '_title_fa' ] ); ?>"></td></tr>
                    <tr><th scope="row"><label for="serenadia_<?php echo esc_attr( $prefix ); ?>_content_en"><?php esc_html_e( 'English content', 'serenadia-core' ); ?></label></th><td><textarea class="large-text" rows="8" id="serenadia_<?php echo esc_attr( $prefix ); ?>_content_en" name="serenadia_site_settings[<?php echo esc_attr( $prefix ); ?>_content_en]"><?php echo esc_textarea( $settings[ $prefix . '_content_en' ] ); ?></textarea></td></tr>
                    <tr><th scope="row"><label for="serenadia_<?php echo esc_attr( $prefix ); ?>_content_fa"><?php esc_html_e( 'Persian content', 'serenadia-core' ); ?></label></th><td><textarea class="large-text" rows="8" id="serenadia_<?php echo esc_attr( $prefix ); ?>_content_fa" name="serenadia_site_settings[<?php echo esc_attr( $prefix ); ?>_content_fa]"><?php echo esc_textarea( $settings[ $prefix . '_content_fa' ] ); ?></textarea></td></tr>
                    <?php endforeach; ?>

                </table>
                <?php submit_button( __( 'Save Serenadia Settings', 'serenadia-core' ) ); ?>
            </form>
            <script>
            jQuery(function($){
                var frame;
                $('#serenadia-select-apk').on('click',function(e){
                    e.preventDefault();
                    if(frame){frame.open();return;}
                    frame=wp.media({title:'<?php echo esc_js( __( 'Select Android APK', 'serenadia-core' ) ); ?>',button:{text:'<?php echo esc_js( __( 'Use this APK', 'serenadia-core' ) ); ?>'},multiple:false});
                    frame.on('select',function(){
                        var file=frame.state().get('selection').first().toJSON();
                        if(!file||!file.id){window.alert('<?php echo esc_js( __( 'Please select a media library file.', 'serenadia-core' ) ); ?>');return;}
                        // Do not validate the extension against file.url here: WordPress may
                        // rewrite attachment URLs. The settings sanitizer validates the
                        // actual attached file path and requires the .apk extension.
                        $('#serenadia_android_apk_id').val(file.id);
                        $('#serenadia-apk-name').text(file.filename||file.title||file.url.split('/').pop());
                        $('#serenadia-remove-apk').prop('disabled',false);
                    });
                    frame.open();
                });
                $('#serenadia-remove-apk').on('click',function(){
                    $('#serenadia_android_apk_id').val('0');
                    $('#serenadia-apk-name').text('<?php echo esc_js( __( 'No APK selected. The Android download button will stay hidden.', 'serenadia-core' ) ); ?>');
                    $(this).prop('disabled',true);
                });
            });
            </script>
        </div>
        <?php
    }

}

Serenadia_Core::init();

// Member authentication, likes, comments, reports and persistent notifications.
require_once __DIR__ . '/serenadia-community.php';


/**
 * Front-end editorial management API. WordPress remains the canonical store
 * for every news item and its publication/trash lifecycle.
 */
final class Serenadia_Editorial_Manager {
    /**
     * Featured images detached from a Serenadia news item during permanent deletion.
     *
     * @var array<int,int>
     */
    private static $pending_media_by_post = array();
    private static $pending_thumbnail_updates = array();
    private static $pending_rest_thumbnail_by_post = array();

    public static function init() {
        add_action( 'rest_api_init', array( __CLASS__, 'routes' ), 30 );
        // Keep the WordPress Media Library in sync when an editorial image is
        // removed or replaced in Serenadia. Only delete an attachment after
        // checking that it is not referenced anywhere else on this site.
        add_action( 'deleted_post_meta', array( __CLASS__, 'cleanup_removed_thumbnail' ), 10, 4 );
        add_filter( 'update_post_metadata', array( __CLASS__, 'remember_previous_thumbnail' ), 10, 5 );
        // Run cleanup after the REST controller has fully applied featured_media.
        add_filter( 'rest_pre_insert_' . Serenadia_Core::POST_TYPE, array( __CLASS__, 'remember_rest_thumbnail' ), 10, 2 );
        add_action( 'rest_after_insert_' . Serenadia_Core::POST_TYPE, array( __CLASS__, 'cleanup_rest_thumbnail' ), 10, 3 );
        // WordPress's updated_post_meta action supplies four arguments; capture
        // the previous thumbnail value in the pre-update filter instead.
        add_action( 'updated_post_meta', array( __CLASS__, 'cleanup_replaced_thumbnail' ), 10, 4 );
        add_action( 'before_delete_post', array( __CLASS__, 'remember_post_thumbnail' ), 10, 2 );
        add_action( 'deleted_post', array( __CLASS__, 'cleanup_deleted_post_thumbnail' ), 10, 2 );
    }

    public static function allowed() {
        return is_user_logged_in() && ( current_user_can( 'manage_options' ) || current_user_can( 'serenadia_access_editorial' ) );
    }

    private static function error( $code, $message, $status = 400 ) {
        return new WP_Error( $code, $message, array( 'status' => $status ) );
    }

    public static function routes() {
        register_rest_route( 'serenadia/v1', '/editorial/media', array(
            'methods' => 'GET',
            'callback' => array( __CLASS__, 'list_media' ),
            'permission_callback' => array( __CLASS__, 'can_manage_media' ),
            'args' => array(
                'scope' => array( 'default' => 'unused', 'sanitize_callback' => 'sanitize_key' ),
                'page' => array( 'default' => 1, 'sanitize_callback' => 'absint' ),
            ),
        ) );
        register_rest_route( 'serenadia/v1', '/editorial/media/(?P<id>\\d+)', array(
            'methods' => 'DELETE',
            'callback' => array( __CLASS__, 'delete_media' ),
            'permission_callback' => array( __CLASS__, 'can_manage_media' ),
        ) );
        register_rest_route( 'serenadia/v1', '/editorial/news', array(
            'methods' => 'GET',
            'callback' => array( __CLASS__, 'list_news' ),
            'permission_callback' => array( __CLASS__, 'allowed' ),
            'args' => array( 'status' => array( 'default' => 'any', 'sanitize_callback' => 'sanitize_key' ) ),
        ) );
        register_rest_route( 'serenadia/v1', '/editorial/news/(?P<id>\\d+)/status', array(
            'methods' => 'POST', 'callback' => array( __CLASS__, 'change_status' ),
            'permission_callback' => array( __CLASS__, 'can_edit_item' ),
        ) );
        register_rest_route( 'serenadia/v1', '/editorial/news/(?P<id>\\d+)/trash', array(
            'methods' => 'POST', 'callback' => array( __CLASS__, 'trash_item' ),
            'permission_callback' => array( __CLASS__, 'can_delete_item' ),
        ) );
        register_rest_route( 'serenadia/v1', '/editorial/news/(?P<id>\\d+)/restore', array(
            'methods' => 'POST', 'callback' => array( __CLASS__, 'restore_item' ),
            'permission_callback' => array( __CLASS__, 'can_delete_item' ),
        ) );
        register_rest_route( 'serenadia/v1', '/editorial/news/(?P<id>\\d+)/force-delete', array(
            'methods' => 'DELETE', 'callback' => array( __CLASS__, 'force_delete_item' ),
            'permission_callback' => array( __CLASS__, 'can_delete_item' ),
        ) );
        register_rest_route( 'serenadia/v1', '/editorial/news/(?P<id>\\d+)/featured-image', array(
            'methods' => 'DELETE', 'callback' => array( __CLASS__, 'clear_featured_image' ),
            'permission_callback' => array( __CLASS__, 'can_edit_item' ),
        ) );
    }

    /**
     * Media cleanup is restricted to administrators because deletion is permanent.
     */
    public static function can_manage_media() {
        return is_user_logged_in() && current_user_can( 'manage_options' );
    }

    /**
     * Conservatively detect references to an image anywhere in WordPress.
     * False positives keep a file safe; they never cause a used image to be deleted.
     */
    private static function media_usage_reasons( $attachment_id, $ignored_parent = 0 ) {
        global $wpdb;
        $attachment = get_post( absint( $attachment_id ) );
        if ( ! $attachment || 'attachment' !== $attachment->post_type ) return array( 'Attachment not found' );
        $reasons = array();
        $thumbnail = $wpdb->get_var( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value = %s AND post_id <> %d LIMIT 1",
            (string) $attachment_id,
            (int) ( $ignored_parent ? $ignored_parent : $attachment_id )
        ) );
        if ( $thumbnail ) $reasons[] = 'Used as a featured image';
        $post_meta_attachment_reference = $wpdb->get_var( $wpdb->prepare(
            "SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id <> %d AND meta_key <> '_thumbnail_id' AND meta_value = %s LIMIT 1",
            (int) $attachment_id,
            (string) $attachment_id
        ) );
        if ( $post_meta_attachment_reference ) $reasons[] = 'Referenced by a custom field';
        $user_attachment_reference = $wpdb->get_var( $wpdb->prepare(
            "SELECT umeta_id FROM {$wpdb->usermeta} WHERE meta_value = %s LIMIT 1",
            (string) $attachment_id
        ) );
        if ( $user_attachment_reference ) $reasons[] = 'Referenced by a user profile';

        $url = wp_get_attachment_url( $attachment_id );
        $file = get_attached_file( $attachment_id );
        $basename = $file ? wp_basename( $file ) : '';
        $path = $url ? wp_parse_url( $url, PHP_URL_PATH ) : '';
        $stem = $basename ? pathinfo( $basename, PATHINFO_FILENAME ) : '';
        $needles = array_filter( array_unique( array( $basename, $path, $stem, 'wp-image-' . (int) $attachment_id ) ) );
        foreach ( $needles as $needle ) {
            $like = '%' . $wpdb->esc_like( $needle ) . '%';
            $content = $wpdb->get_var( $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE ID <> %d AND post_content LIKE %s LIMIT 1",
                (int) $attachment_id,
                $like
            ) );
            if ( $content ) { $reasons[] = 'Referenced in page or post content'; break; }
            $meta = $wpdb->get_var( $wpdb->prepare(
                "SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id <> %d AND meta_value LIKE %s LIMIT 1",
                (int) $attachment_id,
                $like
            ) );
            if ( $meta ) { $reasons[] = 'Referenced in custom fields'; break; }
            $option = $wpdb->get_var( $wpdb->prepare(
                "SELECT option_id FROM {$wpdb->options} WHERE option_value LIKE %s LIMIT 1",
                $like
            ) );
            if ( $option ) { $reasons[] = 'Referenced in site settings'; break; }
            $user_meta = $wpdb->get_var( $wpdb->prepare(
                "SELECT umeta_id FROM {$wpdb->usermeta} WHERE meta_value LIKE %s LIMIT 1",
                $like
            ) );
            if ( $user_meta ) { $reasons[] = 'Referenced in user data'; break; }
        }
        return array_values( array_unique( $reasons ) );
    }

    /**
     * List images with conservative usage detection for the in-site media manager.
     */
    public static function list_media( $request ) {
        $scope = sanitize_key( (string) $request->get_param( 'scope' ) );
        if ( ! in_array( $scope, array( 'unused', 'all' ), true ) ) $scope = 'unused';
        $offset = absint( $request->get_param( 'offset' ) );
        $per_page = 30;
        $batch_size = 60;
        $items = array();
        $has_more = false;
        do {
            $batch_offset = $offset;
            $batch_limit = 'all' === $scope ? $per_page : $batch_size;
            $attachments = get_posts( array(
                'post_type' => 'attachment',
                'post_status' => 'inherit',
                'post_mime_type' => 'image',
                'numberposts' => $batch_limit,
                'offset' => $batch_offset,
                'orderby' => 'date',
                'order' => 'DESC',
            ) );
            $consumed = 0;
            foreach ( $attachments as $attachment ) {
                $consumed++;
                $reasons = self::media_usage_reasons( $attachment->ID );
                $used = ! empty( $reasons );
                if ( 'unused' === $scope && $used ) continue;
                $file = get_attached_file( $attachment->ID );
                $items[] = array(
                    'id' => (int) $attachment->ID,
                    'title' => get_the_title( $attachment ),
                    'url' => wp_get_attachment_image_url( $attachment->ID, 'medium' ) ?: wp_get_attachment_url( $attachment->ID ),
                    'filename' => $file ? wp_basename( $file ) : '',
                    'date' => get_post_time( 'c', true, $attachment ),
                    'used' => $used,
                    'usage' => $reasons,
                );
                if ( count( $items ) >= $per_page ) break;
            }
            $offset = $batch_offset + $consumed;
            $has_more = $consumed < count( $attachments ) || count( $attachments ) === $batch_limit;
            if ( 'all' === $scope || ! $has_more || count( $items ) >= $per_page ) break;
        } while ( true );
        return rest_ensure_response( array(
            'items' => $items,
            'offset' => $offset,
            'per_page' => $per_page,
            'has_more' => $has_more,
            'scope' => $scope,
        ) );
    }

    /**
     * Delete an image only after repeating the usage check on the server.
     */
    public static function delete_media( $request ) {
        $attachment_id = absint( $request['id'] );
        $attachment = get_post( $attachment_id );
        if ( ! $attachment || 'attachment' !== $attachment->post_type || 0 !== strpos( (string) $attachment->post_mime_type, 'image/' ) ) {
            return self::error( 'serenadia_media_not_found', 'Image attachment not found.', 404 );
        }
        $reasons = self::media_usage_reasons( $attachment_id );
        if ( ! empty( $reasons ) ) {
            return new WP_Error( 'serenadia_media_in_use', 'This image is still referenced and cannot be deleted safely.', array( 'status' => 409, 'usage' => $reasons ) );
        }
        $deleted = wp_delete_attachment( $attachment_id, true );
        if ( ! $deleted || get_post( $attachment_id ) ) return self::error( 'serenadia_media_delete_failed', 'The image could not be deleted from the WordPress Media Library.', 500 );
        return rest_ensure_response( array( 'deleted' => true, 'id' => $attachment_id, 'attachment_removed' => true ) );
    }

    private static function item( $request ) {
        $post = get_post( absint( $request['id'] ) );
        if ( ! $post || 'serenadia_news' !== $post->post_type ) return self::error( 'serenadia_news_not_found', 'News item not found.', 404 );
        return $post;
    }

    public static function can_edit_item( $request ) {
        if ( ! self::allowed() ) return false;
        $post = self::item( $request );
        return ! is_wp_error( $post ) && current_user_can( 'edit_post', $post->ID );
    }

    public static function can_delete_item( $request ) {
        if ( ! self::allowed() ) return false;
        $post = self::item( $request );
        return ! is_wp_error( $post ) && current_user_can( 'delete_post', $post->ID );
    }

    public static function list_news( $request ) {
        $status = sanitize_key( (string) $request->get_param( 'status' ) );
        $allowed_statuses = array( 'any', 'publish', 'draft', 'pending', 'private', 'trash' );
        if ( ! in_array( $status, $allowed_statuses, true ) ) return self::error( 'serenadia_status_invalid', 'Unsupported publication status.' );
        $query_status = 'any' === $status ? array( 'publish', 'draft', 'pending', 'private', 'future' ) : $status;
        $items = get_posts( array(
            'post_type' => 'serenadia_news', 'post_status' => $query_status,
            'numberposts' => 200, 'orderby' => 'modified', 'order' => 'DESC',
            'suppress_filters' => false,
        ) );
        return rest_ensure_response( array_map( array( __CLASS__, 'serialize_item' ), $items ) );
    }

    private static function serialize_item( $post ) {
        $terms = wp_get_object_terms( $post->ID, 'serenadia_news_category', array( 'fields' => 'names' ) );
        $image = get_the_post_thumbnail_url( $post->ID, 'full' );
        return array(
            'id' => (int) $post->ID, 'status' => $post->post_status,
            'title' => get_the_title( $post ), 'title_fa' => (string) get_post_meta( $post->ID, 'title_fa', true ),
            'content' => (string) $post->post_content, 'content_fa' => (string) get_post_meta( $post->ID, 'content_fa', true ),
            'source' => (string) get_post_meta( $post->ID, 'content_source', true ),
            'source_account_url' => (string) get_post_meta( $post->ID, 'source_account_url', true ),
            'video_url' => (string) get_post_meta( $post->ID, 'video_url', true ),
            'verification_status' => (string) get_post_meta( $post->ID, 'verification_status', true ),
            'category' => ! is_wp_error( $terms ) && ! empty( $terms ) ? $terms[0] : '',
            'image' => $image ? $image : '',
            'date' => get_post_time( 'c', true, $post ), 'modified' => get_post_modified_time( 'c', true, $post ),
        );
    }

    public static function change_status( $request ) {
        $post = self::item( $request );
        if ( is_wp_error( $post ) ) return $post;
        $status = sanitize_key( (string) $request->get_param( 'status' ) );
        if ( ! in_array( $status, array( 'publish', 'draft', 'pending', 'private' ), true ) ) return self::error( 'serenadia_status_invalid', 'Unsupported publication status.' );
        if ( 'publish' === $status ) {
            $title_fa = get_post_meta( $post->ID, 'title_fa', true );
            $content_fa = get_post_meta( $post->ID, 'content_fa', true );
            $source = get_post_meta( $post->ID, 'content_source', true );
            if ( '' === trim( $title_fa ) || '' === trim( $content_fa ) || '' === trim( $source ) || '' === trim( $post->post_title ) || '' === trim( $post->post_content ) ) {
                return self::error( 'serenadia_bilingual_fields_required', 'Complete both language titles and texts, plus the source, before publishing.' );
            }
        }
        $updated = wp_update_post( array( 'ID' => $post->ID, 'post_status' => $status ), true );
        if ( is_wp_error( $updated ) ) return $updated;
        return rest_ensure_response( self::serialize_item( get_post( $updated ) ) );
    }

    public static function trash_item( $request ) {
        $post = self::item( $request );
        if ( is_wp_error( $post ) ) return $post;
        if ( 'trash' === $post->post_status ) return rest_ensure_response( array( 'trashed' => true, 'id' => (int) $post->ID ) );
        update_post_meta( $post->ID, '_serenadia_status_before_trash', $post->post_status );
        $trashed = wp_trash_post( $post->ID );
        if ( ! $trashed ) return self::error( 'serenadia_trash_failed', 'The news item could not be moved to trash.', 500 );
        return rest_ensure_response( array( 'trashed' => true, 'id' => (int) $post->ID, 'status' => 'trash' ) );
    }

    public static function restore_item( $request ) {
        $post = self::item( $request );
        if ( is_wp_error( $post ) ) return $post;
        if ( 'trash' !== $post->post_status ) return self::error( 'serenadia_not_trashed', 'This news item is not in the trash.', 409 );
        $restored = wp_untrash_post( $post->ID );
        if ( ! $restored ) return self::error( 'serenadia_restore_failed', 'The news item could not be restored.', 500 );
        $previous = sanitize_key( (string) get_post_meta( $post->ID, '_serenadia_status_before_trash', true ) );
        delete_post_meta( $post->ID, '_serenadia_status_before_trash' );
        if ( ! in_array( $previous, array( 'publish', 'draft', 'pending', 'private' ), true ) ) $previous = 'draft';
        $updated = wp_update_post( array( 'ID' => $post->ID, 'post_status' => $previous ), true );
        if ( is_wp_error( $updated ) ) return $updated;
        return rest_ensure_response( self::serialize_item( get_post( $updated ) ) );
    }


    /**
     * Explicitly detach a news item's featured image and clean up its file
     * only when no other WordPress content still references the attachment.
     */
    public static function clear_featured_image( $request ) {
        $post = self::item( $request );
        if ( is_wp_error( $post ) ) return $post;

        $attachment_id = (int) get_post_thumbnail_id( $post->ID );
        if ( ! $attachment_id ) {
            return rest_ensure_response( array( 'id' => (int) $post->ID, 'featured_media' => 0, 'removed' => true ) );
        }

        $removed = delete_post_thumbnail( $post->ID );
        if ( ! $removed || (int) get_post_thumbnail_id( $post->ID ) !== 0 ) {
            return self::error( 'serenadia_featured_image_clear_failed', 'The featured image could not be detached from this news item.', 500 );
        }

        // delete_post_thumbnail() triggers the normal metadata cleanup hook;
        // repeat the guarded check here so this endpoint is self-contained.
        self::cleanup_attachment_if_unused( $attachment_id, (int) $post->ID );

        return rest_ensure_response( array(
            'id' => (int) $post->ID,
            'featured_media' => 0,
            'removed' => true,
            'attachment_id' => $attachment_id,
            'attachment_deleted' => ! get_post( $attachment_id ),
        ) );
    }

    public static function force_delete_item( $request ) {
        $post = self::item( $request );
        if ( is_wp_error( $post ) ) return $post;
        if ( 'trash' !== $post->post_status ) return self::error( 'serenadia_force_delete_requires_trash', 'Move the news item to trash before permanently deleting it.', 409 );
        $deleted = wp_delete_post( $post->ID, true );
        if ( ! $deleted ) return self::error( 'serenadia_force_delete_failed', 'The news item could not be permanently deleted.', 500 );
        return rest_ensure_response( array( 'deleted' => true, 'id' => (int) $request['id'] ) );
    }

    /**
     * Remember the featured image before a news item is permanently deleted.
     */
    public static function remember_post_thumbnail( $post_id, $post = null ) {
        $post = $post instanceof WP_Post ? $post : get_post( $post_id );
        if ( ! $post || 'serenadia_news' !== $post->post_type ) return;
        $attachment_id = (int) get_post_thumbnail_id( $post_id );
        if ( $attachment_id ) self::$pending_media_by_post[ (int) $post_id ] = $attachment_id;
    }

    /**
     * After a news item is permanently deleted, remove its former featured
     * image only when no other WordPress content still references that file.
     */
    public static function cleanup_deleted_post_thumbnail( $post_id, $post = null ) {
        if ( empty( self::$pending_media_by_post[ (int) $post_id ] ) ) return;
        $attachment_id = self::$pending_media_by_post[ (int) $post_id ];
        unset( self::$pending_media_by_post[ (int) $post_id ] );
        self::cleanup_attachment_if_unused( $attachment_id, (int) $post_id );
    }

    /**
     * Handle a featured image explicitly removed from a Serenadia news item.
     */
    public static function cleanup_removed_thumbnail( $meta_ids, $post_id, $meta_key, $meta_value ) {
        if ( '_thumbnail_id' !== $meta_key || 'serenadia_news' !== get_post_type( $post_id ) ) return;
        self::cleanup_attachment_if_unused( (int) $meta_value, (int) $post_id );
    }

    /**
     * Handle a featured image replaced by another attachment.
     */
    public static function remember_previous_thumbnail( $check, $post_id, $meta_key, $meta_value, $prev_value ) {
        if ( '_thumbnail_id' === $meta_key && 'serenadia_news' === get_post_type( $post_id ) ) {
            self::$pending_thumbnail_updates[ (int) $post_id ] = (int) get_post_meta( $post_id, '_thumbnail_id', true );
        }
        return $check;
    }

    public static function cleanup_replaced_thumbnail( $meta_id, $post_id, $meta_key, $meta_value ) {
        if ( '_thumbnail_id' !== $meta_key || 'serenadia_news' !== get_post_type( $post_id ) ) return;
        $old_id = isset( self::$pending_thumbnail_updates[ (int) $post_id ] ) ? self::$pending_thumbnail_updates[ (int) $post_id ] : 0;
        unset( self::$pending_thumbnail_updates[ (int) $post_id ] );
        if ( $old_id && $old_id !== (int) $meta_value ) {
            self::cleanup_attachment_if_unused( $old_id, (int) $post_id );
        }
    }

    /**
     * Permanently remove an image attachment only if it is no longer used.
     *
     * Checks featured-image relationships, post content, post metadata,
     * site options and user metadata. This deliberately errs on the side of
     * retaining a file whenever another reference is found.
     */
    /**
     * Capture the old featured image before the WordPress REST controller updates a news item.
     */
    public static function remember_rest_thumbnail( $prepared_post, $request ) {
        $post_id = absint( $request['id'] );
        $post = get_post( $post_id );
        if ( $post && Serenadia_Core::POST_TYPE === $post->post_type ) {
            self::$pending_rest_thumbnail_by_post[ $post_id ] = (int) get_post_thumbnail_id( $post_id );
        }
        return $prepared_post;
    }

    /**
     * Clean up the old image after REST has completed all post and featured-media updates.
     */
    public static function cleanup_rest_thumbnail( $post, $request, $creating ) {
        if ( $creating || ! ( $post instanceof WP_Post ) || Serenadia_Core::POST_TYPE !== $post->post_type ) return;
        $post_id = (int) $post->ID;
        $old_id = isset( self::$pending_rest_thumbnail_by_post[ $post_id ] ) ? (int) self::$pending_rest_thumbnail_by_post[ $post_id ] : 0;
        unset( self::$pending_rest_thumbnail_by_post[ $post_id ] );
        $new_id = (int) get_post_thumbnail_id( $post_id );
        if ( $old_id && $old_id !== $new_id ) {
            self::cleanup_attachment_if_unused( $old_id, $post_id );
        }
    }

    private static function cleanup_attachment_if_unused( $attachment_id, $source_post_id = 0 ) {
        $attachment_id = absint( $attachment_id );
        $attachment = get_post( $attachment_id );
        if ( ! $attachment || 'attachment' !== $attachment->post_type || 0 !== strpos( (string) $attachment->post_mime_type, 'image/' ) ) {
            return;
        }

        // Reuse the same conservative reference scan as the in-site manager.
        // Ignore only the news post whose featured image is being detached.
        if ( ! empty( self::media_usage_reasons( $attachment_id, $source_post_id ) ) ) {
            return;
        }

        // WordPress removes the attachment record and all generated image sizes.
        wp_delete_attachment( $attachment_id, true );
    }
}
Serenadia_Editorial_Manager::init();
