# WP Client Hub

> A branded, zero-bloat, least-privilege client dashboard for WordPress agencies and freelancers.

WP Client Hub creates a dedicated, private `/client-hub/` portal inside any WordPress site using the `[wpc_client_hub]` shortcode. Unlike heavy SaaS portals or bloated all-in-one suites, it keeps all data 100% local to your WordPress database, requires zero third-party dependencies, and gives clients a calm, modern interface.

## Key Features (v2.0.0)

- **Least-Privilege Client Role**: Dedicated `wpc_client` role with `read` and `wpc_hub_access` capabilities—no accidental theme, plugin, or settings changes.
- **Light & Dark Mode**: Built-in theme toggle persisted in `localStorage`.
- **Site Health & Care Plan Pills**: Displays live SSL status, WordPress version, and PHP version right in the support section.
- **1-Click Support Diagnostics**: Clients can copy their site URL, WP version, PHP version, and SSL status in one click before messaging support.
- **Live Guide Search**: Instant client-side filtering for agency-authored guides and documentation.
- **Modular Cards**: Toggle Welcome, Website Overview (Pages, Posts, WooCommerce Products/Orders), Quick Links, Guides, Recent Activity, and Support CTA.

## Documentation

- [Installation Guide](docs/INSTALLATION.md)
- [Architecture & Security](docs/ARCHITECTURE.md)
- [Agency Setup Guide](docs/AGENCY-GUIDE.md)
- [Changelog](docs/CHANGELOG.md)

## License

GPLv2 or later. See [LICENSE](LICENSE).
