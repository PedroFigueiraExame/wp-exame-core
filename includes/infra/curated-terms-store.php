<?php
if ( ! defined('ABSPATH') ) exit;

function exame_get_curated_terms(): array {
    $opt = get_option('exame_core_curated_terms', []);
    return is_array($opt) ? $opt : [];
}

function exame_save_curated_terms( array $terms ): void {
    update_option('exame_core_curated_terms', array_values($terms), false);
}