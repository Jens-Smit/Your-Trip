(function () {
    'use strict';

    var container = document.getElementById('trip-map');
    if (!container || typeof window.L === 'undefined') {
        return;
    }

    var dataElement = document.getElementById('trip-map-data');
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

    var kindClasses = {
        activity: 'trip-map-marker-activity',
        sight: 'trip-map-marker-sight',
        accommodation: 'trip-map-marker-accommodation',
        gastronomy: 'trip-map-marker-gastronomy',
        meal: 'trip-map-marker-meal',
        lodging: 'trip-map-marker-lodging'
    };
    var kindEmojis = {
        activity: '🎯',
        sight: '📸',
        accommodation: '🏨',
        gastronomy: '🍽️',
        meal: '🍝',
        lodging: '🛏️',
        transit: '🚏'
    };
    var kindLabels = {
        activity: 'Aktivität im Tagesplan',
        sight: 'Sehenswürdigkeit',
        accommodation: 'Unterkunft am Reiseziel',
        gastronomy: 'Gastronomie am Reiseziel',
        meal: 'Mahlzeit im Tagesplan',
        lodging: 'Unterkunft im Reiseplan',
        transit: 'Haltestelle'
    };
    var bounds = [];
    var hasMarkers = false;

    function escapeHtml(value) {
        var element = document.createElement('div');
        element.textContent = String(value);
        return element.innerHTML;
    }

    function markerIcon(kind) {
        var emoji = kindEmojis[kind] || '📍';
        return window.L.divIcon({
            className: 'trip-map-pin ' + (kindClasses[kind] || ''),
            html: '<span class="trip-map-pin-emoji" title="' + escapeHtml(kindLabels[kind] || '') + '">' + emoji + '</span>',
            iconSize: [26, 26],
            iconAnchor: [13, 13],
            popupAnchor: [0, -12]
        });
    }

    (data.markers || []).forEach(function (marker) {
        hasMarkers = true;
        bounds.push([marker.lat, marker.lon]);
        var popup = '<strong>' + escapeHtml(marker.label) + '</strong><br>' +
            escapeHtml(kindLabels[marker.kind] || marker.kind) +
            (marker.note ? '<br><span class="trip-map-popup-note">' + escapeHtml(marker.note) + '</span>' : '');
        window.L.marker([marker.lat, marker.lon], { icon: markerIcon(marker.kind) })
            .addTo(map)
            .bindPopup(popup);
    });

    (data.routes || []).forEach(function (route) {
        var points = (route.points || []).map(function (point) {
            return [point.lat, point.lon];
        });
        if (points.length >= 2) {
            window.L.polyline(points, {
                color: '#1d3557',
                weight: 2,
                opacity: 0.7,
                dashArray: '6 4'
            }).addTo(map).bindPopup('Verbindungen Tag ' + route.dayIndex + ' (Luftlinie)');
        }
    });

    if (hasMarkers) {
        map.fitBounds(bounds, { padding: [24, 24] });
    } else if (data.centerLat !== null && data.centerLon !== null) {
        map.setView([data.centerLat, data.centerLon], 12);
    } else {
        map.setView([50.11, 8.68], 4);
    }

    var legendToggle = document.getElementById('trip-map-legend-toggle');
    var legend = document.getElementById('trip-map-legend');
    if (legendToggle && legend) {
        legendToggle.addEventListener('click', function () {
            var visible = !legend.hasAttribute('hidden');
            if (visible) {
                legend.setAttribute('hidden', '');
                legendToggle.textContent = 'Legende einblenden';
            } else {
                legend.removeAttribute('hidden');
                legendToggle.textContent = 'Legende ausblenden';
            }
            legendToggle.setAttribute('aria-pressed', String(!visible));
        });
    }
})();
