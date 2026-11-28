<?php
namespace WPClientHub;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Plugin {
	private static $instance;
	public $admin;
	public $dashboard;
	public $client_access;

	public static function instance() {
		if ( ! self::$instance ) { self::$instance = new self(); }
		return self::$instance;
	}

	private function __construct() {
		load_plugin_textdomain( 'wp-client-hub', false, dirname( plugin_basename( WPC_HUB_FILE ) ) . '/languages' );
		$installed_version = get_option( 'wpc_hub_version', '0.0.0' );
		if ( version_compare( (string) $installed_version, WPC_HUB_VERSION, '<' ) ) {
			Capabilities::ensure_roles();
			update_option( 'wpc_hub_version', WPC_HUB_VERSION );
		}
		$this->dashboard = new Dashboard();
		$this->client_access = new ClientAccess();
		if ( is_admin() ) { $this->admin = new Admin( $this->dashboard ); }
	}
}
