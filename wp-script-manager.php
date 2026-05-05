<?php
/**
 * Plugin Name: GP Script Manager
 * Description: Manage third-party and inline scripts with performance-conscious loading strategies.
 * Version:     0.1.0
 * Author:      Giant Peach
 * License:     GPL-2.0-or-later
 * Text Domain: gp-script-manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GP_SCRIPT_MANAGER_VERSION', '0.1.0' );
define( 'GP_SCRIPT_MANAGER_FILE', __FILE__ );
define( 'GP_SCRIPT_MANAGER_DIR', plugin_dir_path( __FILE__ ) );
define( 'GP_SCRIPT_MANAGER_URL', plugin_dir_url( __FILE__ ) );
define( 'GP_SCRIPT_MANAGER_TABLE', 'gp_scripts' );

require_once GP_SCRIPT_MANAGER_DIR . 'includes/class-installer.php';
require_once GP_SCRIPT_MANAGER_DIR . 'includes/class-script.php';
require_once GP_SCRIPT_MANAGER_DIR . 'includes/class-repository.php';
require_once GP_SCRIPT_MANAGER_DIR . 'includes/class-conditions.php';
require_once GP_SCRIPT_MANAGER_DIR . 'includes/class-render-plan.php';
require_once GP_SCRIPT_MANAGER_DIR . 'includes/class-renderer.php';
require_once GP_SCRIPT_MANAGER_DIR . 'includes/class-list-table.php';
require_once GP_SCRIPT_MANAGER_DIR . 'includes/class-edit-screen.php';
require_once GP_SCRIPT_MANAGER_DIR . 'includes/class-admin.php';
require_once GP_SCRIPT_MANAGER_DIR . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'GP_Script_Manager_Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'GP_Script_Manager_Installer', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'GP_Script_Manager_Plugin', 'instance' ) );
