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
    window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>-Mitwirkende'
    }).addTo(map);

    var overlays = {};
    var bounds = [];
    var categories = {};

    (data.markers || []).forEach(function (marker) {
        var layer = overlays[marker.category];
        if (!layer) {
            layer = window.L.layerGroup();
            overlays[marker.category] = layer;
            categories[marker.category] = marker.categoryLabel;
        }

        var icon = window.L.divIcon({
            className: 'activity-map-marker',
            html: '<svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true">' +
                '<circle cx="9" cy="9" r="8" fill="' + marker.color + '" stroke="#ffffff" stroke-width="1.5"/>' +
                '</svg>',
            iconSize: [18, 18],
            iconAnchor: [9, 9]
        });

        var popup = '<strong>' + escapeHtml(marker.name) + '</strong><br>' +
            escapeHtml(marker.categoryLabel) + '<br>' +
            '♥ ' + marker.likeCount + ' Likes' + (marker.liked ? ' (von dir geliked)' : '') + '<br>' +
            '<a href="' + escapeHtml(marker.detailUrl) + '">Details ansehen</a>';

        window.L.marker([marker.lat, marker.lon], { icon: icon }).addTo(layer).bindPopup(popup);
        bounds.push([marker.lat, marker.lon]);
    });

    Object.keys(overlays).forEach(function (category) {
        overlays[category].addTo(map);
    });

    if (Object.keys(overlays).length > 0) {
        window.L.control.layers({}, overlays, { collapsed: false }).addTo(map);
    }

    if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [24, 24], maxZoom: 14 });
    } else if (data.centerLat !== null && data.centerLon !== null) {
        map.setView([data.centerLat, data.centerLon], 12);
    }

    function escapeHtml(value) {
        var element = document.createElement('div');
        element.textContent = String(value);
        return element.innerHTML;
    }
})();
