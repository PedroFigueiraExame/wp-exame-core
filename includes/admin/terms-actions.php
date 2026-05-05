<?php
if ( ! defined('ABSPATH') ) exit;

add_action('admin_post_exame_add_term', function () {
    if ( ! current_user_can('manage_options') ) wp_die('Forbidden');
    check_admin_referer('exame_add_term');

    $value = sanitize_text_field( trim( $_POST['value'] ?? '' ) );

    if ( $value !== '' ) {
        exame_terms_create($value);
    }

    wp_safe_redirect( wp_get_referer() ?: admin_url('admin.php?page=exame-terms') );
    exit;
});

add_action('admin_post_exame_delete_term', function () {
    if ( ! current_user_can('manage_options') ) wp_die('Forbidden');
    check_admin_referer('exame_delete_term');

    $id = sanitize_text_field( $_POST['term_id'] ?? '' );

    if ( $id !== '' ) {
        exame_terms_delete($id);
    }

    wp_safe_redirect( wp_get_referer() ?: admin_url('admin.php?page=exame-terms') );
    exit;
});