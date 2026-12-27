<?php
/**
 * Plugin Name: DK Assignment Dashboard
 * Plugin URI: https://martech.zone/wordpress-plugin-to-do-widget/?utm_source=wordpress.org&utm_medium=plugin&utm_campaign=dk-assignment-dashboard&utm_content=plugin-uri
 * Description: Assign dashboard tasks to authors and other users. Priorities, due dates, related posts, and completion tracking on the WordPress dashboard.
 * Version: 1.0.2
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: DK New Media
 * Author URI: https://dknewmedia.com/?utm_source=wordpress.org&utm_medium=plugin&utm_campaign=dk-assignment-dashboard&utm_content=author
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: dk-assignment-dashboard
 * Domain Path: /languages
 *
 * @package DKAssignmentDashboard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DKNM_ADB_VERSION', '1.0.2' );
define( 'DKNM_ADB_PATH', plugin_dir_path( __FILE__ ) );
define( 'DKNM_ADB_URL', plugin_dir_url( __FILE__ ) );
define( 'DKNM_ADB_CPT', 'dknm_adb_task' );
define( 'DKNM_ADB_DB_VERSION', '2' );

require_once DKNM_ADB_PATH . 'includes/class-dknm-adb-cpt.php';
require_once DKNM_ADB_PATH . 'includes/class-dknm-adb-dashboard.php';
require_once DKNM_ADB_PATH . 'includes/class-dknm-adb-ajax.php';
require_once DKNM_ADB_PATH . 'includes/class-dknm-adb-adminbar.php';
require_once DKNM_ADB_PATH . 'includes/class-dknm-adb-migrate.php';

new DKNM_ADB_CPT();
new DKNM_ADB_Dashboard();
new DKNM_ADB_Ajax();
new DKNM_ADB_AdminBar();
new DKNM_ADB_Migrate();
