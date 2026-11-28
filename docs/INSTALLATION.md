# Installation Guide

## Requirements
- WordPress **6.2** or higher
- PHP **7.4** or higher (PHP 8.1+ recommended)

## Quick Install
1. Download or clone the repository.
2. Copy the `wp-client-hub` folder into `/wp-content/plugins/`.
3. Go to **Plugins → Installed Plugins** in WordPress Admin and click **Activate** on **WP Client Hub**.
4. Upon activation, the plugin automatically:
   - Registers the `Client` (`wpc_client`) role.
   - Creates a `/client-hub/` page containing the `[wpc_client_hub]` shortcode (if no dashboard page is configured).
5. Navigate to **WP Client Hub** in the admin sidebar to configure branding, modules, quick links, and guides.
