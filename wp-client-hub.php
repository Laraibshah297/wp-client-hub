<?php
/**
 * Plugin Name: WP Client Hub
 * Description: A branded, client-friendly WordPress dashboard with configurable links, guides, and support details.
 * Version: 2.0.1
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Laraib Shahzad
 * Author URI: https://laraibshahzad.com
 * Plugin URI: https://laraibshahzad.com
 * Text Domain: wp-client-hub
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'WPC_HUB_VERSION' ) ) {
	define( 'WPC_HUB_VERSION', '2.0.1' );
}
if ( ! defined( 'WPC_HUB_FILE' ) ) {
	define( 'WPC_HUB_FILE', __FILE__ );
}
if ( ! defined( 'WPC_HUB_PATH' ) ) {
	define( 'WPC_HUB_PATH', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'WPC_HUB_URL' ) ) {
	define( 'WPC_HUB_URL', plugin_dir_url( __FILE__ ) );
}

require_once WPC_HUB_PATH . 'includes/class-capabilities.php';
require_once WPC_HUB_PATH . 'includes/class-settings.php';
require_once WPC_HUB_PATH . 'includes/class-admin.php';
require_once WPC_HUB_PATH . 'includes/class-dashboard.php';
require_once WPC_HUB_PATH . 'includes/class-client-access.php';
require_once WPC_HUB_PATH . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'WPClientHub\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WPClientHub\\Activator', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'WPClientHub\\Plugin', 'instance' ) );
