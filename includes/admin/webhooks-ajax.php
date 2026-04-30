<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * AJAX: PREPARE (gera token, NÃO salva ainda)
 * action: exame_webhook_prepare_endpoint
 */
add_action('wp_ajax_exame_webhook_prepare_endpoint', function () {

  if ( ! current_user_can('manage_options') ) {
    wp_send_json_error(['message' => __('Acesso negado.', 'httfox')], 403);
  }

  check_ajax_referer('exame_webhook_prepare');

  $post_type = sanitize_key($_POST['post_type'] ?? '');
  $label     = sanitize_text_field($_POST['label'] ?? '');
  $url_raw   = (string) ($_POST['url'] ?? '');

  // Valida post_type permitido
  if ( ! $post_type || ! in_array($post_type, exame_allowed_webhook_post_types(), true) ) {
    wp_send_json_error(['message' => __('Post type inválido.', 'httfox')], 400);
  }

  // Valida URL (permite localhost só em local/dev, se você implementou assim)
  $url = exame_validate_webhook_url($url_raw);
  if ( ! $url ) {
    wp_send_json_error(['message' => __('URL inválida.', 'httfox')], 400);
  }

  // Token gerado aqui (não salva ainda)
  $token = exame_generate_token();

  wp_send_json_success([
    'post_type' => $post_type,
    'label'     => $label ?: 'default',
    'url'       => $url,
    'token'     => $token,
  ]);
});


/**
 * AJAX: COMMIT (salva no banco)
 * action: exame_webhook_commit_endpoint
 */
add_action('wp_ajax_exame_webhook_commit_endpoint', function () {

  if ( ! current_user_can('manage_options') ) {
    wp_send_json_error(['message' => __('Acesso negado.', 'httfox')], 403);
  }

  check_ajax_referer('exame_webhook_commit');

  $post_type = sanitize_key($_POST['post_type'] ?? '');
  $label     = sanitize_text_field($_POST['label'] ?? '');
  $url_raw   = (string) ($_POST['url'] ?? '');
  $token     = sanitize_text_field($_POST['token'] ?? '');

  // Valida post_type permitido
  if ( ! $post_type || ! in_array($post_type, exame_allowed_webhook_post_types(), true) ) {
    wp_send_json_error(['message' => __('Post type inválido.', 'httfox')], 400);
  }

  // Valida URL
  $url = exame_validate_webhook_url($url_raw);
  if ( ! $url ) {
    wp_send_json_error(['message' => __('URL inválida.', 'httfox')], 400);
  }

  // Valida token (48 hex chars, se você usa bin2hex(random_bytes(24)))
  if ( ! preg_match('/^[a-f0-9]{48}$/i', $token) ) {
    wp_send_json_error(['message' => __('Token inválido.', 'httfox')], 400);
  }

  // Lê store atual
  $all = exame_get_webhooks_option();

  $endpoints = $all[$post_type]['endpoints'] ?? [];
  if ( ! is_array($endpoints) ) $endpoints = [];

  // (Opcional) evita URL duplicada por CPT
  foreach ($endpoints as $ep) {
    if ( isset($ep['url']) && $ep['url'] === $url ) {
      wp_send_json_error(['message' => __('Essa URL já está cadastrada.', 'httfox')], 409);
    }
  }

  $endpoints[] = [
    'id'         => exame_generate_id(),
    'label'      => $label ?: 'default',
    'url'        => $url,
    'token'      => $token,
    'created_at' => time(),
  ];

  $all[$post_type]['endpoints'] = $endpoints;

  // Salva
  exame_save_webhooks_option($all);

  wp_send_json_success(['saved' => true]);
});



add_action('admin_enqueue_scripts', function () {
  $page = isset($_GET['page']) ? sanitize_key($_GET['page']) : '';
  if (strpos($page, 'httfox-webhooks-') !== 0) return;

  wp_enqueue_script('jquery-ui-dialog');
  wp_enqueue_style('wp-jquery-ui-dialog');

  wp_enqueue_script(
    'httfox-webhooks-admin',
    plugins_url('assets/admin/webhooks-admin.js', EXAME_CORE_MAIN_FILE),
    ['jquery', 'jquery-ui-dialog'],
    EXAME_CORE_VERSION,
    true
  );

  wp_localize_script('httfox-webhooks-admin', 'EXAME_WEBHOOKS', [
    'ajaxUrl' => admin_url('admin-ajax.php'),
    'noncePrepare' => wp_create_nonce('exame_webhook_prepare'),
    'nonceCommit'  => wp_create_nonce('exame_webhook_commit'),
    'i18n' => [
      'title' => __('Copie o token', 'httfox'),
      'copyAndSave' => __('Copiar e salvar', 'httfox'),
      'cancel' => __('Cancelar', 'httfox'),
      'savedReload' => __('Salvo! Recarregando…', 'httfox'),
      'copyFailed' => __('Falha ao copiar. Copie manualmente e tente novamente.', 'httfox'),
    ],
  ]);
});
