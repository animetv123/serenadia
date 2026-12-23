<?php
/**
 * Serenadia theme bootstrap and invite-only editorial access.
 */
defined( 'ABSPATH' ) || exit;

add_action(
    'after_setup_theme',
    function () {
        add_theme_support( 'title-tag' );
        add_theme_support( 'post-thumbnails' );
    }
);

/**
 * Editorial roles are provisioned by administrators only.
 * All invited editorial roles can publish news; only administrators manage access.
 */
add_action(
    'init',
    function () {
        $roles = array(
            'serenadia_editor' => array(
                'read' => true,
                'upload_files' => true,
                'edit_posts' => true,
                'edit_others_posts' => true,
                'edit_published_posts' => true,
                'publish_posts' => true,
                'delete_posts' => true,
                'delete_published_posts' => true,
                'delete_others_posts' => true,
                'serenadia_access_editorial' => true,
            ),
            'serenadia_writer' => array(
                'read' => true,
                'upload_files' => true,
                'edit_posts' => true,
                'edit_published_posts' => true,
                'publish_posts' => true,
                'delete_posts' => true,
                'delete_published_posts' => true,
                'delete_others_posts' => true,
                'serenadia_access_editorial' => true,
            ),
            'serenadia_studio' => array(
                'read' => true,
                'upload_files' => true,
                'edit_posts' => true,
                'edit_published_posts' => true,
                'publish_posts' => true,
                'delete_posts' => true,
                'delete_published_posts' => true,
                'delete_others_posts' => true,
                'serenadia_access_editorial' => true,
            ),
        );

        foreach ( $roles as $role_name => $caps ) {
            $role = get_role( $role_name );
            if ( ! $role ) {
                add_role( $role_name, ucwords( str_replace( '_', ' ', $role_name ) ), $caps );
                continue;
            }
            foreach ( $caps as $cap => $grant ) {
                if ( $grant ) {
                    $role->add_cap( $cap );
                }
            }
        }
    }
);

/** Public self-registration is not permitted on Serenadia. */
add_filter( 'pre_option_users_can_register', '__return_zero' );

function serenadia_user_can_access_editorial() {
    return is_user_logged_in() && (
        current_user_can( 'manage_options' ) ||
        current_user_can( 'serenadia_access_editorial' )
    );
}

/** Only an administrator can manage invitations and revoke editorial access. */
add_action(
    'admin_menu',
    function () {
        add_users_page(
            'Serenadia Editorial Access',
            'Editorial Access',
            'manage_options',
            'serenadia-editorial-access',
            'serenadia_render_editorial_access_page'
        );
    }
);

function serenadia_render_editorial_access_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You are not allowed to manage editorial access.', 'serenadia' ) );
    }

    $notice = isset( $_GET['serenadia_notice'] ) ? sanitize_key( wp_unslash( $_GET['serenadia_notice'] ) ) : '';
    $messages = array(
        'invited' => 'Invitation created and email sent.',
        'existing' => 'Editorial role assigned to the existing account. The user can sign in with their existing credentials.',
        'mail_error' => 'The account was created, but the invitation email could not be sent. Use the user profile to resend account instructions.',
        'revoked' => 'Editorial access has been revoked.',
        'invalid' => 'Please check the email address and selected role.',
    );

    echo '<div class="wrap"><h1>Serenadia Editorial Access</h1>';
    echo '<p>Only administrators can invite people. Public registration is disabled.</p>';
    if ( isset( $messages[ $notice ] ) ) {
        echo '<div class="notice notice-' . ( 'mail_error' === $notice || 'invalid' === $notice ? 'error' : 'success' ) . ' is-dismissible"><p>' . esc_html( $messages[ $notice ] ) . '</p></div>';
    }

    echo '<h2>Invite a team member</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
    echo '<input type="hidden" name="action" value="serenadia_invite_member">';
    wp_nonce_field( 'serenadia_invite_member', 'serenadia_invite_nonce' );
    echo '<table class="form-table"><tr><th><label for="serenadia_email">Email address</label></th><td><input required type="email" class="regular-text" id="serenadia_email" name="email"></td></tr>';
    echo '<tr><th><label for="serenadia_role">Role</label></th><td><select id="serenadia_role" name="role">';
    echo '<option value="serenadia_editor">Editorial Team — can publish</option>';
    echo '<option value="serenadia_writer">Writer — can publish</option>';
    echo '<option value="serenadia_studio">Studio Contributor — can publish</option>';
    echo '</select></td></tr></table>';
    submit_button( 'Send invitation' );
    echo '</form>';

    $users = get_users(
        array(
            'role__in' => array( 'serenadia_editor', 'serenadia_writer', 'serenadia_studio' ),
            'orderby' => 'display_name',
            'order' => 'ASC',
        )
    );
    echo '<hr><h2>Current editorial members</h2>';
    if ( empty( $users ) ) {
        echo '<p>No editorial members have been invited yet.</p>';
    } else {
        echo '<table class="widefat striped"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Action</th></tr></thead><tbody>';
        foreach ( $users as $user ) {
            $role_labels = array(
                'serenadia_editor' => 'Editorial Team',
                'serenadia_writer' => 'Writer',
                'serenadia_studio' => 'Studio Contributor',
            );
            $role_name = '';
            foreach ( $role_labels as $key => $label ) {
                if ( in_array( $key, (array) $user->roles, true ) ) {
                    $role_name = $label;
                    break;
                }
            }
            echo '<tr><td>' . esc_html( $user->display_name ) . '</td><td>' . esc_html( $user->user_email ) . '</td><td>' . esc_html( $role_name ) . '</td><td>';
            echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Revoke editorial access for this member?\');">';
            echo '<input type="hidden" name="action" value="serenadia_revoke_member"><input type="hidden" name="user_id" value="' . esc_attr( $user->ID ) . '">';
            wp_nonce_field( 'serenadia_revoke_member_' . $user->ID, 'serenadia_revoke_nonce' );
            echo '<button type="submit" class="button button-secondary">Revoke access</button></form></td></tr>';
        }
        echo '</tbody></table>';
    }
    echo '<p class="description">Studio-specific content ownership and Google OAuth enforcement will be connected in the backend integration milestone. This page controls WordPress editorial roles only.</p></div>';
}

