(function () {
  function escHtml(s) {
    return String(s || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function parseGpxPoints(xmlText) {
    const parser = new DOMParser();
    const doc = parser.parseFromString(xmlText, 'application/xml');
    const pts = [];
    const trkpts = doc.querySelectorAll('trkpt, rtept');
    trkpts.forEach(function (el) {
      const lat = parseFloat(el.getAttribute('lat'));
      const lon = parseFloat(el.getAttribute('lon'));
      if (!isNaN(lat) && !isNaN(lon)) pts.push([lat, lon]);
    });
    return pts;
  }

  function decodeInlineTrack(encoded) {
    if (!encoded) return [];
    try {
      const parsed = JSON.parse(atob(encoded));
      if (Array.isArray(parsed)) return parsed;
    } catch (e) {}
    return [];
  }

  function initMap(container) {
    if (typeof L === 'undefined') return;
    let cfg = {};
    try {
      cfg = JSON.parse(container.getAttribute('data-ct-map') || '{}');
    } catch (e) {
      return;
    }

    const map = L.map(container, {
      scrollWheelZoom: cfg.scrollZoom !== false,
      touchZoom: true,
      bounceAtZoomLimits: false
    });
    const styleName = (cfg.style || 'satellite').toLowerCase();

    if (cfg.tiles) {
      L.tileLayer(cfg.tiles, {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap contributors'
      }).addTo(map);
    } else if (styleName === 'topo') {
      L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
        maxZoom: 17,
        attribution: 'Map data: &copy; OpenStreetMap contributors, SRTM | Style: &copy; OpenTopoMap'
      }).addTo(map);
    } else if (styleName === 'terrain') {
      L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Shaded_Relief/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 13,
        attribution: 'Tiles &copy; Esri'
      }).addTo(map);
      L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 13,
        pane: 'overlayPane'
      }).addTo(map);
    } else if (styleName === 'osm') {
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap contributors'
      }).addTo(map);
    } else {
      // 'satellite' (FindPenguins book style): Esri World Imagery + place/country labels
      L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 18,
        attribution: 'Tiles &copy; Esri &mdash; Source: Esri, Maxar, Earthstar Geographics'
      }).addTo(map);
      L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 18,
        pane: 'overlayPane'
      }).addTo(map);
    }

    const bounds = L.latLngBounds([]);
    const markers = Array.isArray(cfg.markers) ? cfg.markers : [];

    // 1. Draw photo-bubble markers for each post with coordinates
    markers.forEach(function (m) {
      const ll = [m.lat, m.lng];
      bounds.extend(ll);

      const bubbleImg = m.bubbleThumb || m.thumb;
      const iconHtml = bubbleImg
        ? '<div class="ct-photo-bubble"><img src="' + escHtml(bubbleImg) + '" alt="' + escHtml(m.title) + '"/></div>'
        : '<div class="ct-photo-bubble-dot"></div>';

      const icon = L.divIcon({
        className: 'ct-bubble-icon',
        html: iconHtml,
        iconSize: bubbleImg ? [48, 48] : [16, 16],
        iconAnchor: bubbleImg ? [24, 24] : [8, 8]
      });

      const draftBadge = m.status && m.status !== 'publish' ? ' <em>(Draft)</em>' : '';
      const heroHtml = m.thumb ? '<img class="ct-popup-hero" src="' + escHtml(m.thumb) + '" alt=""/>' : '';
      const subParts = [m.date, m.location].filter(Boolean).map(escHtml).join(' · ');
      const popupHtml =
        '<div class="ct-popup-card">' +
          heroHtml +
          '<div class="ct-popup-title">' + escHtml(m.title) + draftBadge + '</div>' +
          (subParts ? '<div class="ct-popup-sub">' + subParts + '</div>' : '') +
          '<a class="ct-popup-link" href="' + escHtml(m.url) + '">Read Entry &rarr;</a>' +
        '</div>';

      L.marker(ll, { icon: icon }).addTo(map).bindPopup(popupHtml, { maxWidth: 250 });
    });

    // 2. Draw route track from GPX URL (preferred) or inline fallback track
    const routeColor = cfg.color || (styleName === 'satellite' ? '#ffffff' : '#0088cc');
    const drawCoords = function (pts) {
      if (!pts || pts.length < 2) return;
      if (styleName === 'satellite' && !cfg.color) {
        L.polyline(pts, { color: '#0f172a', weight: 5.5, opacity: 0.45 }).addTo(map);
      }
      const poly = L.polyline(pts, {
        color: routeColor,
        weight: 3.5,
        opacity: 0.92
      }).addTo(map);
      bounds.extend(poly.getBounds());
      map.fitBounds(bounds, { padding: [36, 36], maxZoom: 12 });
    };

    if (cfg.gpxUrl) {
      fetch(cfg.gpxUrl)
        .then(function (r) { return r.ok ? r.text() : ''; })
        .then(function (xml) {
          const pts = xml ? parseGpxPoints(xml) : [];
          if (pts.length >= 2) {
            drawCoords(pts);
          } else {
            drawCoords(decodeInlineTrack(cfg.track));
          }
        })
        .catch(function () {
          drawCoords(decodeInlineTrack(cfg.track));
        });
    } else if (cfg.track) {
      drawCoords(decodeInlineTrack(cfg.track));
    }

    if (bounds.isValid()) {
      const ne = bounds.getNorthEast();
      const sw = bounds.getSouthWest();
      if (ne.equals(sw)) {
        map.setView(bounds.getCenter(), 10);
      } else {
        map.fitBounds(bounds, { padding: [36, 36], maxZoom: 12 });
      }
    } else {
      map.setView([20, 0], 2);
    }

    // Recalculate tile layout after WordPress theme/block layout settles
    setTimeout(function () { map.invalidateSize(); }, 150);
    setTimeout(function () { map.invalidateSize(); }, 600);
    if (typeof ResizeObserver !== 'undefined') {
      new ResizeObserver(function () { map.invalidateSize(); }).observe(container);
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.ct-trip-map[data-ct-map]').forEach(initMap);
  });
})();
