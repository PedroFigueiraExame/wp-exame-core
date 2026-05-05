<?php
if ( ! defined('ABSPATH') ) exit;

add_action('rest_api_init', function () {

    register_rest_route('exame/v1', '/curated-terms', [
        'methods'             => WP_REST_Server::READABLE,
        'callback'            => 'exame_curated_terms_rest_list',
        'permission_callback' => '__return_true',
        'args'                => [
            'orderby' => [
                'required'          => false,
                'type'              => 'string',
                'default'           => 'count',
                'enum'              => [ 'count', 'relevance' ],
                'sanitize_callback' => 'sanitize_text_field',
            ],
        ],
    ]);

});

function exame_curated_terms_rest_list( WP_REST_Request $request ): WP_REST_Response {
    $orderby = $request->get_param('orderby');
    $terms   = exame_get_curated_terms();

    if ( $orderby === 'relevance' ) {
        usort($terms, function ($a, $b) {
            $diff = ($b['relevance_score'] ?? 0) - ($a['relevance_score'] ?? 0);
            return $diff !== 0 ? $diff : ($b['count'] ?? 0) - ($a['count'] ?? 0);
        });
    } else {
        usort($terms, function ($a, $b) {
            $diff = ($b['count'] ?? 0) - ($a['count'] ?? 0);
            return $diff !== 0 ? $diff : ($b['relevance_score'] ?? 0) - ($a['relevance_score'] ?? 0);
        });
    }

    $items = array_map(fn($t) => [
        'id'              => $t['id'],
        'value'           => $t['value'],
        'count'           => $t['count'] ?? 0,
        'relevance_score' => $t['relevance_score'] ?? null,
        'updated_at'      => $t['updated_at'] ?? null,
    ], $terms);

    return exame_rest_list_response($items, [
        'total' => count($items),
        'pages' => 1,
        'limit' => count($items),
        'page'  => 1,
    ]);
}