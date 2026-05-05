<?php
if ( ! defined('ABSPATH') ) exit;

add_action('exame_curate_terms', 'exame_run_terms_curation');

function exame_run_terms_curation(): void {
    $raw_terms = exame_get_terms_option();
    if ( empty($raw_terms) ) return;

    $curated = exame_gemini_curate_terms($raw_terms);
    if ( $curated === null ) return;

    $now             = time();
    $existing        = exame_get_curated_terms();
    $existing_by_key = [];

    foreach ( $existing as $item ) {
        $ids = $item['source_ids'] ?? [];
        sort($ids);
        $existing_by_key[ implode(',', $ids) ] = $item;
    }

    $result = [];
    foreach ( $curated as $item ) {
        if ( empty($item['value']) ) continue;

        $source_ids      = $item['source_ids'] ?? [];
        $relevance_score = isset($item['relevance_score']) ? (int) $item['relevance_score'] : 5;
        $relevance_score = max(1, min(10, $relevance_score));

        sort($source_ids);
        $key   = implode(',', $source_ids);
        $count = count($source_ids);

        if ( isset($existing_by_key[$key]) ) {
            $entry                    = $existing_by_key[$key];
            $entry['value']           = $item['value'];
            $entry['count']           = $count;
            $entry['relevance_score'] = $relevance_score;
            $entry['updated_at']      = $now;
        } else {
            $entry = [
                'id'              => substr( bin2hex( random_bytes(8) ), 0, 12 ),
                'value'           => $item['value'],
                'source_ids'      => $source_ids,
                'count'           => $count,
                'relevance_score' => $relevance_score,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }

        $result[] = $entry;
    }

    // Ordena por count DESC, depois relevance_score DESC
    usort($result, function ($a, $b) {
        if ( $b['count'] !== $a['count'] ) return $b['count'] - $a['count'];
        return $b['relevance_score'] - $a['relevance_score'];
    });

    // Mantém no máximo 30 termos
    $result = array_slice($result, 0, 30);

    exame_save_curated_terms($result);
}