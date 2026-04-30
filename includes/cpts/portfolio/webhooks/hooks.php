<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * CREATE: primeira vez que vira publish
 */
add_action('transition_post_status', function ($new, $old, $post) {
  if ( ! $post instanceof WP_Post ) return;
  if ( $post->post_type !== 'exame_portfolio' ) return;

  // evita revision/autosave
  if ( wp_is_post_revision($post->ID) || wp_is_post_autosave($post->ID) ) return;

  // create = quando entra em publish vindo de qualquer outro status
  if ( $new === 'publish' && $old !== 'publish' ) {
    exame_portfolio_webhook_dispatch('create', (int) $post->ID, $post);
  }
}, 10, 3);

/**
 * UPDATE: mudanças com post já publicado
 */
add_action('post_updated', function ($post_id, $post_after, $post_before) {
  if ( ! $post_after instanceof WP_Post || ! $post_before instanceof WP_Post ) return;
  if ( $post_after->post_type !== 'exame_portfolio' ) return;

  if ( wp_is_post_revision($post_id) || wp_is_post_autosave($post_id) ) return;

  // Só quando continua publicado (evita update em rascunho)
  if ( $post_before->post_status === 'publish' && $post_after->post_status === 'publish' ) {
    exame_portfolio_webhook_dispatch('update', (int) $post_id, $post_after);
  }
}, 10, 3);

/**
 * DELETE: quando manda pra lixeira (mais comum no admin)
 */
add_action('trashed_post', function ($post_id) {
  $post = get_post($post_id);
  if ( ! $post instanceof WP_Post ) return;
  if ( $post->post_type !== 'exame_portfolio' ) return;

  exame_portfolio_webhook_dispatch('delete', (int) $post_id, $post);
}, 10, 1);

/**
 * DELETE (definitivo): quando remove permanentemente
 */
add_action('before_delete_post', function ($post_id) {
  $post = get_post($post_id);
  if ( ! $post instanceof WP_Post ) return;
  if ( $post->post_type !== 'exame_portfolio' ) return;

  exame_portfolio_webhook_dispatch('delete', (int) $post_id, $post);
}, 10, 1);
