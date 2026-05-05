<?php
if ( ! defined('ABSPATH') ) exit;

$base = EXAME_CORE_PATH . 'includes/';

// Infra primeiro
foreach ([
  'infra/constants.php',
  'infra/utils.php',
  'infra/http.php',
  'infra/rank-math-seo.php',
  'infra/algolia.php',
  'infra/meilisearch.php',
  'infra/rest.php',
  'acf/json.php',
  'admin/editor.php',
  /**
   * BEGIN - Webhooks
   * - Criação da página "webhooks" no menu de cada cpt gerado pelo plugin
   * - Responsável por: Registro, atualiuzaçãop, edição e delete para cada cpt
   */
  'infra/webhooks-store.php',
  'admin/webhooks-ajax.php',
  'admin/webhooks-pages.php',
  'admin/webhooks-actions.php',
  // END - > Webhooks
  // BEGIN - Terms
  'infra/terms-store.php',
  'infra/curated-terms-store.php',
  'infra/curated-terms-rest.php',
  'infra/gemini.php',
  'infra/terms-curator.php',
  'infra/terms-rest.php',
  'admin/terms-pages.php',
  'admin/curated-terms-pages.php',
  'admin/terms-actions.php',
  'admin/terms-ajax.php',
  // END - Terms
] as $file) {
  $path = $base . $file;
  if ( file_exists($path) ) require_once $path;
}

// ACF Local PHP (groups)
$acf_groups_dir = EXAME_CORE_PATH . 'includes/acf/groups/';
foreach (glob($acf_groups_dir . '*.php') as $file) {
  require_once $file;
}

// CPT modules (auto-discover)
$modules = glob($base . 'cpts/*', GLOB_ONLYDIR);

foreach ($modules as $dir) {
  foreach ([
    'config.php',
    'register.php',
    'taxonomies.php',
    'payload.php',
    'rest/handlers.php',
    'rest/routes.php',
    'webhooks/handlers.php',
    'webhooks/hooks.php',
  ] as $file) {
    $path = trailingslashit($dir) . $file;
    if ( file_exists($path) ) require_once $path;
  }
}
