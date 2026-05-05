<?php
if ( ! defined('ABSPATH') ) exit;

add_action('wp_ajax_exame_update_term', function () {
    if ( ! current_user_can('manage_options') ) {
        wp_send_json_error(['message' => __('Acesso negado.', 'exame-core')], 403);
    }

    check_ajax_referer('exame_update_term', 'nonce');

    $id    = sanitize_text_field( $_POST['term_id'] ?? '' );
    $value = sanitize_text_field( trim( $_POST['value'] ?? '' ) );

    if ( $id === '' || $value === '' ) {
        wp_send_json_error(['message' => __('Dados inválidos.', 'exame-core')], 400);
    }

    if ( ! exame_terms_update($id, $value) ) {
        wp_send_json_error(['message' => __('Termo não encontrado.', 'exame-core')], 404);
    }

    wp_send_json_success(['id' => $id, 'value' => $value]);
});