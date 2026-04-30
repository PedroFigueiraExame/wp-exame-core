<?php
if ( ! defined('ABSPATH') ) exit;

// Desativa o editor de blocos (Gutenberg) para posts e páginas
add_filter('use_block_editor_for_post_type', function ($use_block_editor, $post_type) {
  return false;
}, 10, 2);

// (Opcional) desativa widgets em blocos
add_filter('use_widgets_block_editor', '__return_false');


// add_filter('use_block_editor_for_post_type', function ($use_block_editor, $post_type) {
//   $disabled = [
//     'exame_portfolio',
//     'exame_services',
//     // ...
//   ];

//   return in_array($post_type, $disabled, true) ? false : $use_block_editor;
// }, 10, 2);
