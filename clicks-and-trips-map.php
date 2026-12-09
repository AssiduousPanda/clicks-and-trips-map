<?php
/**
 * Plugin Name: Clicks & Trips Map & Metadata
 * Plugin URI: https://github.com/AssiduousPanda/clicks-and-trips-map
 * Description: Lightweight, zero-database interactive GPX & photo-bubble trip maps ([ct_trip_map]), post location/flag meta box, and SVG country flag metadata line for Travel Book Studio.
 * Version: 1.0.10
 * Author: Nathaniel Stott
 * License: MIT
 * Update URI: https://github.com/AssiduousPanda/clicks-and-trips-map
 */

if (!defined('ABSPATH')) {
    exit;
}

define('CT_MAP_VERSION', '1.0.10');
define('CT_MAP_URL', plugin_dir_url(__FILE__));
define('CT_MAP_GITHUB_REPO', 'AssiduousPanda/clicks-and-trips-map');

/**
 * 1. Allow .gpx uploads in WordPress Media Library for administrators/editors.
 */
add_filter('upload_mimes', function ($mimes) {
    $mimes['gpx'] = 'application/gpx+xml';
    return $mimes;
});

add_filter('wp_check_filetype_and_ext', function ($data, $file, $filename, $mimes) {
    if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'gpx') {
        $data['ext']  = 'gpx';
        $data['type'] = 'application/gpx+xml';
    }
    return $data;
}, 10, 4);

/**
 * 2. Register REST-exposed post meta fields for Travel Book Studio & manual WP posts.
 */
add_action('init', function () {
    $string_fields = array('ct_country_code', 'ct_location', 'ct_weather', 'ct_altitude');
    foreach ($string_fields as $key) {
        register_post_meta('post', $key, array(
            'show_in_rest'      => true,
            'single'            => true,
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'auth_callback'     => function () {
                return current_user_can('edit_posts');
            },
        ));
    }

    $number_fields = array('ct_lat', 'ct_lng');
    foreach ($number_fields as $key) {
        register_post_meta('post', $key, array(
            'show_in_rest'      => true,
            'single'            => true,
            'type'              => 'number',
            'sanitize_callback' => function ($val) {
                return ($val === '' || $val === null) ? '' : floatval($val);
            },
            'auth_callback'     => function () {
                return current_user_can('edit_posts');
            },
        ));
    }
});

/**
 * 3. Lightweight Post Editor Meta Box for manual / older WordPress posts.
 */
add_action('add_meta_boxes', function () {
    add_meta_box(
        'ct_trip_location_box',
        'Clicks & Trips — Location, Flag & Map Pin',
        'ct_render_location_meta_box',
        'post',
        'side',
        'default'
    );
});

function ct_render_location_meta_box($post) {
    wp_nonce_field('ct_save_location_meta', 'ct_location_nonce');
    $country  = get_post_meta($post->ID, 'ct_country_code', true);
    $location = get_post_meta($post->ID, 'ct_location', true);
    $lat      = get_post_meta($post->ID, 'ct_lat', true);
    $lng      = get_post_meta($post->ID, 'ct_lng', true);
    $weather  = get_post_meta($post->ID, 'ct_weather', true);
    $altitude = get_post_meta($post->ID, 'ct_altitude', true);
    ?>
    <p>
        <label for="ct_country_code"><strong>Country Code (2-letter ISO)</strong></label><br/>
        <input type="text" id="ct_country_code" name="ct_country_code" value="<?php echo esc_attr($country); ?>" placeholder="e.g. fo, is, np, us" maxlength="2" style="width:100%;text-transform:lowercase"/>
    </p>
    <p>
        <label for="ct_location"><strong>Location Label</strong></label><br/>
        <input type="text" id="ct_location" name="ct_location" value="<?php echo esc_attr($location); ?>" placeholder="e.g. Faroe Islands, Tórshavn" style="width:100%"/>
    </p>
    <p style="display:flex;gap:6px">
        <span style="flex:1">
            <label for="ct_lat"><strong>Latitude</strong></label><br/>
            <input type="text" id="ct_lat" name="ct_lat" value="<?php echo esc_attr($lat); ?>" placeholder="62.0107" style="width:100%"/>
        </span>
        <span style="flex:1">
            <label for="ct_lng"><strong>Longitude</strong></label><br/>
            <input type="text" id="ct_lng" name="ct_lng" value="<?php echo esc_attr($lng); ?>" placeholder="-6.7716" style="width:100%"/>
        </span>
    </p>
    <p>
        <label for="ct_weather"><strong>Weather</strong></label><br/>
        <input type="text" id="ct_weather" name="ct_weather" value="<?php echo esc_attr($weather); ?>" placeholder="e.g. Clear day 10 °C" style="width:100%"/>
    </p>
    <p>
        <label for="ct_altitude"><strong>Altitude</strong></label><br/>
        <input type="text" id="ct_altitude" name="ct_altitude" value="<?php echo esc_attr($altitude); ?>" placeholder="e.g. 120 m" style="width:100%"/>
    </p>
    <p style="font-size:11px;color:#666;margin-bottom:0">
        Posts with Latitude &amp; Longitude automatically appear as photo bubbles on any <code>[ct_trip_map]</code> for their category.
    </p>
    <?php
}

