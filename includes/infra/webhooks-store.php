<?php
if ( ! defined('ABSPATH') ) exit;

function exame_allowed_webhook_post_types(): array {
  return [
    'exame_portfolio',
    // adicione outros CPTs aqui
  ];
}

function exame_get_webhooks_option(): array {
  $opt = get_option('exame_core_webhooks', []);
  return is_array($opt) ? $opt : [];
}

function exame_save_webhooks_option(array $data): void {
  update_option('exame_core_webhooks', $data, false); // autoload=no
}

if (!function_exists('exame_webhooks_get_endpoints')) {
  function exame_webhooks_get_endpoints(string $post_type): array {
    $all = exame_get_webhooks_option();
    $eps = $all[$post_type]['endpoints'] ?? [];
    return is_array($eps) ? $eps : [];
  }
}

function exame_generate_token(): string {
  return bin2hex(random_bytes(24));
}

function exame_generate_id(): string {
  return substr(bin2hex(random_bytes(8)), 0, 12);
}

function exame_validate_webhook_url(string $url): string {
  $url = esc_url_raw($url);
  if ( ! $url ) return '';

  $parts = wp_parse_url($url);
  if ( empty($parts['scheme']) || ! in_array($parts['scheme'], ['http','https'], true) ) return '';
  if ( empty($parts['host']) ) return '';

  return $url;
}
