<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * GET single por ID (rota: /portfolio/id/{id})
 * callback: exame_portfolio_get_single
 */
function exame_portfolio_get_single(WP_REST_Request $req) {
  $lang = exame_maybe_switch_lang($req->get_param('lang'));

  $id = (int) $req->get_param('id');
  if ( $id <= 0 ) {
    return new WP_REST_Response([
      'code'    => 'invalid_id',
      'message' => 'ID inválido.',
    ], 400);
  }

  $post = get_post($id);

  if ( ! $post instanceof WP_Post || $post->post_type !== 'exame_portfolio' || $post->post_status !== 'publish' ) {
    return new WP_REST_Response([
      'code'    => 'not_found',
      'message' => 'Case não encontrado.',
    ], 404);
  }

  $data = exame_portfolio_payload($post, [
    'lang' => $lang,
    'all' => true
  ]);

  if ( empty($data) ) {
    return new WP_REST_Response([
      'code'    => 'not_found',
      'message' => 'Case não encontrado.',
    ], 404);
  }

  return new WP_REST_Response($data, 200);
}

/**
 * GET single por SLUG (rota: /portfolio/slug/{slug})
 * callback: exame_portfolio_get_single_by_slug
 */
function exame_portfolio_get_single_by_slug(WP_REST_Request $req) {
  $lang = exame_maybe_switch_lang($req->get_param('lang'));

  $slug = (string) $req->get_param('slug');
  $slug = sanitize_title($slug);

  if ( $slug === '' ) {
    return new WP_REST_Response([
      'code'    => 'invalid_slug',
      'message' => 'Slug inválido.',
    ], 400);
  }

  $q = new WP_Query([
    'post_type'      => 'exame_portfolio',
    'name'           => $slug,
    'post_status'    => 'publish',
    'posts_per_page' => 1,
    'no_found_rows'  => true,
  ]);

  if ( ! $q->have_posts() ) {
    return new WP_REST_Response([
      'code'    => 'not_found',
      'message' => 'Case não encontrado.',
    ], 404);
  }

  $post = $q->posts[0];

  $data = exame_portfolio_payload($post, [
    'lang' => $lang,
    'all' => true
  ]);

  if ( empty($data) ) {
    return new WP_REST_Response([
      'code'    => 'not_found',
      'message' => 'Case não encontrado.',
    ], 404);
  }

  return new WP_REST_Response($data, 200);
}


/**
 * GET list (rota: /portfolio ou /portfolio/list)
 * callback: exame_portfolio_get_single_by_slug
 */
function exame_portfolio_get_list(WP_REST_Request $request) {
  $page  = max(1, (int) $request->get_param('page'));
  $limit = max(1, (int) $request->get_param('limit'));

  $lang = exame_maybe_switch_lang($request->get_param('lang'));
  $categories_param  = (string) $request->get_param('categories');
  $exclude_param     = (string) $request->get_param('exclude');
  $post_parent_param = (string) $request->get_param('post_parent');

  $operator_raw = strtolower((string) $request->get_param('operator'));
  $operator     = ($operator_raw === 'and') ? 'AND' : 'OR';

  $orderby = sanitize_key((string) $request->get_param('orderby'));
  $order   = strtoupper(sanitize_key((string) $request->get_param('order')));

  // segurança extra (mesmo com enum no args)
  $allowed_orderby = ['date', 'title', 'menu_order'];
  if ( ! in_array($orderby, $allowed_orderby, true) ) $orderby = 'date';

  $allowed_order = ['ASC', 'DESC'];
  if ( ! in_array($order, $allowed_order, true) ) $order = 'DESC';

  // Exclude
  $exclude_ids = [];
  if ( $exclude_param !== '' ) {
    $exclude_ids = array_values(array_filter(array_map('absint', explode(',', $exclude_param))));
  }

  // 🏷️ Categorias (aceita slugs e IDs misturados)
  $tax_query = [];
  if ( $categories_param !== '' ) {
    $tokens = array_values(array_filter(array_map('trim', explode(',', $categories_param))));

    $ids   = [];
    $slugs = [];

    foreach ($tokens as $t) {
      if ($t === '') continue;
      if (ctype_digit($t)) $ids[] = (int) $t;
      else $slugs[] = sanitize_title($t);
    }

    $valid_terms = [];

    if ( ! empty($ids) ) {
      $found = get_terms([
        'taxonomy'   => 'exame_port_cat',
        'include'    => array_unique($ids),
        'fields'     => 'ids',
        'hide_empty' => false,
      ]);
      if ( ! is_wp_error($found) && ! empty($found) ) {
        $valid_terms = array_merge($valid_terms, $found);
      }
    }

    if ( ! empty($slugs) ) {
      $found = get_terms([
        'taxonomy'   => 'exame_port_cat',
        'slug'       => array_unique($slugs),
        'fields'     => 'ids',
        'hide_empty' => false,
      ]);
      if ( ! is_wp_error($found) && ! empty($found) ) {
        $valid_terms = array_merge($valid_terms, $found);
      }
    }

    $valid_terms = array_values(array_unique(array_map('absint', $valid_terms)));

    if ( ! empty($valid_terms) ) {
      if ($operator === 'AND') {
        $tax_query = ['relation' => 'AND'];
        foreach ($valid_terms as $term_id) {
          $tax_query[] = [
            'taxonomy'         => 'exame_port_cat',
            'field'            => 'term_id',
            'terms'            => $term_id,
            'include_children' => false,
          ];
        }
      } else {
        $tax_query[] = [
          'taxonomy' => 'exame_port_cat',
          'field'    => 'term_id',
          'terms'    => $valid_terms,
          'operator' => 'IN',
        ];
      }
    } else {
      // Mantém seu comportamento antigo: se filtro veio mas não tem termos válidos, não retorna nada
      $tax_query[] = [
        'taxonomy' => 'exame_port_cat',
        'field'    => 'term_id',
        'terms'    => [0],
        'operator' => 'IN',
      ];
    }
  }

  // 🔎 Query principal
  $query_args = [
    'post_type'      => 'exame_portfolio',
    'post_status'    => 'publish',
    'posts_per_page' => $limit,
    'paged'          => $page,
    'orderby'        => $orderby,
    'order'          => $order,
  ];

  if ( ! empty($tax_query) ) {
    $query_args['tax_query'] = $tax_query;
  }

  // post_parent (0 = apenas pais, any = todos, número = filhos de um pai específico)
  if ( $post_parent_param !== 'any' ) {
    $query_args['post_parent'] = (int) $post_parent_param;
  }

  if ( ! empty($exclude_ids) ) {
    $query_args['post__not_in'] = $exclude_ids;
  }

  $query = new WP_Query($query_args);

  $items = [];
  foreach ($query->posts as $post) {
    $payload = exame_portfolio_payload($post, [
      'lang' => $lang,
      'all'  => false,
    ]);

    if ($payload) $items[] = $payload;
  }

  $resume = exame_rest_resume_from_query($query, $page, $limit);

  return exame_rest_list_response($items, $resume, null, 200);
}