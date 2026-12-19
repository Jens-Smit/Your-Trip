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
    window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>-Mitwirkende'
    }).addTo(map);

    var kindClasses = {
        activity: 'trip-map-marker-activity',
        accommodation: 'trip-map-marker-accommodation',
        gastronomy: 'trip-map-marker-gastronomy',
        meal: 'trip-map-marker-meal',
        lodging: 'trip-map-marker-lodging'
    };
    var kindColors = {
        activity: '#1d3557',
        accommodation: '#2a7f62',
        gastronomy: '#d8912c',
        meal: '#b0413e',
        lodging: '#5b4a8a',
        transit: '#43678c'
    };
    var bounds = [];
    var hasMarkers = false;

    (data.markers || []).forEach(function (marker) {
        hasMarkers = true;
        bounds.push([marker.lat, marker.lon]);
        window.L.circleMarker([marker.lat, marker.lon], {
            radius: 7,
            className: kindClasses[marker.kind] || '',
            fillColor: kindColors[marker.kind] || '#1d3557',
            fillOpacity: 0.9,
            color: '#ffffff',
            weight: 1
        }).addTo(map).bindPopup(marker.note ? marker.label + ' (' + marker.note + ')' : marker.label);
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
})();
