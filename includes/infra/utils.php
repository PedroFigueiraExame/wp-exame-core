<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Empacota datas do post em GMT:
 * created/updated com ts (Unix seconds) + at (ISO 8601).
 */
function exame_date_pack(int $post_id): array {
  return [
    'created' => [
      'ts' => (int) get_post_time('U', true, $post_id),
      'at' => (string) get_post_time('c', true, $post_id),
    ],
    'updated' => [
      'ts' => (int) get_post_modified_time('U', true, $post_id),
      'at' => (string) get_post_modified_time('c', true, $post_id),
    ],
  ];
}



/**
 * Troca o idioma atual (WPML) se um lang válido for informado.
 * Retorna o lang final (string) ou null.
 */
function exame_maybe_switch_lang($lang): ?string {
  if ( ! is_string($lang) ) return null;

  $lang = trim($lang);
  if ($lang === '') return null;

  // Sanitiza "pt-br", "en", "es" etc.
  $lang = sanitize_text_field($lang);

  /**
   * Se WPML estiver ativo, troca.
   * do_action existe sempre, mas o hook só terá efeito se WPML estiver instalado.
   */
  do_action('wpml_switch_language', $lang);

  return $lang;
}

/**
 * Pega o idioma atual (WPML) se disponível.
 */
function exame_get_current_lang(): ?string {
  $lang = apply_filters('wpml_current_language', null);
  return is_string($lang) && $lang !== '' ? $lang : null;
}