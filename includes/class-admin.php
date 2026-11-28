<?php
namespace WPClientHub;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Admin {
	private $dashboard;
	private $pages = array( 'dashboard', 'modules', 'quick-links', 'guides', 'branding', 'client-access' );
	private $screen_hooks = array();

	public function __construct( $dashboard ) {
		$this->dashboard = $dashboard;
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_wpc_hub_save', array( $this, 'save_settings' ) );
		add_action( 'admin_post_wpc_hub_save_access', array( $this, 'save_access' ) );
	}

	public function menu() {
		$this->screen_hooks[] = add_menu_page( __( 'WP Client Hub', 'wp-client-hub' ), __( 'WP Client Hub', 'wp-client-hub' ), 'manage_options', 'wpc-hub-dashboard', array( $this, 'render_page' ), 'dashicons-screenoptions', 59 );
		$labels = array(
			'dashboard' => __( 'Dashboard', 'wp-client-hub' ),
			'modules' => __( 'Modules', 'wp-client-hub' ),
			'quick-links' => __( 'Quick Links', 'wp-client-hub' ),
			'guides' => __( 'Guides', 'wp-client-hub' ),
			'branding' => __( 'Branding & Support', 'wp-client-hub' ),
			'client-access' => __( 'Client Access', 'wp-client-hub' ),
		);
		foreach ( $labels as $slug => $label ) { $this->screen_hooks[] = add_submenu_page( 'wpc-hub-dashboard', $label, $label, 'manage_options', 'wpc-hub-' . $slug, array( $this, 'render_page' ) ); }
	}

	public function enqueue_assets( $hook ) {
		if ( in_array( $hook, $this->screen_hooks, true ) ) {
			wp_enqueue_style( 'wpc-hub-admin', WPC_HUB_URL . 'admin/css/admin.css', array(), WPC_HUB_VERSION );
		}
	}

