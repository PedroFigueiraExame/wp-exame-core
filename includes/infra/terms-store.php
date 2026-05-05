<?php
if ( ! defined('ABSPATH') ) exit;

function exame_get_terms_option(): array {
    $opt = get_option('exame_core_terms', []);
    return is_array($opt) ? $opt : [];
}

function exame_save_terms_option(array $terms): void {
    update_option('exame_core_terms', array_values($terms), false);
}

function exame_terms_find_by_id(string $id): ?array {
    foreach ( exame_get_terms_option() as $term ) {
        if ( ($term['id'] ?? '') === $id ) return $term;
    }
    return null;
}

function exame_terms_create(string $value): array {
    $terms = exame_get_terms_option();
    $now   = time();

    $term = [
        'id'         => substr( bin2hex( random_bytes(8) ), 0, 12 ),
        'value'      => $value,
        'created_at' => $now,
        'updated_at' => $now,
    ];

    $terms[] = $term;

    // Mantém no máximo 100 termos, removendo os mais antigos
    if ( count($terms) > 100 ) {
        usort($terms, fn($a, $b) => ($a['created_at'] ?? 0) - ($b['created_at'] ?? 0));
        $terms = array_slice($terms, -100);
    }

    exame_save_terms_option($terms);

    return $term;
}

function exame_terms_update(string $id, string $value): bool {
    $terms   = exame_get_terms_option();
    $updated = false;

    foreach ( $terms as &$term ) {
        if ( ($term['id'] ?? '') === $id ) {
            $term['value']      = $value;
            $term['updated_at'] = time();
            $updated            = true;
            break;
        }
    }

    if ( $updated ) exame_save_terms_option($terms);

    return $updated;
}

function exame_terms_delete(string $id): bool {
    $terms    = exame_get_terms_option();
    $filtered = array_filter($terms, fn($t) => ($t['id'] ?? '') !== $id);

    if ( count($filtered) === count($terms) ) return false;

    exame_save_terms_option($filtered);
    return true;
}