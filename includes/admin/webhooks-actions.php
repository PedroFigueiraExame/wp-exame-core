<?php
if ( ! defined('ABSPATH') ) exit;

add_action('admin_post_exame_save_webhook', function () {
  if ( ! current_user_can('manage_options') ) wp_die('Forbidden');
  check_admin_referer('exame_save_webhook');

  $post_type = sanitize_key($_POST['post_type'] ?? '');
  $label     = sanitize_text_field($_POST['label'] ?? '');
  $url       = esc_url_raw($_POST['url'] ?? '');

  if ( ! $post_type || ! $url ) {
    wp_safe_redirect(wp_get_referer() ?: admin_url());
    exit;
  }

  $all = get_option('exame_core_webhooks', []);
  if ( ! is_array($all) ) $all = [];

  $endpoint = [
    'id'         => substr(bin2hex(random_bytes(8)), 0, 12),
    'label'      => $label ?: 'default',
    'url'        => $url,
    'token'      => bin2hex(random_bytes(24)),
    'created_at' => time(),
  ];

  $all[$post_type]['endpoints'] = $all[$post_type]['endpoints'] ?? [];
  if ( ! is_array($all[$post_type]['endpoints']) ) $all[$post_type]['endpoints'] = [];

  $all[$post_type]['endpoints'][] = $endpoint;

  update_option('exame_core_webhooks', $all, false);

  wp_safe_redirect(wp_get_referer() ?: admin_url());
  exit;
});

add_action('admin_post_exame_regen_token', function () {
  if ( ! current_user_can('manage_options') ) wp_die('Forbidden');
  check_admin_referer('exame_regen_token');

  $post_type   = sanitize_key($_POST['post_type'] ?? '');
  $endpoint_id = sanitize_text_field($_POST['endpoint_id'] ?? '');

  $all = get_option('exame_core_webhooks', []);
  if ( ! is_array($all) ) $all = [];

  $endpoints = $all[$post_type]['endpoints'] ?? [];
  if ( ! is_array($endpoints) ) $endpoints = [];

  foreach ($endpoints as &$ep) {
    if ( ($ep['id'] ?? '') === $endpoint_id ) {
      $ep['token'] = bin2hex(random_bytes(24));
      $ep['created_at'] = time();
      break;
    }
  }

  $all[$post_type]['endpoints'] = $endpoints;
  update_option('exame_core_webhooks', $all, false);

  wp_safe_redirect(wp_get_referer() ?: admin_url());
  exit;
});

add_action('admin_post_exame_delete_endpoint', function () {
  if ( ! current_user_can('manage_options') ) wp_die('Forbidden');
  check_admin_referer('exame_delete_endpoint');

  $post_type   = sanitize_key($_POST['post_type'] ?? '');
  $endpoint_id = sanitize_text_field($_POST['endpoint_id'] ?? '');

  $all = get_option('exame_core_webhooks', []);
  if ( ! is_array($all) ) $all = [];

  $endpoints = $all[$post_type]['endpoints'] ?? [];
  if ( is_array($endpoints) ) {
    $all[$post_type]['endpoints'] = array_values(array_filter($endpoints, function ($ep) use ($endpoint_id) {
      return ($ep['id'] ?? '') !== $endpoint_id;
    }));
  }

  update_option('exame_core_webhooks', $all, false);

  wp_safe_redirect(wp_get_referer() ?: admin_url());
  exit;
});
