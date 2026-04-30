<?php

function exame_portfolio_payload($post, array $opts = []) {
    $post = is_numeric($post) ? get_post((int) $post) : $post;
    if (!$post instanceof WP_Post) return null;
    if ($post->post_type !== 'exame_portfolio') return null;

    $defaults = [
        'lang'        => null,
        'all'         => false, // <-- liga modo detalhado
        'image_sizes' => ['thumbnail', 'medium', 'large', 'full'],
        'excerpt_words' => 30,
        'excerpt_more'  => '...',
    ];
    $o = wp_parse_args($opts, $defaults);

    $id   = (int) $post->ID;
    $lang = $o['lang'] ?: (has_filter('wpml_current_language') ? apply_filters('wpml_current_language', null) : null);


    // Featured
    $featured = null;
    $thumb_id = get_post_thumbnail_id($id);
    if ($thumb_id) {
        $featured = [];
        foreach ((array) $o['image_sizes'] as $size) {
            $img = wp_get_attachment_image_src($thumb_id, $size);
            if ($img) {
                $featured[$size] = [
                    'src'    => $img[0],
                    'width'  => (int) $img[1],
                    'height' => (int) $img[2],
                ];
            }
        }
    }

    // Categories (sempre)
    $categories = [];
    $cat_terms = get_the_terms($id, 'exame_port_cat');
    if ($cat_terms && !is_wp_error($cat_terms)) {
        foreach ($cat_terms as $term) {
            $categories[] = [
                'id'   => (int) $term->term_id,
                'name' => $term->name,
                'slug' => $term->slug,
                'link' => get_term_link($term),
            ];
        }
    }

    // Post parent:
    $parent_id = (int) $post->post_parent;
    $parent = null;

    if ($parent_id > 0) {
    $p = get_post($parent_id);

    if ($p instanceof WP_Post && $p->post_type === 'exame_portfolio') {
        $parent = [
        'id'    => (int) $p->ID,
        'slug'  => $p->post_name,
        'title' => html_entity_decode(get_the_title($p->ID), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'link'  => get_permalink($p),
        ];
    }
    }

    

    // Base (igual list)
    $payload = [
        'id'         => $id,
        'lang'       => $lang,
        'slug'       => $post->post_name,
        'title'      => html_entity_decode(get_the_title($id), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'excerpt'    => html_entity_decode(get_the_excerpt($id) ?: wp_trim_words(strip_tags($post->post_content), (int) $o['excerpt_words'], $o['excerpt_more']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'link'       => get_permalink($post),
		'categories' => $categories,
        'featured'   => $featured,
        'parent' => $parent, // null se não tiver
    ];

    $payload = array_merge($payload, exame_date_pack($id));

    // Se não for "all", acabou aqui (lista)
    if (empty($o['all'])) {
        return $payload;
    }

    // --------- BLOCO DETALHADO (single) ---------

    // Technologies
    $technologies = [];
    $tech_terms = get_the_terms($id, 'exame_port_tech');
    if ($tech_terms && !is_wp_error($tech_terms)) {
        foreach ($tech_terms as $term) {
            $technologies[] = [
                'id'   => (int) $term->term_id,
                'name' => $term->name,
                'slug' => $term->slug,
                'link' => get_term_link($term),
            ];
        }
    }

    // Tags
    $tags = [];
    $tag_terms = get_the_terms($id, 'exame_port_tags');
    if ($tag_terms && !is_wp_error($tag_terms)) {
        foreach ($tag_terms as $term) {
            $tags[] = [
                'id'   => (int) $term->term_id,
                'name' => $term->name,
                'slug' => $term->slug,
                'link' => get_term_link($term),
            ];
        }
    }

    // SEO (Rank Math)
    $seo = [
        'title'               => get_post_meta($id, 'rank_math_title', true),
        'description'         => get_post_meta($id, 'rank_math_description', true),
        'focus_keyword'       => get_post_meta($id, 'rank_math_focus_keyword', true),
        'og_title'            => get_post_meta($id, 'rank_math_facebook_title', true),
        'og_description'      => get_post_meta($id, 'rank_math_facebook_description', true),
        'og_image'            => get_post_meta($id, 'rank_math_facebook_image', true),
        'twitter_title'       => get_post_meta($id, 'rank_math_twitter_title', true),
        'twitter_description' => get_post_meta($id, 'rank_math_twitter_description', true),
        'twitter_image'       => get_post_meta($id, 'rank_math_twitter_image', true),
    ];

    // ACF
    $acf = null;
    if (function_exists('get_field')) {
        $acf = [
            'url_do_site' => get_field('url_do_site', $id) ?: null,
            'pdfs' => [
                'light' => [
                    'desktop' => get_field('pdf_da_pagina', $id) ?: null,
                    'mobile'  => get_field('pdf_da_pagina_mobile', $id) ?: null,
                ],
                'dark' => [
                    'desktop' => get_field('pdf_da_pagina_dark', $id) ?: null,
                    'mobile'  => get_field('pdf_da_pagina_mobile_dark', $id) ?: null,
                ],
            ],
            'videos' => [
                'light' => [
                    'desktop' => get_field('cpt_portfolio_video_desktop_light_mode', $id) ?: null,
                    'mobile'  => get_field('video_mobile_light_mode', $id) ?: null,
                ],
                'dark' => [
                    'desktop' => get_field('video_desktop_dark_mode', $id) ?: null,
                    'mobile'  => get_field('video_mobile_dark_mode', $id) ?: null,
                ],
            ],
        ];
    }

    // Merge mantendo o mesmo retorno do single
    $payload['content']      = apply_filters('the_content', $post->post_content);
    $payload['technologies'] = $technologies;
    $payload['tags']         = $tags;
    $payload['seo']          = $seo;
    $payload['acf']          = $acf;

    return $payload;
}
