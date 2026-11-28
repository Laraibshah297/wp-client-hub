<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) { exit; }

require_once plugin_dir_path( __FILE__ ) . 'includes/class-capabilities.php';

// Remove WP Client Hub access without changing any other user role.
$user_ids = get_users( array( 'fields' => 'ID', 'number' => -1 ) );
foreach ( $user_ids as $user_id ) {
	$user = get_userdata( $user_id );
	if ( ! $user ) { continue; }
	$had_client_role = in_array( \WPClientHub\Capabilities::CLIENT_ROLE, $user->roles, true );
	$user->remove_role( \WPClientHub\Capabilities::CLIENT_ROLE );
	$user->remove_cap( \WPClientHub\Capabilities::ACCESS );
	if ( $had_client_role && ! $user->roles ) { $user->set_role( 'subscriber' ); }
}
\WPClientHub\Capabilities::remove_plugin_role();
delete_option( 'wpc_hub_version' );

// Site configuration is intentionally retained on uninstall to avoid deleting client-created content.
// Administrators may remove the wpc_hub_settings option manually if they want a clean removal.
