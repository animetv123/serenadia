<?php
/**
 * Serenadia member accounts and community features.
 * Email OTP, persistent WordPress sessions, member-only reactions/reports,
 * immediate comments, and durable moderation notifications.
 */
defined( 'ABSPATH' ) || exit;

final class Serenadia_Community {
    const VERSION = '1.0.1';
    const NOTICE_TYPE = 'serenadia_member_notice';
    const REPORT_TYPE = 'serenadia_report';

    public static function init() {
        add_action( 'init', array( __CLASS__, 'register_private_types' ) );
        add_action( 'init', array( __CLASS__, 'install_likes_table' ), 20 );
        add_action( 'rest_api_init', array( __CLASS__, 'routes' ), 20 );
        add_filter( 'auth_cookie_expiration', array( __CLASS__, 'member_session_lifetime' ), 10, 3 );
        add_filter( 'rest_pre_dispatch', array( __CLASS__, 'intercept_comments' ), 20, 3 );
    }

    public static function register_private_types() {
        register_post_type( self::NOTICE_TYPE, array(
            'label' => 'Member notifications', 'public' => false, 'show_ui' => false,
            'show_in_rest' => false, 'supports' => array( 'title', 'editor', 'author' ),
        ) );
        register_post_type( self::REPORT_TYPE, array(
            'label' => 'Community reports', 'public' => false, 'show_ui' => false,
            'show_in_rest' => false, 'supports' => array( 'title', 'editor', 'author' ),
        ) );
    }

    public static function install_likes_table() {
        global $wpdb;
        $version = get_option( 'serenadia_community_db_version' );
        if ( self::VERSION === $version ) return;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table = $wpdb->prefix . 'serenadia_likes';
        $charset = $wpdb->get_charset_collate();
        dbDelta( "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            post_id bigint(20) unsigned NOT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY user_post (user_id,post_id),
            KEY post_id (post_id)
        ) {$charset};" );
        update_option( 'serenadia_community_db_version', self::VERSION );
    }

