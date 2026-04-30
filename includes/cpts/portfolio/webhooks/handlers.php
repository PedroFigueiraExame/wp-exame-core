<?php
if ( ! defined('ABSPATH') ) exit;

function exame_portfolio_webhook_dispatch(string $event, int $post_id, ?WP_Post $post = null): void {
  $cfg = require __DIR__ . '/../config.php';
  if ( empty($cfg['webhooks']['enabled']) ) return;

  $post = $post instanceof WP_Post ? $post : get_post($post_id);
  if ( ! $post instanceof WP_Post ) return;

  // URLs cadastradas no teu store (ajusta o nome da função conforme seu infra/webhooks-store.php)
  $endpoints = exame_webhooks_get_endpoints('exame_portfolio'); // <- implemente/ajuste
  if ( empty($endpoints) ) return;

  $send_translations = ! empty($cfg['webhooks']['send_translations']);

  if ( $send_translations ) {
    $map = exame_wpml_get_translation_map($post_id, 'exame_portfolio'); // [lang => id]
    if ( empty($map) ) {
      // fallback: manda só o atual
      exame_portfolio_webhook_send_to_endpoints($endpoints, $event, $post_id, null);
      return;
    }

    $prev_lang = function_exists('exame_get_current_lang') ? exame_get_current_lang() : null;

    foreach ($map as $lang => $translated_id) {
      // troca idioma (WPML)
      if ( function_exists('exame_maybe_switch_lang') ) {
        exame_maybe_switch_lang($lang);
      } else {
        do_action('wpml_switch_language', $lang);
      }

      exame_portfolio_webhook_send_to_endpoints($endpoints, $event, (int) $translated_id, $lang);
    }

    // restaura idioma anterior
    if ( $prev_lang ) {
      do_action('wpml_switch_language', $prev_lang);
    }
  } else {
    // só o item afetado
    $lang = apply_filters('wpml_current_language', null);
    $lang = is_string($lang) ? $lang : null;

    exame_portfolio_webhook_send_to_endpoints($endpoints, $event, $post_id, $lang);
  }
}

function exame_portfolio_webhook_send_to_endpoints(array $endpoints, string $event, int $post_id, ?string $lang): void {
  $post = get_post($post_id);
  if ( ! $post instanceof WP_Post ) return;

  // payload completo
  $item = exame_portfolio_payload($post, [
    'all'  => true,
    'lang' => $lang,
  ]);

  $payload = [
    'event'    => $event,                 // create|update|delete
    'post_type'=> $post->post_type,
    'lang'     => $lang,
    'item'     => $item,                  // payload completo
    'sent_at'  => gmdate('c'),
  ];

  foreach ($endpoints as $ep) {
    $url   = $ep['url'] ?? '';
    $token = $ep['token'] ?? '';

    if ( ! $url || ! $token ) continue;

    // sender central (ajusta pro nome que você tiver no infra/http.php)
    exame_send_webhook($url, $token, $payload);
  }
}

/**
 * WPML: retorna [lang => post_id] do grupo de traduções do post.
 */
function exame_wpml_get_translation_map(int $post_id, string $post_type): array {
  // Se WPML não existir, retorna vazio
  if ( ! has_filter('wpml_element_trid') || ! has_filter('wpml_get_element_translations') ) {
    return [];
  }

  $type = 'post_' . $post_type;

  $trid = apply_filters('wpml_element_trid', null, $post_id, $type);
  if ( ! $trid ) return [];

  $translations = apply_filters('wpml_get_element_translations', null, $trid, $type);
  if ( ! is_array($translations) ) return [];

  $out = [];
  foreach ($translations as $t) {
    // WPML costuma retornar objetos com element_id e language_code
    $lang = is_object($t) ? ($t->language_code ?? null) : ($t['language_code'] ?? null);
    $id   = is_object($t) ? ($t->element_id ?? null)    : ($t['element_id'] ?? null);

    if ( is_string($lang) && $lang !== '' && is_numeric($id) ) {
      $out[$lang] = (int) $id;
    }
  }

  return $out;
}
