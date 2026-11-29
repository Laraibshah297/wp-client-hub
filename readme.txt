=== WP Client Hub ===
Contributors: laraibshahzad
Tags: client dashboard, agency, client access, dashboard
Requires at least: 6.2
Requires PHP: 7.4
Stable tag: 2.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A branded, client-friendly dashboard for WordPress agencies and freelancers.

== Description ==

WP Client Hub creates a normal WordPress page at /client-hub/ and renders a private client dashboard through the [wpc_client_hub] shortcode. Administrators can assign the least-privilege Client role, configure dashboard modules, add quick links and guides, set basic branding, and provide support contact details.

The dashboard is local to the WordPress site. The plugin does not add telemetry, make remote API calls, or require Elementor or WooCommerce.

== Installation ==

1. Upload the wp-client-hub folder to /wp-content/plugins/.
2. Activate WP Client Hub.
3. Open WP Client Hub in the admin menu to configure the dashboard.
4. Use Client Access to assign the least-privilege Client role to existing WordPress users. The role is also available in the WordPress Add User form.

Activation creates a Client Hub page with the required shortcode if a dashboard page has not already been configured.

== Frequently Asked Questions ==

= What does the Client role allow? =

The Client role grants the `read` capability and WP Client Hub dashboard access. It does not grant editing, settings, user, plugin, or theme permissions. Administrators can add other WordPress roles separately when needed.

= Does this require WooCommerce or Elementor? =

No. WooCommerce products and order counts are included only when available, and order counts are shown only to users with WooCommerce management permission. No Elementor-specific dependency is included.

== Changelog ==

= 2.0.0 =
* Added Light/Dark theme switcher with localStorage persistence on the client dashboard.
* Added live search filtering for Website Guides.
* Added Site Health & Care Plan status pills (SSL, WordPress version, PHP version) and 1-click "Copy site info" diagnostics in the Support card.
* Upgraded dashboard CSS with modern SaaS-grade variables and dark mode tokens.
* Added full documentation suite and interactive web demo.

= 1.1.0 =
* Added an assignable, least-privilege Client role and bulk role management on the Client Access screen.
* Added empty and no-search-results states, user search, and pagination to Client Access.
* Fixed settings saves so changes on one tab preserve values from other tabs.
* Added a version migration so existing installations receive the new role, and cleanly remove it on uninstall.

= 1.0.2 =
* Refreshed the client dashboard with responsive layouts, stronger visual hierarchy, refined typography, and clearer action links.
* Added a cohesive WP Client Hub admin interface, with assets loaded only on plugin screens.

= 1.0.1 =
* Fixed a PHP parse error in the Quick Links admin screen that prevented plugin activation.
* Updated author and website metadata.

= 1.0.0 =
* Initial MVP release.
