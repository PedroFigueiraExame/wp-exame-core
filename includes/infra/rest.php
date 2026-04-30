<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Troca o prefixo base do REST do WP:
 * /wp-json/  -> /SEU_PREFIXO/
 *
 * Ex: https://site.com/exame_api/...
 */
add_filter('rest_url_prefix', function () {
  return defined('EXAME_REST_URL_PREFIX') ? EXAME_REST_URL_PREFIX : 'wp-json';
});

/**
 * Retorno padrão de LISTA:
 * { items: [], resume: {...}, error: { message: string|null } }
 */
function exame_rest_list_response(array $items, array $resume = [], ?string $error_message = null, int $status = 200) {
  $default_resume = [
    'total' => 0,
    'pages' => 0,
    'limit' => 10,
    'page'  => 1,
  ];

  $has_items = ! empty($items);
  $has_error = $error_message || $status !== 200 ? $error_message || 'Has any error' : false;

  if (! $has_items) {
    $error_message = __('Nenhum item encontrado.', 'httfox');
  }

  $payload = [
    'items'  => array_values($items),
    'resume' => wp_parse_args($resume, $default_resume),
    'error'  => [
      'has_error' => $has_error,
      'message'   => $error_message,
    ],
  ];

  return new WP_REST_Response($payload, $status);
}

/**
 * Helper pra resume vindo de WP_Query.
 */
function exame_rest_resume_from_query(WP_Query $q, int $page, int $limit): array {
  return [
    'total' => (int) $q->found_posts,
    'pages' => (int) $q->max_num_pages,
    'limit' => (int) $limit,
    'page'  => (int) $page,
  ];
}

/**
 * Padroniza o argumento de linguagem para os endpoints
 */
function exame_rest_arg_lang(): array {
  return [
    'description' => 'Código do idioma (ex: pt-br, en, es)',
    'type'        => 'string',
    'required'    => false,
    'sanitize_callback' => 'sanitize_text_field',
  ];
}
