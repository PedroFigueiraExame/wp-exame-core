<?php
if ( ! defined('ABSPATH') ) exit;

add_action('init', function () {
  $cfg  = require __DIR__ . '/config.php';
  $args = is_callable($cfg['args'] ?? null) ? ($cfg['args'])() : ($cfg['args'] ?? []);

  // opcional: garantir slug vindo do config
  if ( ! empty($cfg['slug']) ) {
    $args['rewrite'] = [ 'slug' => $cfg['slug'], 'with_front' => false ];
  }

  register_post_type($cfg['post_type'], $args);
}, 10);
