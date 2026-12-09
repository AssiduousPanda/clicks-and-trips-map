# Clicks & Trips Map & Metadata (WordPress Plugin)

Lightweight, zero-database WordPress companion plugin for **Travel Book Studio**:

- **`[ct_trip_map]`** — Interactive Leaflet.js GPX route & photo-bubble trip maps (bundled Leaflet, zero external CDN dependencies).
- **100%-Width Post Metadata Banner** — Book-inspired banner directly under your post header showing country flag + name, text-only weather (`°F` + `°C`), altitude (`ft` + `m`), and a clickable offline country silhouette SVG with coordinates.
- **`[ct_mini_map]`** — Compact clickable country-silhouette & coordinate badge.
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
- **Scroll & Pinch Zoom** — Enabled by default; lets readers zoom with mouse wheel or touch pinch (override per map with `scrollzoom="false"`)

---

## Trip Map Shortcode: `[ct_trip_map]`

![Satellite Trip Map Example](docs/satellite-map-example.jpg)

Drop `[ct_trip_map]` into any WordPress **Shortcode** block on a Trip landing page. Every post in that category with Latitude & Longitude appears as a circular photo bubble on the map, along with your optional GPX route line.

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
| `scrollzoom` | Enable mouse scroll-wheel zoom (`true` or `false`) | Global setting (`true`) |
| `tiles` | Custom XYZ tile URL template (overrides `style`) | Empty |

### Map Style Presets (All Free, Zero API Keys)

- **`satellite`** *(FindPenguins Book Style)* — Esri World Imagery + place/country label overlay + white route line.
- **`topo`** — OpenTopoMap with terrain shading, elevation contours, and hiking trails.
- **`terrain`** — Esri World Shaded Relief + place/country label overlay.
- **`osm`** — Classic OpenStreetMap street/road map.

---

## Post Metadata Banner (Automatic on Single Posts)

![Post Metadata Banner Preview](docs/post-metadata-banner.jpg)

When you publish from **Travel Book Studio** — or fill in any fields in the **Clicks & Trips — Location, Flag & Map Pin** sidebar box on a manual post — the plugin automatically renders a 100%-width metadata banner at the top of the post:

- **Location** — Crisp SVG country flag + country name (resolved from `ct_country_code` via the bundled `assets/countries.min.json` dataset).
- **Weather** — Text-only condition label and temperature formatted as imperial first with metric in parentheses (e.g. `68 °F (20 °C)`).
- **Altitude** — Elevation formatted as imperial first with metric in parentheses (e.g. `804 ft (245 m)`).
- **Clickable Country Silhouette** — Offline SVG outline of the country with a pin dot at `ct_lat`, `ct_lng`; clicking the silhouette or coordinates opens the location on OpenStreetMap.
- **Missing fields** are omitted automatically so posts without weather, altitude, or coordinates still look clean.

### Compact Badge Shortcode: `[ct_mini_map]`

If you ever want to drop a standalone clickable country silhouette + coordinate badge anywhere in a page or post:

```text
[ct_mini_map country="es" lat="42.8805" lng="-8.5459"]
```

## Releasing Updates

Update `Version:` and `CT_MAP_VERSION` in `clicks-and-trips-map.php`, commit to `main`, and push a version tag (e.g. `git tag v1.0.7 && git push origin v1.0.7`). GitHub Actions automatically builds a clean POSIX `clicks-and-trips-map.zip` and publishes a GitHub Release that WordPress picks up automatically.