add_action('save_post_post', function ($post_id) {
    if (!isset($_POST['ct_location_nonce']) || !wp_verify_nonce($_POST['ct_location_nonce'], 'ct_save_location_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $fields = array('ct_country_code', 'ct_location', 'ct_weather', 'ct_altitude');
    foreach ($fields as $f) {
        if (isset($_POST[$f])) {
            $val = sanitize_text_field(wp_unslash($_POST[$f]));
            if ($f === 'ct_country_code') {
                $val = strtolower(preg_replace('/[^a-zA-Z]/', '', $val));
            }
            update_post_meta($post_id, $f, $val);
        }
    }

    foreach (array('ct_lat', 'ct_lng') as $nf) {
        if (isset($_POST[$nf])) {
            $raw = trim(sanitize_text_field(wp_unslash($_POST[$nf])));
            if ($raw === '') {
                delete_post_meta($post_id, $nf);
            } elseif (is_numeric($raw)) {
                update_post_meta($post_id, $nf, floatval($raw));
            }
        }
    }
});

/**
 * 4. Enqueue bundled Leaflet + Clicks & Trips map/flag styles.
 */
add_action('wp_enqueue_scripts', function () {
    wp_register_style('ct-leaflet-css', CT_MAP_URL . 'assets/leaflet/leaflet.css', array(), '1.9.4');
    wp_register_script('ct-leaflet-js', CT_MAP_URL . 'assets/leaflet/leaflet.js', array(), '1.9.4', true);
    wp_register_style('ct-map-css', CT_MAP_URL . 'assets/ct-map.css', array('ct-leaflet-css'), CT_MAP_VERSION);
    wp_register_script('ct-map-js', CT_MAP_URL . 'assets/ct-map.js', array('ct-leaflet-js'), CT_MAP_VERSION, true);

    if (is_singular()) {
        wp_enqueue_style('ct-map-css');
    }
});

/**
 * 5. Country silhouette lookup + imperial/metric formatting + 100%-width post metadata banner.
 */
function ct_map_get_countries_data() {
    static $data = null;
    if ($data !== null) {
        return $data;
    }
    $path = plugin_dir_path(__FILE__) . 'assets/countries.min.json';
    if (!file_exists($path)) {
        $data = array();
        return $data;
    }
    $raw = file_get_contents($path);
    if ($raw && strncmp($raw, "\xEF\xBB\xBF", 3) === 0) {
        $raw = substr($raw, 3);
    }
    $decoded = $raw ? json_decode($raw, true) : null;
    $data = is_array($decoded) ? $decoded : array();
    return $data;
}

function ct_map_format_weather($raw_weather) {
    $raw = trim((string) $raw_weather);
    if ($raw === '') {
        return array('label' => '', 'value' => '');
    }
    if (preg_match('/^(.*?)\s*(-?\d+(?:\.\d+)?)\s*(?:°|deg)?\s*([CF])\b/i', $raw, $m)) {
        $label = trim($m[1]);
        $num   = floatval($m[2]);
        $unit  = strtoupper($m[3]);
        if ($unit === 'C') {
            $f = round($num * 9.0 / 5.0 + 32.0);
            $c = round($num);
            $val = sprintf('%s °F (%s °C)', $f, $c);
        } else {
            $f = round($num);
            $c = round(($num - 32.0) * 5.0 / 9.0);
            $val = sprintf('%s °F (%s °C)', $f, $c);
        }
        return array('label' => $label !== '' ? $label : 'Weather', 'value' => $val);
    }
    return array('label' => 'Weather', 'value' => $raw);
}

function ct_map_format_altitude($raw_alt) {
    $raw = trim((string) $raw_alt);
    if ($raw === '') {
        return '';
    }
    if (preg_match('/(-?\d+(?:[.,]\d+)?)\s*(m|ft|feet)\b/i', $raw, $m)) {
        $num  = floatval(str_replace(',', '', $m[1]));
        $unit = strtolower($m[2]);
        if ($unit === 'm') {
            $ft = round($num * 3.28084);
            $m_val = round($num);
            return sprintf('%s ft (%s m)', number_format($ft), number_format($m_val));
        }
        $ft = round($num);
        $m_val = round($num / 3.28084);
        return sprintf('%s ft (%s m)', number_format($ft), number_format($m_val));
    }
    return $raw;
}

function ct_map_render_country_silhouette_svg($cc, $lat = null, $lng = null) {
    $countries = ct_map_get_countries_data();
    $iso = strtoupper(preg_replace('/[^a-zA-Z]/', '', (string) $cc));
    $entry = ($iso !== '' && isset($countries[$iso])) ? $countries[$iso] : null;
    if (!$entry || empty($entry['d']) || empty($entry['b']) || count($entry['b']) < 4) {
        return '';
    }

    $pin_svg = '';
    if ($lat !== null && $lng !== null && is_numeric($lat) && is_numeric($lng)) {
        $b = $entry['b']; // [minLon, minLat, maxLon, maxLat]
        $span_x = max(0.01, floatval($b[2]) - floatval($b[0]));
        $span_y = max(0.01, floatval($b[3]) - floatval($b[1]));
        $px = max(4.0, min(96.0, ((floatval($lng) - floatval($b[0])) / $span_x) * 100.0));
        $py = max(4.0, min(96.0, ((floatval($b[3]) - floatval($lat)) / $span_y) * 100.0));
        $pin_svg = sprintf(
            '<circle cx="%.1f" cy="%.1f" r="5.5" fill="#0088cc" stroke="#ffffff" stroke-width="2"/>',
            $px,
            $py
        );
    }

    $svg = sprintf(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-6 -6 112 112" width="76" height="58">'
        . '<path d="%s" fill="#e2ecf5" stroke="#8aa8c4" stroke-width="2.2" stroke-linejoin="round"/>'
        . '%s</svg>',
        esc_attr($entry['d']),
        $pin_svg
    );

    return sprintf(
        '<img class="ct-meta-silhouette-svg" src="data:image/svg+xml;base64,%s" alt="%s" width="76" height="58"/>',
        base64_encode($svg),
        esc_attr(!empty($entry['n']) ? $entry['n'] : $iso)
    );
}

function ct_map_build_post_metadata_banner($post_id) {
    $cc      = strtolower(preg_replace('/[^a-z]/i', '', (string) get_post_meta($post_id, 'ct_country_code', true)));
    $loc     = trim((string) get_post_meta($post_id, 'ct_location', true));
    $weather = trim((string) get_post_meta($post_id, 'ct_weather', true));
    $alt     = trim((string) get_post_meta($post_id, 'ct_altitude', true));
    $lat     = get_post_meta($post_id, 'ct_lat', true);
    $lng     = get_post_meta($post_id, 'ct_lng', true);

    $countries = ct_map_get_countries_data();
    $iso_up    = strtoupper($cc);
    $country_name = ($iso_up !== '' && isset($countries[$iso_up]['n'])) ? $countries[$iso_up]['n'] : $loc;

    $cols = array();

    if (strlen($cc) === 2 || $country_name !== '') {
        $flag_html = strlen($cc) === 2
            ? '<img class="ct-flag-svg" src="' . esc_url("https://flagcdn.com/{$cc}.svg") . '" alt="' . esc_attr($iso_up) . '" width="20" height="14" loading="lazy"/>'
            : '';
        $display_country = $country_name !== '' ? $country_name : $iso_up;
        $cols[] = '<div class="ct-meta-col">'
            . '<div class="ct-meta-lbl">Location</div>'
            . '<div class="ct-meta-val">' . $flag_html . '<span>' . esc_html($display_country) . '</span></div>'
            . '</div>';
    }

    $w_fmt = ct_map_format_weather($weather);
    if ($w_fmt['value'] !== '') {
        $cols[] = '<div class="ct-meta-col">'
            . '<div class="ct-meta-lbl">' . esc_html($w_fmt['label']) . '</div>'
            . '<div class="ct-meta-val">' . esc_html($w_fmt['value']) . '</div>'
            . '</div>';
    }

    $alt_fmt = ct_map_format_altitude($alt);
    if ($alt_fmt !== '') {
        $cols[] = '<div class="ct-meta-col">'
            . '<div class="ct-meta-lbl">Altitude</div>'
            . '<div class="ct-meta-val">' . esc_html($alt_fmt) . '</div>'
            . '</div>';
    }

    $has_coords = ($lat !== '' && $lng !== '' && is_numeric($lat) && is_numeric($lng));
    $right_html = '';
    if ($has_coords) {
        $lat_f = floatval($lat);
        $lng_f = floatval($lng);
        $osm_url = esc_url(sprintf('https://www.openstreetmap.org/?mlat=%.5f&mlon=%.5f#map=10/%.5f/%.5f', $lat_f, $lng_f, $lat_f, $lng_f));
        $sil_svg = ct_map_render_country_silhouette_svg($cc, $lat_f, $lng_f);
        $right_html = sprintf(
            '<a class="ct-meta-map-link" href="%s" target="_blank" rel="noopener" title="Open coordinates on map">%s<span class="ct-meta-coords">%.4f, %.4f</span></a>',
            $osm_url,
            $sil_svg,
            $lat_f,
            $lng_f
        );
    }

    if (empty($cols) && $right_html === '') {
        return '';
    }

    return '<div class="ct-post-banner">'
        . '<div class="ct-meta-cols">' . implode('', $cols) . '</div>'
        . $right_html
        . '</div>';
}

add_filter('the_content', function ($content) {
    if (!is_singular('post') || !in_the_loop() || !is_main_query()) {
        return $content;
    }

    // Replace <span class="ct-flag" data-country="xx">...</span> with crisp SVG flag img
    $content = preg_replace_callback(
        '/<span class="ct-flag" data-country="([a-z]{2})">.*?<\/span>/i',
        function ($m) {
            $cc = strtolower($m[1]);
            $url = esc_url("https://flagcdn.com/{$cc}.svg");
            return '<img class="ct-flag-svg" src="' . $url . '" alt="' . esc_attr(strtoupper($cc)) . '" width="18" height="13" loading="lazy"/>';
        },
        $content
    );

    $banner = ct_map_build_post_metadata_banner(get_the_ID());
    if ($banner !== '') {
        // Remove legacy inline ct-post-meta paragraph / [ct_mini_map] shortcode so only the unified 100% banner renders
        $content = preg_replace('/<p\b[^>]*class=["\'][^"\']*ct-post-meta[^"\']*["\'][^>]*>.*?<\/p>\s*/is', '', $content);
        $content = preg_replace('/\[ct_mini_map[^\]]*\]\s*/i', '', $content);
        $content = preg_replace('/<a\b[^>]*class=["\'][^"\']*ct-mini-map-badge[^"\']*["\'][^>]*>.*?<\/a>\s*/is', '', $content);
        $content = $banner . "\n" . $content;
    }

    return $content;
}, 99);

/**
 * 6. Shortcode: [ct_trip_map category="2026-faroe-islands" gpx="https://.../track.gpx" height="520" track="..."]
 */
add_shortcode('ct_trip_map', function ($atts) {
    $a = shortcode_atts(array(
        'category'   => '',
        'gpx'        => '',
        'track'      => '',
        'style'      => get_option('ct_map_default_style', 'satellite'),
        'width'      => get_option('ct_map_default_width', '100%'),
        'height'     => strval(get_option('ct_map_default_height', 520)),
        'color'      => get_option('ct_map_default_color', ''),
        'scrollzoom' => get_option('ct_map_default_scrollzoom', '1'),
        'tiles'      => '',
    ), $atts, 'ct_trip_map');

    $allowed_styles = array('satellite', 'topo', 'terrain', 'osm');
    $map_style = strtolower(trim((string) $a['style']));
    if (!in_array($map_style, $allowed_styles, true)) {
        $map_style = 'satellite';
    }

    wp_enqueue_style('ct-leaflet-css');
    wp_enqueue_style('ct-map-css');
    wp_enqueue_script('ct-leaflet-js');
    wp_enqueue_script('ct-map-js');

    $statuses = current_user_can('edit_posts') ? array('publish', 'draft', 'future', 'private') : array('publish');
    $query_args = array(
        'post_type'      => 'post',
        'post_status'    => $statuses,
        'posts_per_page' => 250,
        'orderby'        => 'date',
        'order'          => 'ASC',
    );
    if (!empty($a['category'])) {
        if (is_numeric($a['category'])) {
            $query_args['cat'] = intval($a['category']);
        } else {
            $query_args['category_name'] = sanitize_text_field($a['category']);
        }
    }

    $markers = array();
    $q = new WP_Query($query_args);
    while ($q->have_posts()) {
        $q->the_post();
        $pid = get_the_ID();
        $lat = get_post_meta($pid, 'ct_lat', true);
        $lng = get_post_meta($pid, 'ct_lng', true);
        if ($lat === '' || $lng === '' || !is_numeric($lat) || !is_numeric($lng)) {
            continue;
        }
        $thumb        = get_the_post_thumbnail_url($pid, 'medium');
        $bubble_thumb = get_the_post_thumbnail_url($pid, 'thumbnail');
        $cc           = strtolower(preg_replace('/[^a-z]/i', '', (string) get_post_meta($pid, 'ct_country_code', true)));
        $markers[] = array(
            'id'          => $pid,
            'title'       => html_entity_decode(get_the_title($pid), ENT_QUOTES, 'UTF-8'),
            'date'        => get_the_date('M j, Y', $pid),
            'location'    => (string) get_post_meta($pid, 'ct_location', true),
            'country'     => $cc,
            'lat'         => floatval($lat),
            'lng'         => floatval($lng),
            'thumb'       => $thumb ? $thumb : '',
            'bubbleThumb' => $bubble_thumb ? $bubble_thumb : ($thumb ? $thumb : ''),
            'url'         => get_permalink($pid),
            'status'      => get_post_status($pid),
        );
    }
    wp_reset_postdata();

    $map_id = 'ct-map-' . wp_rand(1000, 999999);
    $height = max(200, min(1400, intval($a['height'])));
    $width_css = ct_map_sanitize_width($a['width']);
    $wrap_style = $width_css !== '100%'
        ? sprintf('width:%s;max-width:100%%;margin-left:auto;margin-right:auto;', esc_attr($width_css))
        : '';
    $scroll_zoom = !in_array(strtolower(trim((string) $a['scrollzoom'])), array('0', 'false', 'no', 'off'), true);
    $config = array(
        'style'      => $map_style,
        'color'      => sanitize_hex_color($a['color']) ?: '',
        'scrollZoom' => $scroll_zoom,
        'gpxUrl'     => esc_url_raw($a['gpx']),
        'track'      => $a['track'],
        'tiles'      => esc_url_raw($a['tiles']),
        'markers'    => $markers,
    );

    return sprintf(
        '<div class="ct-trip-map-wrap"%s><div id="%s" class="ct-trip-map" style="height:%dpx" data-ct-map="%s"></div></div>',
        $wrap_style ? ' style="' . $wrap_style . '"' : '',
        esc_attr($map_id),
        $height,
        esc_attr(wp_json_encode($config))
    );
});

/**
 * 7. Shortcode: [ct_mini_map country="fo" lat="62.01" lng="-6.77"]
 */
add_shortcode('ct_mini_map', function ($atts) {
    $a = shortcode_atts(array(
        'country' => '',
        'lat'     => '',
        'lng'     => '',
    ), $atts, 'ct_mini_map');

    $cc = strtolower(preg_replace('/[^a-z]/i', '', $a['country']));
    if ($a['lat'] === '' || $a['lng'] === '') {
        return '';
    }
    $lat = floatval($a['lat']);
    $lng = floatval($a['lng']);
    $osm_link = esc_url("https://www.openstreetmap.org/?mlat={$lat}&mlon={$lng}#map=10/{$lat}/{$lng}");
    $sil_svg  = ct_map_render_country_silhouette_svg($cc, $lat, $lng);
    $flag_img = strlen($cc) === 2
        ? '<img class="ct-flag-svg" src="' . esc_url("https://flagcdn.com/{$cc}.svg") . '" alt="' . esc_attr(strtoupper($cc)) . '" width="20" height="14"/>'
        : '';

    return sprintf(
        '<a class="ct-mini-map-badge ct-meta-map-link" href="%s" target="_blank" rel="noopener" title="Open on Map">%s%s <span class="ct-meta-coords">%.4f, %.4f</span></a>',
        $osm_link,
        $sil_svg !== '' ? $sil_svg : $flag_img,
        '',
        $lat,
        $lng
    );
});

/**
 * 8. Native GitHub Releases Auto-Updater (zero third-party dependencies).
 * Checks the latest public GitHub Release for clicks-and-trips-map.zip and integrates
 * directly with WordPress Admin -> Plugins ("Update now" + "Enable auto-updates").
 */
function ct_map_fetch_latest_github_release($force_refresh = false) {
    if ($force_refresh || !empty($_GET['force-check'])) {
        delete_transient('ct_map_gh_release');
    } else {
        $cached = get_transient('ct_map_gh_release');
        if ($cached !== false) {
            return $cached ?: null;
        }
    }

    $resp = wp_remote_get(
        'https://api.github.com/repos/' . CT_MAP_GITHUB_REPO . '/releases/latest',
        array(
            'timeout' => 10,
            'headers' => array(
                'Accept'     => 'application/vnd.github+json',
                'User-Agent' => 'ClicksAndTripsMap/' . CT_MAP_VERSION,
            ),
        )
    );

    if (is_wp_error($resp) || wp_remote_retrieve_response_code($resp) !== 200) {
        set_transient('ct_map_gh_release', '', 30 * MINUTE_IN_SECONDS);
        return null;
    }

    $data = json_decode(wp_remote_retrieve_body($resp));
    if (empty($data->tag_name)) {
        set_transient('ct_map_gh_release', '', 30 * MINUTE_IN_SECONDS);
        return null;
    }

    $zip_url = '';
    if (!empty($data->assets) && is_array($data->assets)) {
        foreach ($data->assets as $asset) {
            if (!empty($asset->browser_download_url) && substr($asset->name, -4) === '.zip') {
                $zip_url = $asset->browser_download_url;
                break;
            }
        }
    }

    if (!$zip_url) {
        set_transient('ct_map_gh_release', '', 30 * MINUTE_IN_SECONDS);
        return null;
    }

    $release = (object) array(
        'version'      => ltrim($data->tag_name, 'vV'),
        'package'      => $zip_url,
        'url'          => !empty($data->html_url) ? $data->html_url : 'https://github.com/' . CT_MAP_GITHUB_REPO,
        'published_at' => !empty($data->published_at) ? $data->published_at : '',
        'changelog'    => !empty($data->body) ? nl2br(esc_html($data->body)) : 'See GitHub release for details.',
    );

    set_transient('ct_map_gh_release', $release, 6 * HOUR_IN_SECONDS);
    return $release;
}

add_filter('pre_set_site_transient_update_plugins', function ($transient) {
    if (empty($transient->checked)) {
        return $transient;
    }

    $release = ct_map_fetch_latest_github_release();
    if (!$release) {
        return $transient;
    }

    $basename = plugin_basename(__FILE__);
    $item = (object) array(
        'id'          => 'https://github.com/' . CT_MAP_GITHUB_REPO,
        'slug'        => 'clicks-and-trips-map',
        'plugin'      => $basename,
        'new_version' => $release->version,
        'url'         => $release->url,
        'package'     => $release->package,
    );

    if (version_compare($release->version, CT_MAP_VERSION, '>')) {
        $transient->response[$basename] = $item;
    } else {
        $transient->no_update[$basename] = $item;
    }

    return $transient;
});

add_filter('plugins_api', function ($result, $action, $args) {
    if ($action !== 'plugin_information' || empty($args->slug) || $args->slug !== 'clicks-and-trips-map') {
        return $result;
    }

    $release = ct_map_fetch_latest_github_release();
    if (!$release) {
        return $result;
    }

    return (object) array(
        'name'          => 'Clicks & Trips Map & Metadata',
        'slug'          => 'clicks-and-trips-map',
        'version'       => $release->version,
        'author'        => '<a href="https://github.com/AssiduousPanda">Nathaniel Stott</a>',
        'homepage'      => 'https://github.com/' . CT_MAP_GITHUB_REPO,
        'download_link' => $release->package,
        'last_updated'  => $release->published_at,
        'sections'      => array(
            'description' => 'Lightweight, zero-database interactive GPX & photo-bubble trip maps ([ct_trip_map]), post location/flag meta box, and SVG country flag metadata line for Travel Book Studio.',
            'changelog'   => $release->changelog,
        ),
    );
}, 10, 3);

add_action('delete_site_transient_update_plugins', function () {
    delete_transient('ct_map_gh_release');
});

add_action('upgrader_process_complete', function ($upgrader, $options) {
    if (!empty($options['action']) && $options['action'] === 'update' && !empty($options['type']) && $options['type'] === 'plugin') {
        delete_transient('ct_map_gh_release');
    }
}, 10, 2);

/**
 * 9. WordPress Admin -> Settings -> Clicks & Trips Map (Global Map Defaults).
 */
add_action('admin_menu', function () {
    add_options_page(
        'Clicks & Trips Map Settings',
        'Clicks & Trips Map',
        'manage_options',
        'ct-map-settings',
        'ct_map_render_settings_page'
    );
});

function ct_map_sanitize_width($val) {
    $s = trim((string) $val);
    if (preg_match('/^(\d{1,3})%$/', $s, $m)) {
        $pct = max(20, min(100, intval($m[1])));
        return $pct . '%';
    }
    if (preg_match('/^(\d{2,4})(?:px)?$/i', $s, $m)) {
        $px = max(200, min(2400, intval($m[1])));
        return $px . 'px';
    }
    return '100%';
}

add_action('admin_init', function () {
    register_setting('ct_map_settings_group', 'ct_map_default_style', array(
        'type'              => 'string',
        'sanitize_callback' => function ($val) {
            $val = strtolower(trim((string) $val));
            return in_array($val, array('satellite', 'topo', 'terrain', 'osm'), true) ? $val : 'satellite';
        },
        'default'           => 'satellite',
    ));
    register_setting('ct_map_settings_group', 'ct_map_default_width', array(
        'type'              => 'string',
        'sanitize_callback' => 'ct_map_sanitize_width',
        'default'           => '100%',
    ));
    register_setting('ct_map_settings_group', 'ct_map_default_height', array(
        'type'              => 'integer',
        'sanitize_callback' => function ($val) {
            return max(200, min(1400, intval($val ?: 520)));
        },
        'default'           => 520,
    ));
    register_setting('ct_map_settings_group', 'ct_map_default_color', array(
        'type'              => 'string',
        'sanitize_callback' => function ($val) {
            $c = sanitize_hex_color(trim((string) $val));
            return $c ? $c : '';
        },
        'default'           => '',
    ));
    register_setting('ct_map_settings_group', 'ct_map_default_scrollzoom', array(
        'type'              => 'string',
        'sanitize_callback' => function ($val) {
            return !empty($val) ? '1' : '0';
        },
        'default'           => '1',
    ));
});

add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    $url = admin_url('options-general.php?page=ct-map-settings');
    array_unshift($links, '<a href="' . esc_url($url) . '">Settings</a>');
    return $links;
});

