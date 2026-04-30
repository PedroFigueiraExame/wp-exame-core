<?php

function exame_rankmath_decode_text( $text ) {
  $text = (string) $text;
  // converte &ndash; -> – , &amp; -> &, etc
  $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
  return trim($text);
}

function exame_rankmath_get_sep() {
  $sep = '—';

  $opt = get_option('rank-math-options-titles');
  if ( is_array($opt) && ! empty($opt['title_separator']) ) {
    $sep = (string) $opt['title_separator'];
  }

  $sep = apply_filters('rank_math/settings/title_separator', $sep);

  // ✅ importante: decodifica caso venha "&ndash;"
  return exame_rankmath_decode_text($sep);
}

function exame_rankmath_parse_vars( $template, $post_id ) {
  $template = (string) $template;
  if ( $template === '' ) return '';

  $post_obj = get_post((int) $post_id);
  if ( ! $post_obj instanceof WP_Post ) {
    return exame_rankmath_decode_text($template);
  }

  // Pre-replace dos globais (sep/sitename)
  $template = strtr($template, [
    '%sep%'      => exame_rankmath_get_sep(),
    '%sitename%' => (string) get_bloginfo('name'),
    '%sitedesc%' => (string) get_bloginfo('description'),
  ]);

  if ( class_exists('\RankMath\Helper') && method_exists('\RankMath\Helper', 'replace_vars') ) {
    global $post;
    $old_post = $post ?? null;
    $post = $post_obj;

    setup_postdata($post_obj);

    $out = \RankMath\Helper::replace_vars($template, $post_obj);

    wp_reset_postdata();
    $post = $old_post;

    // ✅ aqui resolve o teu caso (&ndash;)
    return exame_rankmath_decode_text($out);
  }

  return exame_rankmath_decode_text($template);
}
