<?php
/**
 * Plugin Name: IskraCore Training Manager
 * Plugin URI: https://iskracore.com/software/
 * Description: Publish responsive training calendars with weekly schedules, sport filters and individual session changes.
 * Version: 1.0.9
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: IskraCore
 * Author URI: https://iskracore.com/
 * License: GPL-2.0-or-later
 * Text Domain: iskracore-training-manager
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
define( 'ISKRA_TM_VERSION', '1.0.9' );
define( 'ISKRA_TM_FILE', __FILE__ );
define( 'ISKRA_TM_PATH', plugin_dir_path( __FILE__ ) );
require_once ISKRA_TM_PATH . 'includes/class-iskra-tm-i18n.php';
require_once ISKRA_TM_PATH . 'includes/class-iskra-tm-colors.php';
require_once ISKRA_TM_PATH . 'includes/class-iskra-tm-appearance.php';
add_action( 'init', function() { load_plugin_textdomain( 'iskracore-training-manager', false, dirname( plugin_basename( ISKRA_TM_FILE ) ) . '/languages' ); }, 5 );
require_once ISKRA_TM_PATH . 'includes/class-iskra-tm-core.php';
require_once ISKRA_TM_PATH . 'includes/class-iskra-tm-trainings.php';
require_once ISKRA_TM_PATH . 'public/class-iskra-tm-calendar.php';
require_once ISKRA_TM_PATH . 'public/class-iskra-tm-details.php';
require_once ISKRA_TM_PATH . 'admin/class-iskra-tm-upgrade.php';
register_activation_hook( __FILE__, array( 'Iskra_TM_Core', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Iskra_TM_Core', 'deactivate' ) );
add_action( 'plugins_loaded', array( 'Iskra_TM_Core', 'init' ), 10 );