add_action(
    'admin_post_serenadia_invite_member',
    function () {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to invite members.', 'serenadia' ) );
        }
        check_admin_referer( 'serenadia_invite_member', 'serenadia_invite_nonce' );

        $email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
        $role  = isset( $_POST['role'] ) ? sanitize_key( wp_unslash( $_POST['role'] ) ) : '';
        $allowed_roles = array( 'serenadia_editor', 'serenadia_writer', 'serenadia_studio' );

        if ( ! is_email( $email ) || ! in_array( $role, $allowed_roles, true ) ) {
            wp_safe_redirect( add_query_arg( 'serenadia_notice', 'invalid', admin_url( 'users.php?page=serenadia-editorial-access' ) ) );
            exit;
        }

        $user = get_user_by( 'email', $email );
        $is_existing = (bool) $user;

        if ( $user && in_array( 'administrator', (array) $user->roles, true ) ) {
            wp_safe_redirect( add_query_arg( 'serenadia_notice', 'invalid', admin_url( 'users.php?page=serenadia-editorial-access' ) ) );
            exit;
        }

        if ( $user ) {
            $user->set_role( $role );
        } else {
            $email_parts = explode( '@', $email );
            $base_login = sanitize_user( $email_parts[0], true );
            if ( '' === $base_login ) {
                $base_login = 'serenadia-member';
            }
            $login = $base_login;
            while ( username_exists( $login ) ) {
                $login = $base_login . '-' . wp_generate_password( 4, false, false );
            }
            $user_id = wp_insert_user(
                array(
                    'user_login' => $login,
                    'user_email' => $email,
                    'user_pass'  => wp_generate_password( 40, true, true ),
                    'role'       => $role,
                )
            );
            if ( is_wp_error( $user_id ) ) {
                wp_safe_redirect( add_query_arg( 'serenadia_notice', 'invalid', admin_url( 'users.php?page=serenadia-editorial-access' ) ) );
                exit;
            }
            $user = get_user_by( 'id', $user_id );
        }

        $subject = 'You are invited to the Serenadia editorial team';
        if ( $is_existing ) {
            $message = "You have been granted editorial access to Serenadia. Sign in with your existing account:\n\n" . wp_login_url( home_url( '/' ) );
            $sent = wp_mail( $email, $subject, $message );
            $notice = $sent ? 'existing' : 'mail_error';
        } else {
            $key = get_password_reset_key( $user );
            if ( is_wp_error( $key ) ) {
                $sent = false;
            } else {
                $reset_url = network_site_url(
                    'wp-login.php?action=rp&key=' . rawurlencode( $key ) . '&login=' . rawurlencode( $user->user_login ),
                    'login'
                );
                $message = "You have been invited to join the Serenadia editorial team. Set your account password using this one-time link:\n\n" . $reset_url . "\n\nIf you were not expecting this invitation, you can ignore this email.";
                $sent = wp_mail( $email, $subject, $message );
            }
            $notice = $sent ? 'invited' : 'mail_error';
        }

        wp_safe_redirect( add_query_arg( 'serenadia_notice', $notice, admin_url( 'users.php?page=serenadia-editorial-access' ) ) );
        exit;
    }
);

add_action(
    'admin_post_serenadia_revoke_member',
    function () {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to revoke access.', 'serenadia' ) );
        }
        $user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
        check_admin_referer( 'serenadia_revoke_member_' . $user_id, 'serenadia_revoke_nonce' );
        $user = get_user_by( 'id', $user_id );
        if ( $user && array_intersect( (array) $user->roles, array( 'serenadia_editor', 'serenadia_writer', 'serenadia_studio' ) ) ) {
            $user->set_role( 'subscriber' );
        }
        wp_safe_redirect( add_query_arg( 'serenadia_notice', 'revoked', admin_url( 'users.php?page=serenadia-editorial-access' ) ) );
        exit;
    }
);
