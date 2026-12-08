# Clicks & Trips Map & Metadata (WordPress Plugin)

Lightweight, zero-database WordPress companion plugin for **Travel Book Studio**:

- **`[ct_trip_map]`** — Interactive Leaflet.js GPX route & photo-bubble trip maps (bundled Leaflet, zero external CDN dependencies).
- **`[ct_mini_map]`** — Compact country-flag & coordinate badge.
- **Post Editor Meta Box** — Manual country code, location label, latitude/longitude, weather, and altitude fields (REST-exposed for Travel Book Studio sync).
- **Native GitHub Auto-Updater** — Automatically checks GitHub Releases and integrates with WordPress **Plugins → Update now / Enable auto-updates**.

## Installation

1. Download `clicks-and-trips-map.zip` from the [Latest Release](https://github.com/AssiduousPanda/clicks-and-trips-map/releases/latest).
2. In WordPress Admin, go to **Plugins → Add New → Upload Plugin** and upload `clicks-and-trips-map.zip`.
3. Click **Activate**, then click **Enable auto-updates** on the Plugins list.

## Global Settings

Go to **WordPress Admin → Settings → Clicks & Trips Map** (or click **Settings** on the plugin row) to configure site-wide defaults:

- **Default Map Style** — `satellite` (default), `topo`, `terrain`, or `osm`
- **Default Map Width** — Percentage (`100%`, `80%`) or pixels (`650px`), default `100%`
- **Default Map Height (px)** — Default `520` (range `200`–`1400`)
- **Default Route Line Color** — Optional hex color (blank = white with subtle dark halo on `satellite`, blue `#0088cc` on all other styles)

## Shortcode Usage & Overrides

### `[ct_trip_map]`

```text
[ct_trip_map category="2025-galicia" gpx="https://clicksandtrips.com/wp-content/uploads/2026/10/2025-Galicia.gpx"]
```

| Attribute | Description | Default |
|---|---|---|
| `category` | WordPress category slug or numeric ID whose posts appear as photo bubbles | All posts with coordinates |
| `gpx` | URL to a `.gpx` route file (`.gpx` uploads are enabled in Media Library) | None |
| `style` | Override global map style: `satellite`, `topo`, `terrain`, or `osm` | Global setting (`satellite`) |
| `width` | Map width as percent (`80%`, `100%`) or pixels (`650px`, `650`); centered when `< 100%` | Global setting (`100%`) |
| `height` | Map height in pixels (`200`–`1400`) | Global setting (`520`) |
| `color` | Route polyline hex color (e.g. `#ffffff`, `#2563eb`) | Auto (`#ffffff` on `satellite`, `#0088cc` otherwise) |
| `tiles` | Custom XYZ tile URL template (overrides `style`) | Empty |

### Map Style Presets (All Free, Zero API Keys)

- **`satellite`** *(FindPenguins Book Style)* — Esri World Imagery + place/country label overlay + white route line.
- **`topo`** — OpenTopoMap with terrain shading, elevation contours, and hiking trails.
- **`terrain`** — Esri World Shaded Relief + place/country label overlay.
- **`osm`** — Classic OpenStreetMap street/road map.

### `[ct_mini_map]`

```text
[ct_mini_map country="es" lat="42.8782" lng="-8.5448"]
```

## Releasing Updates

Update `Version:` and `CT_MAP_VERSION` in `clicks-and-trips-map.php`, commit to `main`, and push a version tag (e.g. `git tag v1.0.6 && git push origin v1.0.6`). GitHub Actions automatically builds a clean POSIX `clicks-and-trips-map.zip` and publishes a GitHub Release that WordPress picks up automatically.
