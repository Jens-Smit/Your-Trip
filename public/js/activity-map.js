(function () {
    'use strict';

    var container = document.getElementById('activity-map');
    if (!container || typeof window.L === 'undefined') {
        return;
    }

    var dataElement = document.getElementById('activity-map-data');
    if (!dataElement) {
        return;
    }

    var data;
    try {
        data = JSON.parse(dataElement.textContent || '{}');
    } catch (error) {
        return;
    }

    var map = window.L.map(container, { scrollWheelZoom: false });
    window.L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
        subdomains: 'abcd',
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>-Mitwirkende, &copy; <a href="https://carto.com/" rel="noopener">CARTO</a>'
    }).addTo(map);

    function escapeHtml(value) {
        var element = document.createElement('div');
        element.textContent = String(value);
        return element.innerHTML;
    }

    var overlays = {};
    var bounds = [];
    var categories = {};

    (data.markers || []).forEach(function (marker) {
        var layerKey = marker.kind === 'activity' ? 'activity-' + marker.category : marker.kind;
        var layer = overlays[layerKey];
        if (!layer) {
            layer = window.L.layerGroup();
            overlays[layerKey] = layer;
            categories[layerKey] = marker.kind === 'activity' ? marker.categoryLabel : marker.kindLabel;
        }

        var icon = window.L.divIcon({
            className: 'trip-map-pin',
            html: '<span class="trip-map-pin-emoji" title="' + escapeHtml(categories[layerKey]) + '">' + escapeHtml(marker.emoji || '📍') + '</span>',
            iconSize: [26, 26],
            iconAnchor: [13, 13],
            popupAnchor: [0, -12]
        });

        var popup = '<strong>' + escapeHtml(marker.name) + '</strong><br>' +
            escapeHtml(marker.categoryLabel || marker.kindLabel);
        if (marker.kind === 'activity') {
            popup += '<br>♥ ' + marker.likeCount + ' Likes' + (marker.liked ? ' (von dir geliked)' : '');
        }
        if (marker.detailUrl) {
            popup += '<br><a href="' + escapeHtml(marker.detailUrl) + '">Details ansehen</a>';
        }

        window.L.marker([marker.lat, marker.lon], { icon: icon }).addTo(layer).bindPopup(popup);
        bounds.push([marker.lat, marker.lon]);
    });

    Object.keys(overlays).forEach(function (layerKey) {
        overlays[layerKey].addTo(map);
    });

    if (Object.keys(overlays).length > 0) {
        window.L.control.layers({}, overlays, { collapsed: true }).addTo(map);
    }

    if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [24, 24], maxZoom: 14 });
    } else if (data.centerLat !== null && data.centerLon !== null) {
        map.setView([data.centerLat, data.centerLon], 12);
    }
})();