    public static function routes() {
        register_rest_route( 'serenadia/v1', '/auth/request-code', array(
            'methods' => 'POST', 'callback' => array( __CLASS__, 'request_code' ), 'permission_callback' => '__return_true',
        ) );
        register_rest_route( 'serenadia/v1', '/auth/verify-code', array(
            'methods' => 'POST', 'callback' => array( __CLASS__, 'verify_code' ), 'permission_callback' => '__return_true',
        ) );
        register_rest_route( 'serenadia/v1', '/auth/complete-profile', array(
            'methods' => 'POST', 'callback' => array( __CLASS__, 'complete_profile' ), 'permission_callback' => '__return_true',
        ) );
        register_rest_route( 'serenadia/v1', '/auth/logout', array(
            'methods' => 'POST', 'callback' => array( __CLASS__, 'logout' ), 'permission_callback' => array( __CLASS__, 'logged_in' ),
        ) );
        register_rest_route( 'serenadia/v1', '/me', array(
            'methods' => 'GET', 'callback' => array( __CLASS__, 'me' ), 'permission_callback' => array( __CLASS__, 'logged_in' ),
        ) );
        register_rest_route( 'serenadia/v1', '/me/avatar', array(
            'methods' => 'POST', 'callback' => array( __CLASS__, 'update_avatar' ), 'permission_callback' => array( __CLASS__, 'logged_in' ),
        ) );
        register_rest_route( 'serenadia/v1', '/me/avatar-upload', array(
            'methods' => 'POST', 'callback' => array( __CLASS__, 'upload_staff_avatar' ), 'permission_callback' => array( __CLASS__, 'staff_avatar_access' ),
        ) );
        register_rest_route( 'serenadia/v1', '/likes/(?P<post_id>\d+)', array(
            array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'like_status' ), 'permission_callback' => '__return_true' ),
            array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'like' ), 'permission_callback' => array( __CLASS__, 'logged_in' ) ),
            array( 'methods' => 'DELETE', 'callback' => array( __CLASS__, 'unlike' ), 'permission_callback' => array( __CLASS__, 'logged_in' ) ),
        ) );
        register_rest_route( 'serenadia/v1', '/reports', array(
            'methods' => 'POST', 'callback' => array( __CLASS__, 'create_report' ), 'permission_callback' => array( __CLASS__, 'logged_in' ),
        ) );
        register_rest_route( 'serenadia/v1', '/notifications', array(
            'methods' => 'GET', 'callback' => array( __CLASS__, 'notifications' ), 'permission_callback' => array( __CLASS__, 'logged_in' ),
        ) );
        register_rest_route( 'serenadia/v1', '/notifications/(?P<id>\d+)/read', array(
            'methods' => 'POST', 'callback' => array( __CLASS__, 'read_notification' ), 'permission_callback' => array( __CLASS__, 'logged_in' ),
        ) );
        register_rest_route( 'serenadia/v1', '/moderation/reports', array(
            'methods' => 'GET', 'callback' => array( __CLASS__, 'moderation_reports' ), 'permission_callback' => array( __CLASS__, 'moderator' ),
        ) );
        register_rest_route( 'serenadia/v1', '/moderation/comments', array(
            'methods' => 'GET', 'callback' => array( __CLASS__, 'moderation_comments' ), 'permission_callback' => array( __CLASS__, 'moderator' ),
        ) );
        register_rest_route( 'serenadia/v1', '/moderation/comments/(?P<id>\d+)/delete', array(
            'methods' => 'POST', 'callback' => array( __CLASS__, 'delete_comment' ), 'permission_callback' => array( __CLASS__, 'moderator' ),
        ) );
        register_rest_route( 'serenadia/v1', '/moderation/reports/(?P<id>\d+)/decision', array(
            'methods' => 'POST', 'callback' => array( __CLASS__, 'decide_report' ), 'permission_callback' => array( __CLASS__, 'moderator' ),
        ) );
        register_rest_route( 'serenadia/v1', '/admin/members', array(
            'methods' => 'GET', 'callback' => array( __CLASS__, 'admin_members' ), 'permission_callback' => array( __CLASS__, 'member_admin' ),
        ) );
        register_rest_route( 'serenadia/v1', '/admin/members/(?P<id>\\d+)', array(
            'methods' => 'DELETE', 'callback' => array( __CLASS__, 'admin_delete_member' ), 'permission_callback' => array( __CLASS__, 'member_admin' ),
        ) );
    }

    public static function member_session_lifetime( $length, $user_id, $remember ) {
        $user = get_user_by( 'id', $user_id );
        if ( $remember && $user && in_array( 'subscriber', (array) $user->roles, true ) ) return YEAR_IN_SECONDS;
        return $length;
    }

    public static function logged_in() { return is_user_logged_in(); }
    public static function moderator() {
        return is_user_logged_in() && ( current_user_can( 'manage_options' ) || current_user_can( 'serenadia_access_editorial' ) );
    }
    public static function member_admin() { return is_user_logged_in() && current_user_can( 'manage_options' ); }
    private static function text_length( $value ) {
        return function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );
    }

    private static function error( $code, $message, $status = 400 ) {
        return new WP_Error( $code, $message, array( 'status' => $status ) );
    }
    private static function email( $request ) {
        return strtolower( sanitize_email( (string) $request->get_param( 'email' ) ) );
    }

    public static function request_code( $request ) {
        $email = self::email( $request );
        if ( ! is_email( $email ) ) return self::error( 'serenadia_email_invalid', 'Please enter a valid email address.' );
        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
        $rate = 'serenadia_otp_rate_' . hash( 'sha256', $email . '|' . $ip );
        if ( get_transient( $rate ) ) return self::error( 'serenadia_otp_rate_limited', 'Please wait before requesting another code.', 429 );
        $user = get_user_by( 'email', $email );
        if ( ! $user && email_exists( $email ) ) return self::error( 'serenadia_email_unavailable', 'This email cannot be used.' );
        $code = (string) random_int( 100000, 999999 );
        set_transient( 'serenadia_otp_' . hash( 'sha256', $email ), wp_hash_password( $code ), 10 * MINUTE_IN_SECONDS );
        delete_transient( 'serenadia_otp_' . hash( 'sha256', $email ) . '_attempts' );
        set_transient( $rate, 1, MINUTE_IN_SECONDS );
        $subject = 'Your Serenadia verification code';
        $message = "Your Serenadia verification code is: {$code}\n\nIt expires in 10 minutes. If you did not request this code, you can ignore this email.";
        if ( ! wp_mail( $email, $subject, $message ) ) {
            delete_transient( 'serenadia_otp_' . hash( 'sha256', $email ) );
            return self::error( 'serenadia_email_delivery_failed', 'The verification email could not be sent. Please try again later.', 503 );
        }
        return rest_ensure_response( array( 'sent' => true, 'expires_in' => 600 ) );
    }

    public static function verify_code( $request ) {
        $email = self::email( $request );
        $code = preg_replace( '/\D/', '', (string) $request->get_param( 'code' ) );
        $key = 'serenadia_otp_' . hash( 'sha256', $email );
        $hash = get_transient( $key );
        $attempt_key = $key . '_attempts';
        $attempts = (int) get_transient( $attempt_key );
        if ( ! is_email( $email ) || ! $hash || $attempts >= 5 || 6 !== strlen( $code ) || ! wp_check_password( $code, $hash ) ) {
            if ( $hash ) {
                $attempts++;
                set_transient( $attempt_key, $attempts, 10 * MINUTE_IN_SECONDS );
                if ( $attempts >= 5 ) delete_transient( $key );
            }
            return self::error( 'serenadia_otp_invalid', 'The code is incorrect or has expired.', 401 );
        }
        delete_transient( $key );
        delete_transient( $attempt_key );
        $user = get_user_by( 'email', $email );
        if ( $user ) {
            wp_set_current_user( $user->ID );
            wp_set_auth_cookie( $user->ID, true, is_ssl() );
            return rest_ensure_response( array(
                'authenticated' => true,
                'nonce' => wp_create_nonce( 'wp_rest' ),
                'user' => self::user_payload( $user ),
            ) );
        }
        $ticket = wp_generate_password( 48, false, false );
        set_transient( 'serenadia_signup_' . hash( 'sha256', $ticket ), $email, 15 * MINUTE_IN_SECONDS );
        return rest_ensure_response( array( 'authenticated' => false, 'profile_ticket' => $ticket, 'next' => 'complete-profile' ) );
    }

    public static function complete_profile( $request ) {
        $ticket = sanitize_text_field( (string) $request->get_param( 'profile_ticket' ) );
        $key = 'serenadia_signup_' . hash( 'sha256', $ticket );
        $email = get_transient( $key );
        if ( ! $email || ! is_email( $email ) ) return self::error( 'serenadia_signup_expired', 'Please verify your email again.', 401 );
        $username = sanitize_user( (string) $request->get_param( 'username' ), true );
        $display = sanitize_text_field( (string) $request->get_param( 'display_name' ) );
        $avatar = sanitize_key( (string) $request->get_param( 'avatar' ) );
        if ( ! in_array( $avatar, array( 'cat', 'fox', 'panda', 'bunny' ), true ) ) $avatar = 'cat';
        if ( ! preg_match( '/^[a-zA-Z0-9_]{3,20}$/', $username ) || username_exists( $username ) ) return self::error( 'serenadia_username_invalid', 'Choose an available username using 3–20 letters, numbers or underscores.' );
        if ( self::text_length( $display ) < 2 || mb_strlen( $display ) > 60 ) return self::error( 'serenadia_display_name_invalid', 'Display name must be between 2 and 60 characters.' );
        $user_id = wp_insert_user( array(
            'user_login' => $username, 'user_email' => $email, 'display_name' => $display,
            'user_pass' => wp_generate_password( 64, true, true ), 'role' => 'subscriber',
        ) );
        if ( is_wp_error( $user_id ) ) return $user_id;
        update_user_meta( $user_id, 'serenadia_email_verified', 1 );
        update_user_meta( $user_id, 'serenadia_avatar_key', $avatar );
        update_user_meta( $user_id, 'serenadia_avatar_changed_at', time() );
        delete_transient( $key );
        wp_set_current_user( $user_id );
        wp_set_auth_cookie( $user_id, true, is_ssl() );
        return rest_ensure_response( array( 'created' => true, 'nonce' => wp_create_nonce( 'wp_rest' ), 'user' => self::user_payload( get_user_by( 'id', $user_id ) ) ) );
    }

    public static function staff_avatar_access() {
        return is_user_logged_in() && ( current_user_can( 'manage_options' ) || current_user_can( 'serenadia_access_editorial' ) );
    }

    public static function upload_staff_avatar( $request ) {
        if ( ! self::staff_avatar_access() ) return self::error( 'serenadia_avatar_forbidden', 'Only Serenadia team accounts can upload a profile picture.', 403 );
        if ( empty( $_FILES['avatar'] ) || ! isset( $_FILES['avatar']['tmp_name'] ) || ! is_uploaded_file( $_FILES['avatar']['tmp_name'] ) ) return self::error( 'serenadia_avatar_missing', 'Choose a profile image to upload.' );
        $file = $_FILES['avatar'];
        if ( ! empty( $file['size'] ) && (int) $file['size'] > 2 * 1024 * 1024 ) return self::error( 'serenadia_avatar_too_large', 'Profile images must be 2 MB or smaller.' );
        $allowed = array( 'image/jpeg', 'image/png', 'image/webp' );
        $checked = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
        if ( empty( $checked['type'] ) || ! in_array( $checked['type'], $allowed, true ) ) return self::error( 'serenadia_avatar_type_invalid', 'Choose a PNG, JPG or WEBP image.' );
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $attachment_id = media_handle_upload( 'avatar', 0 );
        if ( is_wp_error( $attachment_id ) ) return $attachment_id;
        update_user_meta( get_current_user_id(), 'serenadia_avatar_attachment_id', (int) $attachment_id );
        return rest_ensure_response( array( 'updated' => true, 'nonce' => wp_create_nonce( 'wp_rest' ), 'user' => self::user_payload( wp_get_current_user() ) ) );
    }

    public static function update_avatar( $request ) {
        if ( self::staff_avatar_access() ) return self::error( 'serenadia_avatar_staff_upload_only', 'Team accounts must use the profile image upload option.', 403 );
        $avatar = sanitize_key( (string) $request->get_param( 'avatar' ) );
        if ( ! in_array( $avatar, array( 'cat', 'fox', 'panda', 'bunny' ), true ) ) {
            return self::error( 'serenadia_avatar_invalid', 'Choose one of the four available avatars.' );
        }
        $user_id = get_current_user_id();
        $current = get_user_meta( $user_id, 'serenadia_avatar_key', true );
        if ( $current === $avatar ) {
            return rest_ensure_response( array( 'updated' => true, 'nonce' => wp_create_nonce( 'wp_rest' ), 'user' => self::user_payload( wp_get_current_user() ) ) );
        }
        $changed_at = (int) get_user_meta( $user_id, 'serenadia_avatar_changed_at', true );
        $available_at = $changed_at ? $changed_at + ( 30 * DAY_IN_SECONDS ) : 0;
        if ( $available_at && time() < $available_at ) {
            return new WP_Error( 'serenadia_avatar_cooldown', 'You can change your avatar once every 30 days.', array( 'status' => 429, 'available_at' => $available_at ) );
        }
        update_user_meta( $user_id, 'serenadia_avatar_key', $avatar );
        update_user_meta( $user_id, 'serenadia_avatar_changed_at', time() );
        return rest_ensure_response( array( 'updated' => true, 'nonce' => wp_create_nonce( 'wp_rest' ), 'user' => self::user_payload( wp_get_current_user() ) ) );
    }

    private static function user_payload( $user ) {
        $can_upload_avatar = user_can( $user, 'manage_options' ) || user_can( $user, 'serenadia_access_editorial' );
        $attachment_id = $can_upload_avatar ? (int) get_user_meta( $user->ID, 'serenadia_avatar_attachment_id', true ) : 0;
        $custom_avatar_url = $attachment_id ? wp_get_attachment_image_url( $attachment_id, 'thumbnail' ) : false;
        $avatar_key = get_user_meta( $user->ID, 'serenadia_avatar_key', true );
        if ( ! in_array( $avatar_key, array( 'cat', 'fox', 'panda', 'bunny' ), true ) ) $avatar_key = 'cat';
        return array(
            'id' => (int) $user->ID, 'email' => $user->user_email,
            'username' => $user->user_login, 'display_name' => $user->display_name,
            'avatar' => $avatar_key,
            'can_upload_avatar' => (bool) $can_upload_avatar,
            'can_manage_members' => (bool) user_can( $user, 'manage_options' ),
            'avatar_change_available_at' => ( (int) get_user_meta( $user->ID, 'serenadia_avatar_changed_at', true ) ? ( (int) get_user_meta( $user->ID, 'serenadia_avatar_changed_at', true ) + ( 30 * DAY_IN_SECONDS ) ) : 0 ),
            'avatar_url' => $custom_avatar_url ? $custom_avatar_url : get_stylesheet_directory_uri() . '/assets/avatars/' . $avatar_key . '.svg',
        );
    }
    public static function me() { return rest_ensure_response( array( 'user' => self::user_payload( wp_get_current_user() ), 'nonce' => wp_create_nonce( 'wp_rest' ) ) ); }
    public static function logout() {
        wp_logout();
        return rest_ensure_response( array( 'logged_out' => true ) );
    }

    private static function valid_news( $post_id ) {
        $post = get_post( absint( $post_id ) );
        return $post && 'serenadia_news' === $post->post_type && 'publish' === $post->post_status;
    }
    public static function like_status( $request ) {
        global $wpdb;
        $post_id = absint( $request['post_id'] );
        if ( ! self::valid_news( $post_id ) ) return self::error( 'serenadia_post_not_found', 'News item not found.', 404 );
        $table = $wpdb->prefix . 'serenadia_likes';
        $count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE post_id=%d", $post_id ) );
        $liked = is_user_logged_in() && (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE post_id=%d AND user_id=%d", $post_id, get_current_user_id() ) );
        return rest_ensure_response( array( 'count' => $count, 'liked' => $liked ) );
    }

    public static function like( $request ) {
        global $wpdb;
        $post_id = absint( $request['post_id'] );
        if ( ! self::valid_news( $post_id ) ) return self::error( 'serenadia_post_not_found', 'News item not found.', 404 );
        $table = $wpdb->prefix . 'serenadia_likes';
        $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$table} (user_id,post_id,created_at) VALUES (%d,%d,%s)", get_current_user_id(), $post_id, current_time( 'mysql', true ) ) );
        return rest_ensure_response( array( 'liked' => true, 'count' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE post_id=%d", $post_id ) ) ) );
    }
    public static function unlike( $request ) {
        global $wpdb;
        $post_id = absint( $request['post_id'] );
        $table = $wpdb->prefix . 'serenadia_likes';
        $wpdb->delete( $table, array( 'user_id' => get_current_user_id(), 'post_id' => $post_id ), array( '%d', '%d' ) );
        return rest_ensure_response( array( 'liked' => false, 'count' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE post_id=%d", $post_id ) ) ) );
    }

    public static function create_report( $request ) {
        $kind = sanitize_key( (string) $request->get_param( 'kind' ) );
        $target = absint( $request->get_param( 'target_id' ) );
        $reason = sanitize_textarea_field( (string) $request->get_param( 'reason' ) );
        if ( ! in_array( $kind, array( 'post', 'comment' ), true ) || ! $target || '' === $reason || self::text_length( $reason ) > 400 ) return self::error( 'serenadia_report_invalid', 'Choose a target and provide a reason (maximum 400 characters).' );
        if ( 'post' === $kind && ! self::valid_news( $target ) ) return self::error( 'serenadia_report_target_missing', 'News item not found.', 404 );
        if ( 'comment' === $kind && ! get_comment( $target ) ) return self::error( 'serenadia_report_target_missing', 'Comment not found.', 404 );
        $id = wp_insert_post( array( 'post_type' => self::REPORT_TYPE, 'post_status' => 'private', 'post_title' => ucfirst( $kind ) . ' report #' . $target, 'post_content' => $reason, 'post_author' => get_current_user_id() ), true );
        if ( is_wp_error( $id ) ) return $id;
        update_post_meta( $id, 'target_kind', $kind );
        update_post_meta( $id, 'target_id', $target );
        update_post_meta( $id, 'report_status', 'open' );
        return new WP_REST_Response( array( 'id' => (int) $id, 'status' => 'open' ), 201 );
    }

    private static function notify( $user_id, $title, $message, $context = array() ) {
        if ( ! $user_id ) return;
        $id = wp_insert_post( array( 'post_type' => self::NOTICE_TYPE, 'post_status' => 'publish', 'post_title' => sanitize_text_field( $title ), 'post_content' => sanitize_textarea_field( $message ), 'post_author' => absint( $user_id ) ) );
        if ( $id && ! is_wp_error( $id ) ) {
            update_post_meta( $id, 'recipient_id', absint( $user_id ) );
            update_post_meta( $id, 'is_read', 0 );
            foreach ( $context as $key => $value ) update_post_meta( $id, sanitize_key( $key ), sanitize_text_field( (string) $value ) );
        }
    }
    public static function notifications() {
        $items = get_posts( array( 'post_type' => self::NOTICE_TYPE, 'post_status' => 'publish', 'numberposts' => 100, 'meta_key' => 'recipient_id', 'meta_value' => get_current_user_id(), 'orderby' => 'date', 'order' => 'DESC' ) );
        return rest_ensure_response( array_map( function( $item ) {
            return array( 'id' => $item->ID, 'title' => $item->post_title, 'message' => $item->post_content, 'read' => (bool) get_post_meta( $item->ID, 'is_read', true ), 'date' => get_post_time( 'c', true, $item ) );
        }, $items ) );
    }
    public static function read_notification( $request ) {
        $id = absint( $request['id'] );
        if ( self::NOTICE_TYPE !== get_post_type( $id ) || (int) get_post_meta( $id, 'recipient_id', true ) !== get_current_user_id() ) return self::error( 'serenadia_notice_not_found', 'Notification not found.', 404 );
        update_post_meta( $id, 'is_read', 1 );
        return rest_ensure_response( array( 'read' => true ) );
    }

    public static function admin_members( $request ) {
        $search = sanitize_text_field( (string) $request->get_param( 'search' ) );
        $args = array( 'role' => 'subscriber', 'number' => 100, 'orderby' => 'registered', 'order' => 'DESC', 'fields' => array( 'ID', 'user_login', 'user_email', 'display_name', 'user_registered' ) );
        if ( '' !== $search ) { $args['search'] = '*' . $search . '*'; $args['search_columns'] = array( 'user_login', 'user_email', 'display_name' ); }
        $users = ( new WP_User_Query( $args ) )->get_results();
        return rest_ensure_response( array_map( function( $user ) {
            return array( 'id' => (int) $user->ID, 'username' => $user->user_login, 'email' => $user->user_email, 'display_name' => $user->display_name, 'registered' => $user->user_registered );
        }, $users ) );
    }
    public static function admin_delete_member( $request ) {
        $user_id = absint( $request['id'] ); $target = get_user_by( 'id', $user_id );
        if ( ! $target ) return self::error( 'serenadia_member_not_found', 'Member not found.', 404 );
        if ( $user_id === get_current_user_id() ) return self::error( 'serenadia_member_self_delete', 'You cannot delete the account you are currently using.', 403 );
        if ( ! in_array( 'subscriber', (array) $target->roles, true ) || user_can( $target, 'manage_options' ) || user_can( $target, 'serenadia_access_editorial' ) ) return self::error( 'serenadia_member_protected', 'Only regular reader accounts can be deleted here. Team and administrator accounts are protected.', 403 );
        global $wpdb;
        $notice_ids = get_posts( array( 'post_type' => self::NOTICE_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => 'recipient_id', 'meta_value' => $user_id ) );
        foreach ( $notice_ids as $id ) wp_delete_post( $id, true );
        $report_ids = get_posts( array( 'post_type' => self::REPORT_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'author' => $user_id ) );
        foreach ( $report_ids as $id ) wp_delete_post( $id, true );
        $wpdb->delete( $wpdb->prefix . 'serenadia_likes', array( 'user_id' => $user_id ), array( '%d' ) );
        require_once ABSPATH . 'wp-admin/includes/user.php';
        if ( ! wp_delete_user( $user_id, get_current_user_id() ) ) return self::error( 'serenadia_member_delete_failed', 'The member account could not be deleted.', 500 );
        return rest_ensure_response( array( 'deleted' => true, 'id' => $user_id, 'content_reassigned_to' => get_current_user_id() ) );
    }

    public static function moderation_reports() {
        $items = get_posts( array( 'post_type' => self::REPORT_TYPE, 'post_status' => 'private', 'numberposts' => 100, 'orderby' => 'date', 'order' => 'DESC' ) );
        return rest_ensure_response( array_map( function( $item ) {
            return array( 'id' => $item->ID, 'kind' => get_post_meta( $item->ID, 'target_kind', true ), 'target_id' => (int) get_post_meta( $item->ID, 'target_id', true ), 'reason' => $item->post_content, 'reporter_id' => (int) $item->post_author, 'status' => get_post_meta( $item->ID, 'report_status', true ), 'date' => get_post_time( 'c', true, $item ) );
        }, $items ) );
    }

    public static function moderation_comments() {
        $items = get_comments( array( 'type' => 'serenadia', 'status' => 'approve', 'number' => 100, 'orderby' => 'comment_date_gmt', 'order' => 'DESC' ) );
        return rest_ensure_response( array_map( function( $comment ) {
            return array( 'id' => (int) $comment->comment_ID, 'post_id' => (int) $comment->comment_post_ID, 'author_id' => (int) $comment->user_id, 'author' => $comment->comment_author, 'content' => $comment->comment_content, 'date' => get_date_from_gmt( $comment->comment_date_gmt, 'c' ) );
        }, $items ) );
    }

    public static function delete_comment( $request ) {
        $id = absint( $request['id'] );
        $comment = get_comment( $id );
        $reason = sanitize_textarea_field( (string) $request->get_param( 'reason' ) );
        if ( ! $comment || 'serenadia' !== $comment->comment_type ) return self::error( 'serenadia_comment_not_found', 'Comment not found.', 404 );
        if ( '' === $reason || mb_strlen( $reason ) > 400 ) return self::error( 'serenadia_removal_reason_required', 'A removal reason is required (maximum 400 characters).' );
        self::notify( (int) $comment->user_id, 'Your comment was removed', 'Your comment on Serenadia was removed by the moderation team. Reason: ' . $reason, array( 'comment_id' => $id, 'reason' => $reason ) );
        wp_delete_comment( $id, true );
        return rest_ensure_response( array( 'deleted' => true, 'notification_sent' => (bool) $comment->user_id ) );
    }

    public static function decide_report( $request ) {
        $id = absint( $request['id'] );
        $report = get_post( $id );
        $decision = sanitize_key( (string) $request->get_param( 'decision' ) );
        $message = sanitize_textarea_field( (string) $request->get_param( 'message' ) );
        if ( ! $report || self::REPORT_TYPE !== $report->post_type || ! in_array( $decision, array( 'approved', 'rejected' ), true ) ) return self::error( 'serenadia_report_not_found', 'Report not found or decision invalid.', 404 );
        if ( 'open' !== get_post_meta( $id, 'report_status', true ) ) return self::error( 'serenadia_report_already_decided', 'This report has already been reviewed.', 409 );
        update_post_meta( $id, 'report_status', $decision );
        update_post_meta( $id, 'moderator_message', $message );
        self::notify( (int) $report->post_author, 'Your report was ' . $decision, '' !== $message ? $message : ( 'approved' === $decision ? 'The moderation team approved your report.' : 'The moderation team rejected your report.' ), array( 'report_id' => $id ) );
        return rest_ensure_response( array( 'id' => $id, 'status' => $decision, 'notified' => true ) );
    }

    public static function intercept_comments( $result, $server, $request ) {
        if ( '/serenadia/v1/comments' !== $request->get_route() || 'POST' !== strtoupper( $request->get_method() ) ) return $result;
        if ( ! is_user_logged_in() ) return self::error( 'serenadia_login_required', 'Sign in to comment.', 401 );
        $post_id = absint( $request->get_param( 'post_id' ) );
        if ( ! self::valid_news( $post_id ) ) return self::error( 'serenadia_comment_post_not_found', 'News item not found.', 404 );
        $content = trim( wp_kses( (string) $request->get_param( 'content' ), array() ) );
        if ( self::text_length( $content ) < 2 || self::text_length( $content ) > 1000 ) return self::error( 'serenadia_comment_invalid', 'Comment must be between 2 and 1,000 characters.' );
        $user = wp_get_current_user();
        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
        $rate = 'serenadia_member_comment_' . hash( 'sha256', get_current_user_id() . '|' . $post_id . '|' . $ip );
        if ( get_transient( $rate ) ) return self::error( 'serenadia_comment_rate_limited', 'Please wait before commenting again.', 429 );
        $comment_id = wp_insert_comment( array(
            'comment_post_ID' => $post_id, 'comment_author' => $user->display_name,
            'comment_author_email' => $user->user_email, 'comment_content' => $content,
            'comment_type' => 'serenadia', 'comment_approved' => 1, 'user_id' => $user->ID,
        ) );
        if ( ! $comment_id ) return self::error( 'serenadia_comment_save_failed', 'Comment could not be saved.', 500 );
        set_transient( $rate, 1, 15 );
        return new WP_REST_Response( array( 'id' => (string) $comment_id, 'status' => 'published', 'message' => 'Your comment is now visible.' ), 201 );
    }
}
Serenadia_Community::init();
