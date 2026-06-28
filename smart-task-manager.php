<?php
/**
 * Plugin Name:       Smart Task Manager
 * Plugin URI:        https://github.com/rabiulislam5334/smart-task-manager
 * Description:       A lightweight task manager plugin for WordPress with CPT-based storage, admin UI, and Plugin Directory standards.
 * Version:           1.2.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Rabiul Islam
 * Author URI:        https://linkedin.com/in/developerrabiul
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       smart-task-manager
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'STM_VERSION', '1.2.0' );
define( 'STM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'STM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once STM_PLUGIN_DIR . 'includes/class-stm-post-type.php';
require_once STM_PLUGIN_DIR . 'includes/class-stm-admin.php';
require_once STM_PLUGIN_DIR . 'includes/class-stm-dashboard-widget.php';

function stm_init(): void {
	STM_Post_Type::get_instance();
	STM_Admin::get_instance();
	STM_Dashboard_Widget::get_instance();
	load_plugin_textdomain(
		'smart-task-manager',
		false,
		dirname( plugin_basename( __FILE__ ) ) . '/languages'
	);
}
add_action( 'plugins_loaded', 'stm_init' );

function stm_activate(): void {
	STM_Post_Type::get_instance()->register_post_type();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'stm_activate' );

function stm_deactivate(): void {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'stm_deactivate' );
