<?php
namespace WPClientHub;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Capabilities {
	const ACCESS = 'wpc_hub_access';
	const CLIENT_ROLE = 'wpc_hub_client';

	public static function ensure_roles() {
		$client = get_role( self::CLIENT_ROLE );
		if ( ! $client ) {
			$client = add_role( self::CLIENT_ROLE, __( 'Client', 'wp-client-hub' ), array( 'read' => true, self::ACCESS => true ) );
		}
		if ( $client ) {
			$client->add_cap( 'read' );
			$client->add_cap( self::ACCESS );
		}
		$administrator = get_role( 'administrator' );
		if ( $administrator ) { $administrator->add_cap( self::ACCESS ); }
	}

	public static function remove_plugin_role() {
		$administrator = get_role( 'administrator' );
		if ( $administrator ) { $administrator->remove_cap( self::ACCESS ); }
		remove_role( self::CLIENT_ROLE );
	}
}

final class Activator {
	public static function activate() {
		Capabilities::ensure_roles();
		update_option( 'wpc_hub_version', WPC_HUB_VERSION );
		if ( ! get_option( Settings::OPTION ) ) { add_option( Settings::OPTION, Settings::defaults() ); }
		$options = Settings::get();
		$page_id = absint( $options['dashboard_page'] );
		$page = $page_id ? get_post( $page_id ) : null;
		if ( ! $page || 'page' !== $page->post_type || 'trash' === $page->post_status ) {
			$page_id = wp_insert_post( array(
				'post_title' => __( 'Client Hub', 'wp-client-hub' ),
				'post_name' => 'client-hub',
				'post_status' => 'publish',
				'post_type' => 'page',
				'post_content' => '[wpc_client_hub]',
				'comment_status' => 'closed',
			) );
			if ( ! is_wp_error( $page_id ) ) {
				$options['dashboard_page'] = absint( $page_id );
				update_option( Settings::OPTION, $options );
			}
		}
	}

	public static function deactivate() { /* Keep settings, role, and page so reactivation is non-destructive. */ }
}
