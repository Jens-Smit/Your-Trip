(function () {
    'use strict';

    function escapeHtml(value) {
        var element = document.createElement('div');
        element.textContent = String(value);
        return element.innerHTML;
    }

    var MOBILITY_STYLES = {
        walk: { color: '#2563eb', dashArray: null, label: 'Zu Fuß' },
        public_transport: { color: '#2563eb', dashArray: '8 6', label: 'Öffentliche Verkehrsmittel (Weg als Fußweg)' },
        rental_car: { color: '#d97706', dashArray: null, label: 'PKW' },
        bike: { color: '#2a7f62', dashArray: null, label: 'Fahrrad' }
    };

    function initMap(container) {
        if (typeof window.L === 'undefined') {
            return;
        }

        var dataElement = container.parentElement.querySelector('.day-map-data');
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
            meal: 'trip-map-marker-meal'
        };
        var kindEmojis = {
            activity: '🎯',
            meal: '🍝'
        };
        var kindLabels = {
            activity: 'Aktivität im Tagesplan',
            meal: 'Mahlzeit im Tagesplan'
        };

        var bounds = [];
        var hasMarkers = false;

        (data.markers || []).forEach(function (marker) {
            if (typeof marker.lat !== 'number' || typeof marker.lon !== 'number') {
                return;
            }

            hasMarkers = true;
            bounds.push([marker.lat, marker.lon]);
            var label = escapeHtml(marker.label || '');
            window.L.marker([marker.lat, marker.lon], {
                icon: window.L.divIcon({
                    className: 'trip-map-marker ' + (kindClasses[marker.kind] || kindClasses.activity),
                    html: '<span>' + (kindEmojis[marker.kind] || kindEmojis.activity) + '</span>',
                    iconSize: [28, 28],
                    iconAnchor: [14, 14]
                })
            }).addTo(map).bindPopup('<strong>' + label + '</strong><br>' + escapeHtml(kindLabels[marker.kind] || ''));
        });

        (data.routes || []).forEach(function (route) {
            var points = (route.points || []).filter(function (point) {
                return typeof point.lat === 'number' && typeof point.lon === 'number';
            }).map(function (point) {
                bounds.push([point.lat, point.lon]);
                return [point.lat, point.lon];
            });

            if (points.length >= 2) {
                var style = MOBILITY_STYLES[route.mobility] || MOBILITY_STYLES.walk;
                var info = style.label;
                if (route.source === 'ors' && typeof route.distanceMeters === 'number' && typeof route.durationSeconds === 'number') {
                    info += ' · ' + (route.distanceMeters / 1000).toFixed(1).replace('.', ',') + ' km · ca. ' + Math.round(route.durationSeconds / 60) + ' Min.';
                } else {
                    info += ' · Luftlinie (kein berechneter Weg)';
                }
                window.L.polyline(points, {
                    color: style.color,
                    dashArray: style.dashArray,
                    weight: 3,
                    opacity: 0.8
                }).addTo(map).bindTooltip(info);
            }
        });

        if (hasMarkers || bounds.length > 0) {
            map.fitBounds(bounds, { padding: [24, 24], maxZoom: 15 });
        } else if (typeof data.centerLat === 'number' && typeof data.centerLon === 'number') {
            map.setView([data.centerLat, data.centerLon], 12);
        } else {
            map.setView([20, 10], 2);
        }
    }

    function boot() {
        document.querySelectorAll('[data-day-map]').forEach(initMap);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
