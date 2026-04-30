<?php

return [
  'post_type' => 'exame_portfolio',
  'slug'      => 'portfolio',

  // args como callback (pra não traduzir cedo demais)
  'args' => function () {
    $plural   = __('Portfólio', 'httfox');
    $singular = __('Case', 'httfox');

    $labels = [
      'name'                  => $plural,
      'singular_name'         => $singular,
      'menu_name'             => $plural,

      'add_new'               => __('Adicionar novo', 'httfox'),
      'add_new_item'          => sprintf(__('Adicionar novo %s', 'httfox'), $singular),
      'edit_item'             => sprintf(__('Editar %s', 'httfox'), $singular),
      'new_item'              => sprintf(__('Novo %s', 'httfox'), $singular),
      'view_item'             => sprintf(__('Ver %s', 'httfox'), $singular),
      'view_items'            => sprintf(__('Ver %s', 'httfox'), $plural),

      'search_items'          => sprintf(__('Buscar %s', 'httfox'), $plural),
      'not_found'             => sprintf(__('Nenhum %s encontrado', 'httfox'), $singular),
      'not_found_in_trash'    => sprintf(__('Nenhum %s encontrado na lixeira', 'httfox'), $singular),

      'all_items'             => sprintf(__('Todos os %s', 'httfox'), $plural),
      'archives'              => sprintf(__('Arquivos de %s', 'httfox'), $singular),
      'attributes'            => sprintf(__('Atributos de %s', 'httfox'), $singular),
      'insert_into_item'      => sprintf(__('Inserir em %s', 'httfox'), $singular),
      'uploaded_to_this_item' => sprintf(__('Enviado para este %s', 'httfox'), $singular),
    ];

    return [
      // você nem precisa de "label" se já tem "labels"
      'labels'              => $labels,
      'public'              => true,
      'show_in_rest'        => true,
      'has_archive'         => false,
      'rewrite'             => [ 'slug' => 'portfolio', 'with_front' => false ],
      'supports'            => [ 'title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'page-attributes' ],
      'menu_icon'           => 'dashicons-portfolio',
      'capability_type'     => 'post',
      'publicly_queryable'  => true,
      'show_ui'             => true,
      'show_in_menu'        => true,
      'show_in_nav_menus'   => true,
      'exclude_from_search' => false,
      'map_meta_cap'        => true,
      'hierarchical'        => true,
      'query_var'           => true,
      'menu_position'       => 20,

      // REST nativo do WP (wp/v2)
      'rest_base'           => 'portfolio',
      'rest_controller_class' => 'WP_REST_Posts_Controller',
      'rest_namespace'      => 'wp/v2',

      // esses 2 não são necessários/úteis aqui, mas não quebram:
      // 'delete_with_user' => false,
      // 'can_export' => false,
    ];
  },

  // API headless (tua) — ok manter separado
  'rest' => [
    'enabled'   => true,
    'namespace' => 'httfox/v1',
    'base'      => 'portfolio',
  ],
  'webhooks' => [
    'enabled' => true,
    
    // true = quando um item muda, você dispara webhooks para TODAS as traduções
    // false = só dispara para o post/idioma afetado
    'send_translations' => true,
  ],
];