function ct_map_render_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $style      = get_option('ct_map_default_style', 'satellite');
    $width      = ct_map_sanitize_width(get_option('ct_map_default_width', '100%'));
    $height     = intval(get_option('ct_map_default_height', 520));
    $color      = (string) get_option('ct_map_default_color', '');
    $scrollzoom = get_option('ct_map_default_scrollzoom', '1') !== '0';
    ?>
    <div class="wrap">
        <h1>Clicks &amp; Trips Map Settings</h1>
        <p>Configure site-wide defaults for <code>[ct_trip_map]</code>. Any shortcode can still override these with <code>style="..."</code>, <code>height="..."</code>, or <code>color="..."</code>.</p>
        <form method="post" action="options.php">
            <?php settings_fields('ct_map_settings_group'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="ct_map_default_style">Default Map Style</label></th>
                    <td>
                        <select id="ct_map_default_style" name="ct_map_default_style">
                            <option value="satellite" <?php selected($style, 'satellite'); ?>>Satellite + Labels (FindPenguins Book Style)</option>
                            <option value="topo" <?php selected($style, 'topo'); ?>>Topo / Hiking Trails (OpenTopoMap)</option>
                            <option value="terrain" <?php selected($style, 'terrain'); ?>>Natural Terrain + Labels (Esri Shaded Relief)</option>
                            <option value="osm" <?php selected($style, 'osm'); ?>>Street Map (OpenStreetMap)</option>
                        </select>
                        <p class="description">Override per map with e.g. <code>[ct_trip_map category="2025-galicia" style="topo"]</code>.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="ct_map_default_width">Default Map Width</label></th>
                    <td>
                        <input type="text" id="ct_map_default_width" name="ct_map_default_width" value="<?php echo esc_attr($width); ?>" placeholder="100%" class="small-text"/>
                        <p class="description">Percentage (e.g. <code>100%</code>, <code>80%</code>) or pixels (e.g. <code>650px</code>).</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="ct_map_default_height">Default Map Height (px)</label></th>
                    <td>
                        <input type="number" id="ct_map_default_height" name="ct_map_default_height" value="<?php echo esc_attr($height); ?>" min="200" max="1400" class="small-text"/> px
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="ct_map_default_color">Default Route Line Color</label></th>
                    <td>
                        <input type="text" id="ct_map_default_color" name="ct_map_default_color" value="<?php echo esc_attr($color); ?>" placeholder="Auto (white on satellite, blue on others)" class="regular-text"/>
                        <p class="description">Optional hex color (e.g. <code>#ffffff</code> or <code>#0088cc</code>). Leave blank for automatic contrast.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="ct_map_default_scrollzoom">Scroll &amp; Pinch Zoom</label></th>
                    <td>
                        <label><input type="checkbox" id="ct_map_default_scrollzoom" name="ct_map_default_scrollzoom" value="1" <?php checked($scrollzoom); ?>/> Allow mouse scroll-wheel &amp; touch pinch zoom by default</label>
                        <p class="description">Override per map with <code>scrollzoom="false"</code> or <code>scrollzoom="true"</code>.</p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}
