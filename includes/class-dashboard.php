<?php
namespace WPClientHub;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Dashboard {
	public function __construct() {
		add_shortcode( 'wpc_client_hub', array( $this, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
	}

	public function register_assets() {
		wp_register_style( 'wpc-hub-dashboard', WPC_HUB_URL . 'public/css/dashboard.css', array(), WPC_HUB_VERSION );
		wp_register_script( 'wpc-hub-dashboard', WPC_HUB_URL . 'public/js/dashboard.js', array(), WPC_HUB_VERSION, true );
		if ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post && has_shortcode( $post->post_content, 'wpc_client_hub' ) ) {
				wp_enqueue_style( 'wpc-hub-dashboard' );
		wp_enqueue_script( 'wpc-hub-dashboard' );
				wp_enqueue_script( 'wpc-hub-dashboard' );
			}
		}
	}

	public function render( $atts = array() ) {
		$preview_value = isset( $_GET['wpc_preview'] ) && is_scalar( $_GET['wpc_preview'] ) ? (string) wp_unslash( $_GET['wpc_preview'] ) : '';
		$preview = '1' === sanitize_text_field( $preview_value );
		if ( $preview && ! current_user_can( 'manage_options' ) ) { return '<p>' . esc_html__( 'You are not allowed to preview this dashboard.', 'wp-client-hub' ) . '</p>'; }
		if ( ! $preview && ! current_user_can( Capabilities::ACCESS ) ) {
			return '<div class="wpc-hub-login">' . esc_html__( 'Please sign in with your client account to view this dashboard.', 'wp-client-hub' ) . ' <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'Sign in', 'wp-client-hub' ) . '</a></div>';
		}
		wp_enqueue_style( 'wpc-hub-dashboard' );
		wp_enqueue_script( 'wpc-hub-dashboard' );
		$options = Settings::get();
		$modules = $options['modules'];
		$logo = $options['logo_id'] ? wp_get_attachment_image_url( absint( $options['logo_id'] ), 'medium' ) : '';
		$current_user = wp_get_current_user();
		$client_name = $current_user->first_name ? $current_user->first_name : $current_user->display_name;
		$links = array();
		foreach ( $options['quick_links'] as $link ) {
			$url = $this->resolve_link( $link );
			if ( ! empty( $link['active'] ) && $url ) { $link['resolved_url'] = $url; $links[] = $link; }
		}
		$guides = array_filter( $options['guides'], static function( $item ) { return ! empty( $item['active'] ); } );
		ob_start();
		?>
		<div class="wpc-hub" style="--wpc-accent:<?php echo esc_attr( $options['accent'] ); ?>">
			<header class="wpc-hub-header">
				<div class="wpc-hub-brand">
					<?php if ( $logo ) : ?><img class="wpc-hub-logo" src="<?php echo esc_url( $logo ); ?>" alt="" /><?php endif; ?>
					<div><p class="wpc-hub-eyebrow"><?php echo esc_html( $options['agency_name'] ?: get_bloginfo( 'name' ) ); ?></p><h1><?php echo esc_html( $options['dashboard_title'] ); ?></h1></div>
				</div>
				<div class="wpc-hub-header-actions">
					<button type="button" class="wpc-hub-theme-toggle" aria-pressed="false" title="<?php esc_attr_e( 'Toggle dark mode', 'wp-client-hub' ); ?>">
						<span aria-hidden="true">◐</span>
						<span><?php esc_html_e( 'Theme', 'wp-client-hub' ); ?></span>
					</button>
					<a class="wpc-hub-site-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer"><span><?php esc_html_e( 'Open website', 'wp-client-hub' ); ?></span><span aria-hidden="true">↗</span></a>
				</div>
			</header>
			<main class="wpc-hub-grid">
				<?php if ( ! empty( $modules['welcome'] ) ) : ?><section class="wpc-hub-card wpc-hub-welcome"><div class="wpc-hub-welcome-copy"><p class="wpc-hub-eyebrow"><?php echo esc_html( sprintf( __( 'Welcome back, %s', 'wp-client-hub' ), $client_name ) ); ?></p><h2><?php echo esc_html( $options['welcome_title'] ); ?></h2><div><?php echo wp_kses_post( wpautop( $options['welcome_message'] ) ); ?></div></div><div class="wpc-hub-welcome-site"><span class="wpc-hub-site-dot" aria-hidden="true"></span><span><?php echo esc_html( $options['site_label'] ?: get_bloginfo( 'name' ) ); ?></span></div></section><?php endif; ?>
				<?php if ( ! empty( $modules['overview'] ) ) : ?><section class="wpc-hub-card wpc-hub-overview"><div class="wpc-hub-card-heading"><div><p class="wpc-hub-section-label"><?php esc_html_e( 'AT A GLANCE', 'wp-client-hub' ); ?></p><h2><?php esc_html_e( 'Website overview', 'wp-client-hub' ); ?></h2></div><span class="wpc-hub-section-mark" aria-hidden="true">01</span></div><div class="wpc-hub-stats">
					<?php $this->stat( __( 'Pages', 'wp-client-hub' ), wp_count_posts( 'page' )->publish ?? 0 ); ?>
					<?php $this->stat( __( 'Blog posts', 'wp-client-hub' ), wp_count_posts( 'post' )->publish ?? 0 ); ?>
					<?php if ( post_type_exists( 'product' ) ) : $this->stat( __( 'Products', 'wp-client-hub' ), wp_count_posts( 'product' )->publish ?? 0 ); endif; ?>
					<?php if ( function_exists( 'wc_get_order_statuses' ) && current_user_can( 'manage_woocommerce' ) ) : $this->stat( __( 'Orders', 'wp-client-hub' ), $this->order_count() ); endif; ?>
				</div><p class="wpc-hub-site-url"><?php echo esc_html( home_url( '/' ) ); ?></p></section><?php endif; ?>
				<?php if ( ! empty( $modules['quick_links'] ) ) : ?><section class="wpc-hub-card wpc-hub-quick-links"><div class="wpc-hub-card-heading"><div><p class="wpc-hub-section-label"><?php esc_html_e( 'YOUR TOOLKIT', 'wp-client-hub' ); ?></p><h2><?php esc_html_e( 'Quick links', 'wp-client-hub' ); ?></h2></div><span class="wpc-hub-section-mark" aria-hidden="true">02</span></div><?php if ( $links ) : ?><div class="wpc-hub-links"><?php foreach ( $links as $link ) : ?><a class="wpc-hub-link" href="<?php echo esc_url( $link['resolved_url'] ); ?>" target="<?php echo esc_attr( $link['target'] ); ?>" <?php echo '_blank' === $link['target'] ? 'rel="noopener noreferrer"' : ''; ?>><span class="wpc-hub-link-icon"><?php echo esc_html( $link['icon'] ); ?></span><span><strong><?php echo esc_html( $link['title'] ); ?></strong><?php if ( $link['description'] ) : ?><small><?php echo esc_html( $link['description'] ); ?></small><?php endif; ?></span><span class="wpc-hub-link-arrow" aria-hidden="true">→</span></a><?php endforeach; ?></div><?php else : ?><p class="wpc-hub-empty"><?php esc_html_e( 'Your agency has not added any links yet.', 'wp-client-hub' ); ?></p><?php endif; ?></section><?php endif; ?>
				<?php if ( ! empty( $modules['guides'] ) ) : ?><section class="wpc-hub-card wpc-hub-guides-card"><div class="wpc-hub-card-heading"><div><p class="wpc-hub-section-label"><?php esc_html_e( 'HELPFUL RESOURCES', 'wp-client-hub' ); ?></p><h2><?php esc_html_e( 'Website guides', 'wp-client-hub' ); ?></h2></div><span class="wpc-hub-section-mark" aria-hidden="true">03</span></div><?php if ( $guides ) : ?><div class="wpc-hub-guide-search-wrap"><input type="search" class="wpc-hub-guide-search" placeholder="<?php esc_attr_e( 'Search guides...', 'wp-client-hub' ); ?>" aria-label="<?php esc_attr_e( 'Search website guides', 'wp-client-hub' ); ?>" /></div><div class="wpc-hub-guides"><?php foreach ( $guides as $guide ) : ?><details class="wpc-hub-guide"><summary><?php echo esc_html( $guide['title'] ); ?></summary><?php if ( $guide['description'] ) : ?><p><?php echo esc_html( $guide['description'] ); ?></p><?php endif; ?><?php if ( $guide['content'] ) : ?><div><?php echo wp_kses_post( wpautop( $guide['content'] ) ); ?></div><?php endif; ?><?php if ( $guide['url'] ) : ?><p><a href="<?php echo esc_url( $guide['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open guide', 'wp-client-hub' ); ?> ↗</a></p><?php endif; ?></details><?php endforeach; ?></div><p class="wpc-hub-empty wpc-hub-guides-empty-search" style="display:none;"><?php esc_html_e( 'No guides match your search.', 'wp-client-hub' ); ?></p><?php else : ?><p class="wpc-hub-empty"><?php esc_html_e( 'Guides will appear here when they are added.', 'wp-client-hub' ); ?></p><?php endif; ?></section><?php endif; ?>
				<?php if ( ! empty( $modules['activity'] ) ) : ?><section class="wpc-hub-card wpc-hub-activity"><div class="wpc-hub-card-heading"><div><p class="wpc-hub-section-label"><?php esc_html_e( 'LATEST CHANGES', 'wp-client-hub' ); ?></p><h2><?php esc_html_e( 'Recently updated', 'wp-client-hub' ); ?></h2></div><span class="wpc-hub-section-mark" aria-hidden="true">04</span></div><?php $recent = get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => 'publish', 'numberposts' => 4, 'orderby' => 'modified', 'order' => 'DESC' ) ); ?><?php if ( $recent ) : ?><ul class="wpc-hub-recent"><?php foreach ( $recent as $post ) : ?><li><span><?php echo esc_html( get_the_title( $post ) ); ?></span><time datetime="<?php echo esc_attr( get_the_modified_date( 'c', $post ) ); ?>"><?php echo esc_html( get_the_modified_date( get_option( 'date_format' ), $post ) ); ?></time></li><?php endforeach; ?></ul><?php else : ?><p class="wpc-hub-empty"><?php esc_html_e( 'No recent updates.', 'wp-client-hub' ); ?></p><?php endif; ?></section><?php endif; ?>
				<?php if ( ! empty( $modules['support'] ) ) : ?>
					<?php
					$diag_info = sprintf(
						"Site: %s\nWordPress: %s\nPHP: %s\nSSL: %s",
						home_url( '/' ),
						get_bloginfo( 'version' ),
						PHP_VERSION,
						is_ssl() ? 'Active' : 'Inactive'
					);
					$support = $options['support_url'] ?: ( $options['whatsapp_url'] ?: ( $options['support_email'] ? 'mailto:' . $options['support_email'] : '' ) );
					?>
					<section class="wpc-hub-card wpc-hub-support">
						<div>
							<p class="wpc-hub-section-label"><?php esc_html_e( 'WE’RE HERE TO HELP', 'wp-client-hub' ); ?></p>
							<h2><?php esc_html_e( 'Need a hand?', 'wp-client-hub' ); ?></h2>
							<p><?php echo esc_html( $options['agency_name'] ? sprintf( __( 'Contact %s and we’ll help you out.', 'wp-client-hub' ), $options['agency_name'] ) : __( 'Get in touch with your website support team.', 'wp-client-hub' ) ); ?></p>
							<div class="wpc-hub-care-pills">
								<span class="wpc-hub-pill"><?php echo is_ssl() ? '🔒 SSL Active' : '⚠️ No SSL'; ?></span>
								<span class="wpc-hub-pill">WP <?php echo esc_html( get_bloginfo( 'version' ) ); ?></span>
								<span class="wpc-hub-pill">PHP <?php echo esc_html( PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION ); ?></span>
							</div>
						</div>
						<div class="wpc-hub-support-actions">
							<button type="button" class="wpc-hub-copy-diag" data-diag="<?php echo esc_attr( $diag_info ); ?>"><?php esc_html_e( 'Copy site info', 'wp-client-hub' ); ?></button>
							<?php if ( $support ) : ?><a class="wpc-hub-button" href="<?php echo esc_url( $support ); ?>" <?php echo 0 === strpos( $support, 'http' ) ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>><?php esc_html_e( 'Contact support', 'wp-client-hub' ); ?><span aria-hidden="true">→</span></a><?php endif; ?>
						</div>
					</section>
				<?php endif; ?>
			</main>
			<footer class="wpc-hub-footer"><?php esc_html_e( 'Powered by WordPress', 'wp-client-hub' ); ?><?php if ( is_user_logged_in() ) : ?> · <a href="<?php echo esc_url( wp_logout_url( get_permalink() ) ); ?>"><?php esc_html_e( 'Log out', 'wp-client-hub' ); ?></a><?php endif; ?></footer>
		</div>
		<?php
		return ob_get_clean();
	}

	private function stat( $label, $value ) { ?><div class="wpc-hub-stat"><strong><?php echo esc_html( number_format_i18n( absint( $value ) ) ); ?></strong><span><?php echo esc_html( $label ); ?></span></div><?php }
	private function resolve_link( $link ) {
		$destination = $link['destination'] ?? 'custom';
		if ( 'custom' === $destination ) { return $link['url'] ?? ''; }
		$required = array( 'pages' => 'edit_pages', 'blog' => 'edit_posts', 'new_post' => 'edit_posts', 'products' => 'edit_products', 'orders' => 'manage_woocommerce', 'website' => 'read' );
		if ( ! isset( $required[ $destination ] ) || ( ! current_user_can( 'manage_options' ) && ! current_user_can( $required[ $destination ] ) ) ) { return ''; }
		switch ( $destination ) {
			case 'pages': return admin_url( 'edit.php?post_type=page' );
			case 'blog': return admin_url( 'edit.php' );
			case 'new_post': return admin_url( 'post-new.php' );
			case 'products': return post_type_exists( 'product' ) ? admin_url( 'edit.php?post_type=product' ) : '';
			case 'orders': return function_exists( 'wc_get_order_statuses' ) ? admin_url( 'admin.php?page=wc-orders' ) : '';
			case 'website': return home_url( '/' );
		}
		return '';
	}
	private function order_count() {
		if ( function_exists( 'wc_orders_count' ) && function_exists( 'wc_get_order_statuses' ) ) {
			$total = 0;
			foreach ( array_keys( wc_get_order_statuses() ) as $status ) { $total += (int) wc_orders_count( $status ); }
			return $total;
		}
		return 0;
	}
}