	public function save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You do not have permission to manage WP Client Hub.', 'wp-client-hub' ) ); }
		check_admin_referer( 'wpc_hub_save_settings' );
		$input = isset( $_POST['wpc_hub'] ) ? wp_unslash( $_POST['wpc_hub'] ) : array();
		update_option( Settings::OPTION, Settings::sanitize( $input ) );
		$returned = isset( $_POST['wpc_return'] ) && is_scalar( $_POST['wpc_return'] ) ? (string) wp_unslash( $_POST['wpc_return'] ) : 'dashboard';
		$redirect = sanitize_key( $returned );
		if ( ! in_array( $redirect, $this->pages, true ) ) { $redirect = 'dashboard'; }
		wp_safe_redirect( add_query_arg( 'updated', '1', admin_url( 'admin.php?page=wpc-hub-' . $redirect ) ) );
		exit;
	}

	public function save_access() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You do not have permission to manage client access.', 'wp-client-hub' ) ); }
		check_admin_referer( 'wpc_hub_save_access' );
		$posted_action = isset( $_POST['access_action'] ) && is_scalar( $_POST['access_action'] ) ? (string) wp_unslash( $_POST['access_action'] ) : '';
		$action = sanitize_key( $posted_action );
		if ( ! in_array( $action, array( 'assign', 'revoke' ), true ) ) {
			wp_safe_redirect( add_query_arg( 'access_error', 'action', admin_url( 'admin.php?page=wpc-hub-client-access' ) ) );
			exit;
		}
		$selected = array();
		if ( isset( $_POST['client_ids'] ) && is_array( $_POST['client_ids'] ) ) {
			foreach ( wp_unslash( $_POST['client_ids'] ) as $raw_id ) {
				if ( is_scalar( $raw_id ) ) { $selected[] = absint( $raw_id ); }
			}
			$selected = array_values( array_filter( array_unique( $selected ) ) );
		}
		if ( ! $selected ) {
			wp_safe_redirect( add_query_arg( 'access_error', 'selection', admin_url( 'admin.php?page=wpc-hub-client-access' ) ) );
			exit;
		}
		$updated = 0;
		foreach ( array_unique( $selected ) as $user_id ) {
			$user = get_userdata( $user_id );
			if ( ! $user || user_can( $user, 'manage_options' ) ) { continue; }
			if ( 'assign' === $action ) {
				$user->add_role( Capabilities::CLIENT_ROLE );
				$user->remove_cap( Capabilities::ACCESS );
			} else {
				$user->remove_role( Capabilities::CLIENT_ROLE );
				$user->remove_cap( Capabilities::ACCESS );
				if ( ! $user->roles ) { $user->set_role( 'subscriber' ); }
			}
			++$updated;
		}
		if ( ! $updated ) {
			wp_safe_redirect( add_query_arg( 'access_error', 'none', admin_url( 'admin.php?page=wpc-hub-client-access' ) ) );
			exit;
		}
		wp_safe_redirect( add_query_arg( array( 'access_updated' => $updated, 'access_action' => $action ), admin_url( 'admin.php?page=wpc-hub-client-access' ) ) );
		exit;
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$requested_page = isset( $_GET['page'] ) && is_scalar( $_GET['page'] ) ? (string) wp_unslash( $_GET['page'] ) : 'wpc-hub-dashboard';
		$page = sanitize_key( $requested_page );
		$slug = str_replace( 'wpc-hub-', '', $page );
		if ( ! in_array( $slug, $this->pages, true ) ) { $slug = 'dashboard'; }
		$options = Settings::get();
		?>
		<div class="wrap wpc-hub-admin">
			<header class="wpc-hub-admin-header"><span class="wpc-hub-admin-mark dashicons dashicons-screenoptions" aria-hidden="true"></span><div><p class="wpc-hub-admin-eyebrow"><?php esc_html_e( 'CLIENT EXPERIENCE', 'wp-client-hub' ); ?></p><h1><?php esc_html_e( 'WP Client Hub', 'wp-client-hub' ); ?></h1><p><?php esc_html_e( 'Make the right tools easy for every client to find.', 'wp-client-hub' ); ?></p></div></header>
			<nav class="nav-tab-wrapper wpc-hub-admin-tabs" aria-label="<?php esc_attr_e( 'WP Client Hub settings', 'wp-client-hub' ); ?>">
				<?php foreach ( $this->pages as $tab ) : ?><a class="nav-tab <?php echo $slug === $tab ? 'nav-tab-active' : ''; ?>" <?php echo $slug === $tab ? 'aria-current="page"' : ''; ?> href="<?php echo esc_url( admin_url( 'admin.php?page=wpc-hub-' . $tab ) ); ?>"><?php echo esc_html( $this->page_label( $tab ) ); ?></a><?php endforeach; ?>
			</nav>
			<div class="wpc-hub-admin-content">
			<?php if ( isset( $_GET['updated'] ) ) : ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Changes saved.', 'wp-client-hub' ); ?></p></div><?php endif; ?>
			<?php if ( isset( $_GET['access_updated'] ) ) : $count = absint( wp_unslash( $_GET['access_updated'] ) ); $query_action = isset( $_GET['access_action'] ) && is_scalar( $_GET['access_action'] ) ? sanitize_key( wp_unslash( $_GET['access_action'] ) ) : ''; ?><div class="notice notice-success is-dismissible"><p><?php echo esc_html( sprintf( 'assign' === $query_action ? _n( 'Client role assigned to %d account.', 'Client role assigned to %d accounts.', $count, 'wp-client-hub' ) : _n( 'Client role removed from %d account.', 'Client role removed from %d accounts.', $count, 'wp-client-hub' ), $count ) ); ?></p></div><?php endif; ?>
			<?php if ( isset( $_GET['access_error'] ) ) : $error_code = isset( $_GET['access_error'] ) && is_scalar( $_GET['access_error'] ) ? sanitize_key( wp_unslash( $_GET['access_error'] ) ) : ''; ?><div class="notice notice-error is-dismissible"><p><?php if ( 'selection' === $error_code ) { esc_html_e( 'Select at least one user before applying a role change.', 'wp-client-hub' ); } elseif ( 'none' === $error_code ) { esc_html_e( 'No eligible user accounts were updated.', 'wp-client-hub' ); } else { esc_html_e( 'Choose whether to assign or remove the Client role.', 'wp-client-hub' ); } ?></p></div><?php endif; ?>
			<?php if ( 'client-access' === $slug ) : $this->render_access(); else : ?>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="wpc_hub_save" /><input type="hidden" name="wpc_return" value="<?php echo esc_attr( $slug ); ?>" /><?php wp_nonce_field( 'wpc_hub_save_settings' ); ?>
				<?php if ( 'dashboard' === $slug ) : ?>
					<h2><?php esc_html_e( 'Your client dashboard', 'wp-client-hub' ); ?></h2><p><?php esc_html_e( 'The dashboard is a normal WordPress page with the WP Client Hub shortcode. Clients need an account with dashboard access to view it.', 'wp-client-hub' ); ?></p>
					<table class="form-table"><tr><th><label for="wpc-page"><?php esc_html_e( 'Dashboard page', 'wp-client-hub' ); ?></label></th><td><?php wp_dropdown_pages( array( 'name' => 'wpc_hub[dashboard_page]', 'id' => 'wpc-page', 'selected' => absint( $options['dashboard_page'] ), 'show_option_none' => __( 'Select a page', 'wp-client-hub' ), 'option_none_value' => '0' ) ); ?><p class="description"><?php esc_html_e( 'Choose the page containing [wpc_client_hub].', 'wp-client-hub' ); ?></p></td></tr></table>
					<?php $this->save_button(); ?>
					<?php if ( $options['dashboard_page'] && get_post_status( $options['dashboard_page'] ) ) : ?><p><a class="button button-primary" href="<?php echo esc_url( add_query_arg( 'wpc_preview', '1', get_permalink( absint( $options['dashboard_page'] ) ) ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Preview client dashboard', 'wp-client-hub' ); ?></a></p><?php endif; ?>
				<?php elseif ( 'modules' === $slug ) : ?>
					<h2><?php esc_html_e( 'Dashboard modules', 'wp-client-hub' ); ?></h2><p><?php esc_html_e( 'Choose the sections clients can see. The preview is available from the Dashboard tab.', 'wp-client-hub' ); ?></p><input type="hidden" name="wpc_hub[modules][__submitted]" value="1" /><table class="form-table"><tbody><?php foreach ( $this->module_labels() as $key => $label ) : ?><tr><th><?php echo esc_html( $label ); ?></th><td><label><input type="checkbox" name="wpc_hub[modules][<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $options['modules'][ $key ] ) ); ?> /> <?php esc_html_e( 'Show on client dashboard', 'wp-client-hub' ); ?></label></td></tr><?php endforeach; ?></tbody></table><?php $this->save_button(); ?>
				<?php elseif ( 'quick-links' === $slug ) : ?>
					<h2><?php esc_html_e( 'Quick links', 'wp-client-hub' ); ?></h2><p><?php esc_html_e( 'Choose a built-in WordPress destination or provide your own URL. Built-in links appear only when the client account has the required WordPress permission.', 'wp-client-hub' ); ?></p><?php $rows = $this->rows_with_blanks( $options['quick_links'], 4, 'link' ); ?><div class="wpc-hub-admin-grid"><?php foreach ( $rows as $i => $row ) : ?><fieldset class="wpc-hub-admin-card"><legend><?php echo esc_html( sprintf( __( 'Link %d', 'wp-client-hub' ), $i + 1 ) ); ?></legend><?php $this->field( 'Title', "quick_links][$i][title", $row['title'] ); $this->field( 'Description', "quick_links][$i][description", $row['description'] ); ?><label><?php esc_html_e( 'Destination', 'wp-client-hub' ); ?> <select name="wpc_hub[quick_links][<?php echo esc_attr( $i ); ?>][destination]"><?php $destinations = array( 'custom' => __( 'Custom URL', 'wp-client-hub' ), 'pages' => __( 'Manage pages', 'wp-client-hub' ), 'blog' => __( 'Manage blog posts', 'wp-client-hub' ), 'new_post' => __( 'Write a blog post', 'wp-client-hub' ), 'products' => __( 'Manage products (WooCommerce)', 'wp-client-hub' ), 'orders' => __( 'Manage orders (WooCommerce)', 'wp-client-hub' ), 'website' => __( 'View website', 'wp-client-hub' ) ); foreach ( $destinations as $value => $label ) : ?><option value="<?php echo esc_attr( $value ); ?>" <?php selected( $row['destination'] ?? 'custom', $value ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label><?php $this->field( 'Custom URL (used for Custom URL destination)', "quick_links][$i][url", $row['url'], 'url' ); $this->field( 'Icon (emoji or symbol)', "quick_links][$i][icon", $row['icon'] ); ?><label><?php esc_html_e( 'Open in', 'wp-client-hub' ); ?> <select name="wpc_hub[quick_links][<?php echo esc_attr( $i ); ?>][target]"><option value="_self" <?php selected( $row['target'], '_self' ); ?>><?php esc_html_e( 'Same tab', 'wp-client-hub' ); ?></option><option value="_blank" <?php selected( $row['target'], '_blank' ); ?>><?php esc_html_e( 'New tab', 'wp-client-hub' ); ?></option></select></label><p><label><input type="checkbox" name="wpc_hub[quick_links][<?php echo esc_attr( $i ); ?>][active]" value="1" <?php checked( ! empty( $row['active'] ) ); ?> /> <?php esc_html_e( 'Active', 'wp-client-hub' ); ?></label></p></fieldset><?php endforeach; ?></div><?php $this->save_button(); ?>
				<?php elseif ( 'guides' === $slug ) : ?>
					<h2><?php esc_html_e( 'Website guides', 'wp-client-hub' ); ?></h2><p><?php esc_html_e( 'Write short instructions or link to your existing documentation.', 'wp-client-hub' ); ?></p><?php $rows = $this->rows_with_blanks( $options['guides'], 3, 'guide' ); ?><div class="wpc-hub-admin-grid"><?php foreach ( $rows as $i => $row ) : ?><fieldset class="wpc-hub-admin-card"><legend><?php echo esc_html( sprintf( __( 'Guide %d', 'wp-client-hub' ), $i + 1 ) ); ?></legend><?php $this->field( 'Title', "guides][$i][title", $row['title'] ); $this->field( 'Short description', "guides][$i][description", $row['description'] ); $this->field( 'Documentation URL (optional)', "guides][$i][url", $row['url'], 'url' ); ?><label><?php esc_html_e( 'Guide content', 'wp-client-hub' ); ?><textarea class="large-text" rows="5" name="wpc_hub[guides][<?php echo esc_attr( $i ); ?>][content]"><?php echo esc_textarea( $row['content'] ); ?></textarea></label><p><label><input type="checkbox" name="wpc_hub[guides][<?php echo esc_attr( $i ); ?>][active]" value="1" <?php checked( ! empty( $row['active'] ) ); ?> /> <?php esc_html_e( 'Active', 'wp-client-hub' ); ?></label></p></fieldset><?php endforeach; ?></div><?php $this->save_button(); ?>
				<?php elseif ( 'branding' === $slug ) : ?>
					<h2><?php esc_html_e( 'Branding, welcome, and support', 'wp-client-hub' ); ?></h2><table class="form-table"><tbody>
						<?php $this->table_input( 'Dashboard title', 'dashboard_title', $options['dashboard_title'] ); $this->table_input( 'Agency name', 'agency_name', $options['agency_name'] ); $this->table_input( 'Client or site label (optional)', 'site_label', $options['site_label'] ); $this->table_input( 'Welcome title', 'welcome_title', $options['welcome_title'] ); ?>
						<tr><th><label for="wpc-welcome"><?php esc_html_e( 'Welcome message', 'wp-client-hub' ); ?></label></th><td><textarea id="wpc-welcome" class="large-text" rows="4" name="wpc_hub[welcome_message]"><?php echo esc_textarea( $options['welcome_message'] ); ?></textarea></td></tr>
						<tr><th><label for="wpc-accent"><?php esc_html_e( 'Accent color', 'wp-client-hub' ); ?></label></th><td><input id="wpc-accent" type="color" name="wpc_hub[accent]" value="<?php echo esc_attr( $options['accent'] ); ?>" /></td></tr>
						<?php $this->table_input( 'Logo attachment ID (optional)', 'logo_id', absint( $options['logo_id'] ), 'number' ); $this->table_input( 'Support email', 'support_email', $options['support_email'], 'email' ); $this->table_input( 'Support URL', 'support_url', $options['support_url'], 'url' ); $this->table_input( 'WhatsApp URL', 'whatsapp_url', $options['whatsapp_url'], 'url' ); ?>
					</tbody></table><p class="description"><?php esc_html_e( 'Set a logo attachment ID from the Media Library. The support button uses Support URL first, then WhatsApp, then email.', 'wp-client-hub' ); ?></p><?php $this->save_button(); ?>
				<?php endif; ?>
			</form><?php endif; ?>
			</div>
		</div><?php
	}

	private function render_access() {
		$page_number = isset( $_GET['paged'] ) && is_scalar( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
		$search_value = isset( $_GET['wpc_user_search'] ) && is_scalar( $_GET['wpc_user_search'] ) ? (string) wp_unslash( $_GET['wpc_user_search'] ) : '';
		$search = sanitize_text_field( $search_value );
		$query_args = array(
			'number' => 50,
			'offset' => ( $page_number - 1 ) * 50,
			'orderby' => 'display_name',
			'order' => 'ASC',
			'fields' => 'all',
			'count_total' => true,
			'capability__not_in' => array( 'manage_options' ),
		);
		if ( $search ) {
			$query_args['search'] = '*' . $search . '*';
			$query_args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
		}
		$user_query = new \WP_User_Query( $query_args );
		$users = $user_query->get_results();
		$total_users = (int) $user_query->get_total();
		$page_url = admin_url( 'admin.php?page=wpc-hub-client-access' );
		if ( $search ) { $page_url = add_query_arg( 'wpc_user_search', $search, $page_url ); }
		?>
		<div class="wpc-hub-access-intro"><div><h2><?php esc_html_e( 'Client accounts', 'wp-client-hub' ); ?></h2><p><?php esc_html_e( 'Assign the Client role to give an account access to the dashboard. The role grants read-only WordPress access plus the Client Hub capability.', 'wp-client-hub' ); ?></p></div><a class="button" href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>"><?php esc_html_e( '＋ Add user', 'wp-client-hub' ); ?></a></div>
		<?php if ( ! $users && ! $search ) : ?>
			<div class="wpc-hub-empty-state"><span class="dashicons dashicons-groups" aria-hidden="true"></span><h3><?php esc_html_e( 'No client accounts yet', 'wp-client-hub' ); ?></h3><p><?php esc_html_e( 'Add a WordPress user first, then assign the Client role from this page or the Users screen.', 'wp-client-hub' ); ?></p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>"><?php esc_html_e( 'Add your first client', 'wp-client-hub' ); ?></a></div>
		<?php elseif ( ! $users ) : ?>
			<div class="wpc-hub-empty-state"><span class="dashicons dashicons-search" aria-hidden="true"></span><h3><?php esc_html_e( 'No matching users', 'wp-client-hub' ); ?></h3><p><?php esc_html_e( 'Try another name or email address.', 'wp-client-hub' ); ?></p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wpc-hub-client-access' ) ); ?>"><?php esc_html_e( 'Clear search', 'wp-client-hub' ); ?></a></div>
		<?php else : ?>
			<form class="wpc-hub-user-search" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" method="get"><input type="hidden" name="page" value="wpc-hub-client-access" /><label class="screen-reader-text" for="wpc-hub-user-search"><?php esc_html_e( 'Search client accounts', 'wp-client-hub' ); ?></label><input id="wpc-hub-user-search" type="search" name="wpc_user_search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search name or email', 'wp-client-hub' ); ?>" /><button class="button" type="submit"><?php esc_html_e( 'Search users', 'wp-client-hub' ); ?></button><?php if ( $search ) : ?><a href="<?php echo esc_url( admin_url( 'admin.php?page=wpc-hub-client-access' ) ); ?>"><?php esc_html_e( 'Clear', 'wp-client-hub' ); ?></a><?php endif; ?></form>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post"><input type="hidden" name="action" value="wpc_hub_save_access" /><?php wp_nonce_field( 'wpc_hub_save_access' ); ?>
				<table class="widefat striped"><thead><tr><th><?php esc_html_e( 'Select', 'wp-client-hub' ); ?></th><th><?php esc_html_e( 'User', 'wp-client-hub' ); ?></th><th><?php esc_html_e( 'Email', 'wp-client-hub' ); ?></th><th><?php esc_html_e( 'WordPress role', 'wp-client-hub' ); ?></th><th><?php esc_html_e( 'Dashboard access', 'wp-client-hub' ); ?></th></tr></thead><tbody>
				<?php foreach ( $users as $user ) : ?><tr><td><input type="checkbox" name="client_ids[]" value="<?php echo esc_attr( $user->ID ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Select %s', 'wp-client-hub' ), $user->display_name ) ); ?>" /></td><td><strong><?php echo esc_html( $user->display_name ); ?></strong><br /><span class="wpc-hub-user-login">@<?php echo esc_html( $user->user_login ); ?></span></td><td><?php echo esc_html( $user->user_email ); ?></td><td><?php echo esc_html( $user->roles ? implode( ', ', array_map( 'translate_user_role', $user->roles ) ) : __( 'No role', 'wp-client-hub' ) ); ?></td><td><?php if ( $user->has_cap( Capabilities::ACCESS ) ) : ?><span class="wpc-hub-status wpc-hub-status-on"><?php esc_html_e( 'Enabled', 'wp-client-hub' ); ?></span><?php else : ?><span class="wpc-hub-status"><?php esc_html_e( 'Not assigned', 'wp-client-hub' ); ?></span><?php endif; ?></td></tr><?php endforeach; ?>
				</tbody></table>
				<div class="wpc-hub-access-actions"><span><?php echo esc_html( sprintf( _n( '%d account found', '%d accounts found', $total_users, 'wp-client-hub' ), number_format_i18n( $total_users ) ) ); ?></span><div><button class="button button-primary" type="submit" name="access_action" value="assign"><?php esc_html_e( 'Assign Client role', 'wp-client-hub' ); ?></button><button class="button" type="submit" name="access_action" value="revoke"><?php esc_html_e( 'Remove Client role', 'wp-client-hub' ); ?></button></div></div>
			</form>
			<?php if ( $total_users > 50 ) : ?><div class="wpc-hub-pagination"><?php echo wp_kses_post( paginate_links( array( 'base' => add_query_arg( 'paged', '%#%', $page_url ), 'format' => '', 'current' => $page_number, 'total' => (int) ceil( $total_users / 50 ), 'prev_text' => __( '‹ Previous', 'wp-client-hub' ), 'next_text' => __( 'Next ›', 'wp-client-hub' ), 'type' => 'list' ) ) ); ?></div><?php endif; ?>
		<?php endif; ?>
		<p class="wpc-hub-access-note"><?php esc_html_e( 'The Client role is limited to dashboard access and the WordPress profile screen. Assigning it adds the role alongside any existing role; removing it leaves existing roles in place.', 'wp-client-hub' ); ?></p>
		<?php
	}

	private function save_button() { ?><p class="submit"><button class="button button-primary" type="submit"><?php esc_html_e( 'Save changes', 'wp-client-hub' ); ?></button></p><?php }
	private function table_input( $label, $key, $value, $type = 'text' ) { ?><tr><th><label for="wpc-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td><input class="regular-text" id="wpc-<?php echo esc_attr( $key ); ?>" type="<?php echo esc_attr( $type ); ?>" name="wpc_hub[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" /></td></tr><?php }
	private function field( $label, $suffix, $value, $type = 'text' ) { ?><label><?php echo esc_html( $label ); ?><input class="large-text" type="<?php echo esc_attr( $type ); ?>" name="wpc_hub[<?php echo esc_attr( $suffix ); ?>]" value="<?php echo esc_attr( $value ); ?>" /></label><?php }
	private function page_label( $slug ) { $labels = array( 'dashboard' => __( 'Dashboard', 'wp-client-hub' ), 'modules' => __( 'Modules', 'wp-client-hub' ), 'quick-links' => __( 'Quick Links', 'wp-client-hub' ), 'guides' => __( 'Guides', 'wp-client-hub' ), 'branding' => __( 'Branding & Support', 'wp-client-hub' ), 'client-access' => __( 'Client Access', 'wp-client-hub' ) ); return $labels[ $slug ] ?? $labels['dashboard']; }
	private function module_labels() { return array( 'welcome' => __( 'Welcome', 'wp-client-hub' ), 'overview' => __( 'Website overview', 'wp-client-hub' ), 'quick_links' => __( 'Quick links', 'wp-client-hub' ), 'guides' => __( 'Website guides', 'wp-client-hub' ), 'support' => __( 'Support/contact', 'wp-client-hub' ), 'activity' => __( 'Recent activity', 'wp-client-hub' ) ); }
	private function rows_with_blanks( $rows, $minimum, $type ) {
		$blank = 'link' === $type ? array( 'title' => '', 'description' => '', 'url' => '', 'icon' => '↗', 'target' => '_self', 'active' => 1 ) : array( 'title' => '', 'description' => '', 'url' => '', 'content' => '', 'active' => 1 );
		$rows = is_array( $rows ) ? array_values( $rows ) : array();
		$target = max( $minimum, count( $rows ) + 2 );
		while ( count( $rows ) < $target ) { $rows[] = $blank; }
		return $rows;
	}
}
