# Clicks & Trips Map & Metadata (WordPress Plugin)

Lightweight, zero-database WordPress companion plugin for **Travel Book Studio**:

- **`[ct_trip_map]`** — Interactive Leaflet.js GPX route & photo-bubble trip maps (bundled Leaflet, zero external CDN dependencies).
- **`[ct_mini_map]`** — Compact country-flag & coordinate badge.
- **Post Editor Meta Box** — Manual country code, location label, latitude/longitude, weather, and altitude fields (REST-exposed for Travel Book Studio sync).
- **Native GitHub Auto-Updater** — Automatically checks GitHub Releases every 6 hours and integrates with WordPress **Plugins → Update now / Enable auto-updates**.

## Installation

1. Download `clicks-and-trips-map.zip` from the [Latest Release](https://github.com/AssiduousPanda/clicks-and-trips-map/releases/latest).
2. In WordPress Admin, go to **Plugins → Add New → Upload Plugin** and upload `clicks-and-trips-map.zip`.
3. Click **Activate**, then click **Enable auto-updates** on the Plugins list.

## Releasing Updates

Update `Version:` and `CT_MAP_VERSION` in `clicks-and-trips-map.php`, commit to `main`, and push a version tag (e.g. `git tag v1.0.2 && git push origin v1.0.2`). GitHub Actions automatically builds a clean POSIX `clicks-and-trips-map.zip` and publishes a GitHub Release that WordPress picks up automatically.
