<?php
/**
 * Plugin Name: Exame Core
 * Description: Core headless do Exame (CPTs, REST, Webhooks, ACF JSON).
 * Version: 1.0.0
 * Author: Exame
 * Text Domain: Exame
 */

if ( ! defined('ABSPATH') ) exit;

define('EXAME_CORE_VERSION', '1.0.0');
define('EXAME_CORE_PATH', plugin_dir_path(__FILE__));
define('EXAME_CORE_URL', plugin_dir_url(__FILE__));
define('EXAME_CORE_MAIN_FILE', __FILE__);



require_once EXAME_CORE_PATH . 'includes/loader.php';

register_activation_hook(__FILE__, function () {
  flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, function () {
  flush_rewrite_rules();
});

