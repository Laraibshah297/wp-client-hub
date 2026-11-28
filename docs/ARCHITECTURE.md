# Architecture & Security

## Directory Structure
- `wp-client-hub.php` — Plugin bootstrap, constants, activation/deactivation hooks.
- `includes/class-plugin.php` — Singleton orchestrator & version migration runner.
- `includes/class-capabilities.php` — Least-privilege `wpc_client` role & `wpc_hub_access` capability.
- `includes/class-settings.php` — Centralized options management & sanitization.
- `includes/class-admin.php` — Tabbed admin UI, settings forms, and asset loading scoped to plugin screens.
- `includes/class-client-access.php` — Bulk role assignment, user search, and pagination.
- `includes/class-dashboard.php` — `[wpc_client_hub]` shortcode renderer and capability-gated link resolver.
- `public/css/dashboard.css` & `public/js/dashboard.js` — Responsive, accessible frontend assets with Light/Dark mode.

## Security Model
- **Zero Telemetry / Zero External Calls**: All data is queried locally from WordPress.
- **Strict Capability Checks**: Quick links and WooCommerce order counts are dynamically filtered by `current_user_can()`.
- **Output Escaping**: All dynamic values use `esc_html()`, `esc_attr()`, `esc_url()`, and `wp_kses_post()`.
