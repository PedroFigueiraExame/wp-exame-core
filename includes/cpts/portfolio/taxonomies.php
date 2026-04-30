<?php
if ( ! defined('ABSPATH') ) exit;

add_action('init', function () {

  $cfg  = require __DIR__ . '/config.php';

  $labels = [
    'name'              => __('Categorias do Portfólio', 'httfox'),
    'singular_name'     => __('Categoria do Portfólio', 'httfox'),
    'search_items'      => __('Buscar categorias', 'httfox'),
    'all_items'         => __('Todas as categorias', 'httfox'),
    'edit_item'         => __('Editar categoria', 'httfox'),
    'update_item'       => __('Atualizar categoria', 'httfox'),
    'add_new_item'      => __('Adicionar nova categoria', 'httfox'),
    'new_item_name'     => __('Nome da nova categoria', 'httfox'),
    'menu_name'         => __('Categorias de portfólio', 'httfox'),
  ];

  register_taxonomy('exame_port_cat', [$cfg['post_type']], [
    'labels'            => $labels,
    'public'            => true,
    'hierarchical'      => true,  // true = “categorias”, false = “tags”
    'show_ui'           => true,
    'show_admin_column' => true,
    'show_in_rest'      => true,
    'rewrite'           => [
      'slug'       => 'portfolio-categoria',
      'with_front' => false,
    ],
  ]);

}, 10);
