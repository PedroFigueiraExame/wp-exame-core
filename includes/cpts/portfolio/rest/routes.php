<?php
if ( ! defined('ABSPATH') ) exit;

add_action('rest_api_init', function () {
  $cfg = require __DIR__ . '/../config.php';
  if ( empty($cfg['rest']['enabled']) ) return;

  $ns   = $cfg['rest']['namespace'];
  $base = $cfg['rest']['base'];

  $args = [
    'lang' => exame_rest_arg_lang(),
    'page' => [
      'description' => 'Número da página atual',
      'type'        => 'integer',
      'default'     => 1,
      'sanitize_callback' => 'absint',
    ],
    'limit' => [
      'description' => 'Quantidade de itens por página',
      'type'        => 'integer',
      'default'     => 10,
      'sanitize_callback' => 'absint',
    ],
    'categories' => [
      'description' => 'Lista de slugs OU IDs (separadas por vírgula)',
      'type'        => 'string',
      'required'    => false,
      'sanitize_callback' => 'sanitize_text_field',
    ],
    'operator' => [
      'description' => 'Operador lógico entre categorias (and/or)',
      'type'        => 'string',
      'enum'        => ['and', 'or'],
      'default'     => 'or',
      'sanitize_callback' => 'sanitize_key',
    ],
    'exclude' => [
      'description' => 'Lista de IDs para excluir (separados por vírgula)',
      'type'        => 'string',
      'required'    => false,
      'sanitize_callback' => 'sanitize_text_field',
    ],
    'post_parent' => [
      'description' => '0 = apenas pais, "any" = todos, número = filhos de um pai',
      'type'        => 'string',
      'default'     => '0',
      'required'    => false,
      'sanitize_callback' => 'sanitize_text_field',
    ],
    'orderby' => [
      'description' => 'Campo de ordenação: date, title, menu_order',
      'type'        => 'string',
      'enum'        => ['date', 'title', 'menu_order'],
      'default'     => 'date',
      'sanitize_callback' => 'sanitize_key',
    ],
    'order' => [
      'description' => 'Direção: asc ou desc',
      'type'        => 'string',
      'enum'        => ['asc', 'desc'],
      'default'     => 'desc',
      'sanitize_callback' => 'sanitize_key',
    ],
  ];

  // Padrão: GET /{base}
  register_rest_route($ns, '/' . $base, [
    'methods'  => WP_REST_Server::READABLE,
    'callback' => 'exame_portfolio_get_list',
    'permission_callback' => '__return_true',
    'args' => $args,
  ]);

  // Lista: Compat: GET /{base}/list
  register_rest_route($ns, '/' . $base . '/list', [
    'methods'  => WP_REST_Server::READABLE,
    'callback' => 'exame_portfolio_get_list',
    'permission_callback' => '__return_true',
    'args' => $args,
  ]);

  // SINGLE por ID: /portfolio/id/123?lang=pt-br
  register_rest_route($ns, '/' . $base . '/id/(?P<id>\d+)', [
    'methods'  => WP_REST_Server::READABLE,
    'callback' => 'exame_portfolio_get_single',
    'permission_callback' => '__return_true',
    'args' => [
      'id' => [
        'sanitize_callback' => 'absint',
        'validate_callback' => function ($param) {
          return is_numeric($param) && (int) $param > 0;
        },
      ],
      'lang' => exame_rest_arg_lang(),
    ],
  ]);

  // SINGLE por SLUG: /portfolio/slug/1945?lang=pt-br
  register_rest_route($ns, '/' . $base . '/slug/(?P<slug>[^\/]+)', [
    'methods'  => WP_REST_Server::READABLE,
    'callback' => 'exame_portfolio_get_single_by_slug',
    'permission_callback' => '__return_true',
    'args' => [
      'slug' => [
        'sanitize_callback' => 'sanitize_title',
      ],
      'lang' => exame_rest_arg_lang(),
    ],
  ]);
});
