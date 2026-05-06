<?php

/**
 * BEGIN -> Scry Search (Meilisearch) config
 */

add_filter( 'scry_ms_index_prepare_document', function ( $document, $post ) {

    $taxonomies = get_object_taxonomies( $post->post_type );
    $all_names  = [];

    foreach ( $taxonomies as $taxonomy ) {
        $terms = get_the_terms( $post->ID, $taxonomy );
        if ( $terms && ! is_wp_error( $terms ) ) {
            $names                 = wp_list_pluck( $terms, 'name' );
            $document[ $taxonomy ] = $names;
            $all_names             = array_merge( $all_names, $names );
        }
    }

    // Flat list of all term names so Meilisearch can search across every taxonomy
    // from a single known field (individual slug fields are added above for filtering)
    $document['taxonomy_names'] = array_values( array_unique( $all_names ) );

    return $document;

}, 10, 2 );

/**
 * Garante que taxonomy_names esteja na segunda posição da lista (logo após post_title),
 * para que o attributeRank do Meilisearch priorize matches de categoria sobre
 * matches em post_content/post_excerpt.
 */
function exame_ms_reorder_searchable( array $attrs ): array {
    $attrs = array_values( array_unique( $attrs ) );

    // Remove taxonomy_names de onde estiver
    $attrs = array_values( array_filter( $attrs, fn( $a ) => $a !== 'taxonomy_names' ) );

    // Insere logo após post_title (ou na posição 1 se post_title não existir)
    $title_pos = array_search( 'post_title', $attrs, true );
    $insert_at = $title_pos !== false ? $title_pos + 1 : 1;

    array_splice( $attrs, $insert_at, 0, [ 'taxonomy_names' ] );

    return $attrs;
}

// Injeta e reposiciona taxonomy_names sempre que o admin salva as configurações do índice
add_filter( 'scry_ms_index_settings_backup', function ( $backup, $index_name ) {

    if ( ! isset( $backup['searchable_attributes'] ) || ! is_array( $backup['searchable_attributes'] ) ) {
        return $backup;
    }

    $backup['searchable_attributes'] = exame_ms_reorder_searchable( $backup['searchable_attributes'] );

    return $backup;

}, 10, 2 );

// Garante que o índice ao vivo e o backup estejam com taxonomy_names na posição correta.
// Roda em todo init mas sai cedo se já estiver correto.
add_action( 'scry_ms_after_create_index', function ( $index ) {

    $uid        = $index->getUid();
    $backup_key = 'scry_ms_index_settings_backup_' . $uid;
    $backup     = get_option( $backup_key );
    $searchable = is_array( $backup ) ? ( $backup['searchable_attributes'] ?? null ) : null;

    $base     = $searchable ?? [
        'ID', 'post_title', 'post_content', 'post_excerpt',
        'post_date', 'post_date_gmt', 'post_modified', 'post_modified_gmt',
        'post_author', 'post_name', 'permalink', 'categories', 'tags', 'post_meta',
    ];
    $reordered = exame_ms_reorder_searchable( $base );

    $sortable         = is_array( $backup ) ? ( $backup['sortable_attributes'] ?? [] ) : [];
    $desired_ranking  = [ 'words', 'typo', 'proximity', 'attributeRank', 'wordPosition', 'sort', 'exactness' ];
    $current_ranking  = is_array( $backup ) ? ( $backup['ranking_rules'] ?? [] ) : [];
    $needs_searchable = $searchable !== $reordered;
    $needs_sortable   = ! in_array( 'post_date', $sortable, true );
    $needs_ranking    = $current_ranking !== $desired_ranking;

    if ( ! $needs_searchable && ! $needs_sortable && ! $needs_ranking ) return;

    if ( is_array( $backup ) ) {
        if ( $needs_searchable ) $backup['searchable_attributes'] = $reordered;
        if ( $needs_sortable )   $backup['sortable_attributes']   = array_values( array_unique( array_merge( $sortable, [ 'post_date' ] ) ) );
        if ( $needs_ranking )    $backup['ranking_rules']         = $desired_ranking;
        update_option( $backup_key, $backup );
    }

    try {
        if ( $needs_searchable ) $index->updateSearchableAttributes( $reordered );
        if ( $needs_sortable )   $index->updateSortableAttributes( array_values( array_unique( array_merge( $sortable, [ 'post_date' ] ) ) ) );
        if ( $needs_ranking )    $index->updateRankingRules( $desired_ranking );
    } catch ( \Exception $e ) {
        // Don't break the site over a search config issue
    }

} );

/**
 * END -> Scry Search (Meilisearch) config
 */