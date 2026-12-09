# Security Policy

## Supported Versions

| Version | Supported |
|---|---|
| `1.0.x` | Yes (active; auto-updates via GitHub Releases) |

## Security Design

- **Zero custom database tables & zero telemetry:** All metadata uses standard WordPress post meta (`ct_*`) and sanitized options (`ct_map_*`).
- **Capability & nonce checks:** Meta box saves verify `ct_location_nonce` and `current_user_can('edit_post')`; REST meta updates require `current_user_can('edit_posts')`; settings require `manage_options`.
- **Output escaping:** All shortcode attributes, marker data, and banner fields are escaped with `esc_attr`, `esc_html`, `esc_url`, and `wp_json_encode`.
- **Bundled Leaflet assets:** `leaflet.js` and `leaflet.css` are bundled locally inside the plugin (no third-party JS CDN dependencies).

## Reporting a Vulnerability

Please **do not** report security vulnerabilities through public GitHub issues.

1. Use **Security → Advisories → Report a vulnerability** on this repository (GitHub Private Vulnerability Reporting).
2. Include the plugin version, WordPress version, and steps to reproduce.

We aim to acknowledge reports within 72 hours and ship fixes promptly via the GitHub Releases auto-updater.
