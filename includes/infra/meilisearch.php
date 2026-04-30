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

// Scry Search sets searchableAttributes explicitly, which means our dynamically-added
// fields are indexed but never searched. Inject taxonomy_names whenever the admin
// saves index settings so the backup (and the live index) always includes it.
add_filter( 'scry_ms_index_settings_backup', function ( $backup, $index_name ) {

    if ( ! isset( $backup['searchable_attributes'] ) || ! is_array( $backup['searchable_attributes'] ) ) {
        return $backup;
    }

    if ( ! in_array( 'taxonomy_names', $backup['searchable_attributes'], true ) ) {
        $backup['searchable_attributes'][] = 'taxonomy_names';
    }

    return $backup;

}, 10, 2 );

// scry_ms_after_create_index fires on every init (for new and existing indexes alike),
// after Scry has finished restoring the backup settings. If taxonomy_names is not yet
// in the saved backup, we push it directly to Meilisearch. A daily transient prevents
// repeated API calls until the admin re-saves settings (which triggers the filter above
// and permanently adds it to the backup).
add_action( 'scry_ms_after_create_index', function ( $index ) {

    $uid        = $index->getUid();
    $backup     = get_option( 'scry_ms_index_settings_backup_' . $uid );
    $searchable = is_array( $backup ) ? ( $backup['searchable_attributes'] ?? null ) : null;

    if ( is_array( $searchable ) && in_array( 'taxonomy_names', $searchable, true ) ) {
        return; // Backup already has it; Scry's tasks applied it
    }

    if ( get_transient( 'exame_ms_tax_' . md5( $uid ) ) ) {
        return;
    }

    try {
        // When there is no backup, Scry's default list was applied at index creation time
        $base   = $searchable ?? [
            'ID', 'post_title', 'post_content', 'post_excerpt',
            'post_date', 'post_date_gmt', 'post_modified', 'post_modified_gmt',
            'post_author', 'post_name', 'permalink', 'categories', 'tags', 'post_meta',
        ];
        $base[] = 'taxonomy_names';

        $index->updateSearchableAttributes( $base );
        set_transient( 'exame_ms_tax_' . md5( $uid ), true, DAY_IN_SECONDS );
    } catch ( \Exception $e ) {
        // Don't break the site over a search config issue
    }

} );

/**
 * END -> Scry Search (Meilisearch) config
 */