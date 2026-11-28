<?php
namespace WPClientHub;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class ClientAccess {
	public function __construct() {
		add_action( 'admin_init', array( $this, 'restrict_client_admin' ) );
		add_action( 'admin_menu', array( $this, 'trim_client_admin_menu' ), 999 );
		add_filter( 'show_admin_bar', array( $this, 'hide_admin_bar' ) );
	}

	public function restrict_client_admin() {
		if ( ! is_user_logged_in() || current_user_can( 'manage_options' ) || ! current_user_can( Capabilities::ACCESS ) ) { return; }
		$allowed = array( 'profile.php', 'admin-ajax.php', 'admin-post.php', 'edit.php', 'post.php', 'post-new.php', 'upload.php', 'media-new.php' );
		$script = isset( $GLOBALS['pagenow'] ) ? $GLOBALS['pagenow'] : '';
		if ( in_array( $script, $allowed, true ) ) { return; }
		$options = Settings::get();
		$url = $options['dashboard_page'] ? get_permalink( absint( $options['dashboard_page'] ) ) : false;
		if ( ! $url ) { $url = home_url( '/' ); }
		wp_safe_redirect( $url );
		exit;
	}

	public function trim_client_admin_menu() {
		if ( ! current_user_can( Capabilities::ACCESS ) || current_user_can( 'manage_options' ) ) { return; }
		foreach ( array( 'index.php', 'users.php', 'plugins.php', 'themes.php', 'options-general.php', 'tools.php', 'edit-comments.php' ) as $slug ) { remove_menu_page( $slug ); }
	}

	public function hide_admin_bar( $show ) {
		return current_user_can( Capabilities::ACCESS ) && ! current_user_can( 'manage_options' ) ? false : $show;
	}
}
