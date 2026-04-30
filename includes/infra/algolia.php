<?php

/**
 * BEGIN -> Algolia config
 * Aquela boa e velha gambiarra temporária
 * 
 */
add_filter('algolia_searchable_post_types', function ($post_types) {
    return $post_types; // só pra garantir que seu CPT tá aqui
});


// Slug e ACF
add_filter('algolia_searchable_post_shared_attributes', function ($attributes, $post) {

    $attributes['slug'] = $post->post_name;

    if (function_exists('get_fields')) {
        $attributes['acf'] = get_fields($post->ID);
    }

    return $attributes;

}, 10, 2);

// Meta fields e rank math seo
// add_filter('algolia_searchable_post_shared_attributes', function ($attributes, $post) {

//   $id ==  (int) $post->ID;

//     if (class_exists('\RankMath\Helper')) {

//         $attributes['seo'] = [
//             'title'       => exame_rankmath_parse_vars(get_post_meta($id, 'rank_math_title', true), $id),
//             'description' => exame_rankmath_parse_vars(get_post_meta($id, 'rank_math_description', true), $id),
//             'keywords'    => get_post_meta($id, 'rank_math_focus_keyword', true),
//         ];

//     }

//     return $attributes;

// }, 10, 2);

/**
 * END -> Algolia config
 */