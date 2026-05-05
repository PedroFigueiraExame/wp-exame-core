<?php
if ( ! defined('ABSPATH') ) exit;

add_action('rest_api_init', function () {

    register_rest_route('exame/v1', '/terms', [
        [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => 'exame_terms_rest_list',
            'permission_callback' => '__return_true',
        ],
        [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => 'exame_terms_rest_create',
            'permission_callback' => '__return_true',
            'args'                => [
                'value' => [
                    'required'          => true,
                    'type'              => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                ],
            ],
        ],
    ]);

});

function exame_terms_rest_list(): WP_REST_Response {
    $terms = exame_get_terms_option();

    return exame_rest_list_response($terms, [
        'total' => count($terms),
        'pages' => 1,
        'limit' => count($terms),
        'page'  => 1,
    ]);
}

function exame_terms_rest_create(WP_REST_Request $request): WP_REST_Response {
    $value = trim( $request->get_param('value') );

    if ( $value === '' ) {
        return new WP_REST_Response(['error' => 'O campo value é obrigatório.'], 400);
    }

    $term = exame_terms_create($value);

    if ( ! wp_next_scheduled('exame_curate_terms') ) {
        wp_schedule_single_event( time() + HOUR_IN_SECONDS, 'exame_curate_terms' );
        spawn_cron();
    }

    return new WP_REST_Response($term, 201);
}