(function () {
    'use strict';

    function normalize(value) {
        return String(value || '').toLowerCase().trim();
    }

    function escapeHtml(value) {
        var element = document.createElement('div');
        element.textContent = String(value);
        return element.innerHTML;
    }

    var mapMarkers = [];

    function initMap() {
        var container = document.getElementById('destination-map');
        if (!container || typeof window.L === 'undefined') {
            return;
        }

        var dataElement = document.getElementById('destination-map-data');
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

        var bounds = [];

        (data.markers || []).forEach(function (entry) {
            var icon = window.L.divIcon({
                className: 'trip-map-pin',
                html: '<span class="trip-map-pin-emoji">📍</span>',
                iconSize: [26, 26],
                iconAnchor: [13, 13],
                popupAnchor: [0, -12]
            });

            var popup = '<strong>' + escapeHtml(entry.name) + '</strong><br>' +
                escapeHtml(entry.country);
            if (entry.tagline) {
                popup += '<br><span class="text-xs">' + escapeHtml(entry.tagline) + '</span>';
            }
            if (entry.detailUrl) {
                popup += '<br><a href="' + escapeHtml(entry.detailUrl) + '">Reiseziel ansehen</a>';
            }

            var marker = window.L.marker([entry.lat, entry.lon], { icon: icon }).addTo(map).bindPopup(popup);
            marker.destinationSearch = normalize(entry.name) + ' ' + normalize(entry.country);
            marker.destinationCountry = normalize(entry.country);
            mapMarkers.push({ marker: marker, map: map });
            bounds.push([entry.lat, entry.lon]);
        });

        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [24, 24], maxZoom: 14 });
        }
    }

    function applyMapFilter(query, country) {
        var needle = normalize(query);
        var countryValue = normalize(country);

        mapMarkers.forEach(function (entry) {
            var matches = (needle === '' || entry.marker.destinationSearch.indexOf(needle) !== -1)
                && (countryValue === '' || entry.marker.destinationCountry === countryValue);
            var visible = entry.map.hasLayer(entry.marker);
            if (matches && !visible) {
                entry.marker.addTo(entry.map);
            } else if (!matches && visible) {
                entry.map.removeLayer(entry.marker);
            }
        });
    }

    function applyCardFilter(query, country) {
        var cards = document.querySelectorAll('[data-destination-card]');
        if (cards.length === 0) {
            return;
        }

        var needle = normalize(query);
        var countryValue = normalize(country);
        var visible = 0;

        cards.forEach(function (card) {
            var matches = (needle === '' || String(card.getAttribute('data-destination-search') || '').indexOf(needle) !== -1)
                && (countryValue === '' || normalize(card.getAttribute('data-destination-country')) === countryValue);
            card.style.display = matches ? '' : 'none';
            if (matches) {
                visible += 1;
            }
        });

        var counter = document.querySelector('[data-destination-count]');
        if (counter !== null) {
            counter.textContent = String(visible);
        }

        var emptyState = document.querySelector('[data-destination-empty]');
        if (emptyState !== null) {
            emptyState.style.display = visible === 0 ? '' : 'none';
        }
    }

    function initFilters() {
        var mapSearch = document.querySelector('[data-destination-map-search]');
        var queryInput = document.querySelector('[data-destination-filter-query]');
        var countryInput = document.querySelector('[data-destination-filter-country]');

        if (mapSearch !== null) {
            mapSearch.addEventListener('input', function () {
                applyMapFilter(mapSearch.value, '');
            });
        }

        if (queryInput === null && countryInput === null) {
            return;
        }

        var onInput = function () {
            var query = queryInput !== null ? queryInput.value : '';
            var country = countryInput !== null ? countryInput.value : '';
            applyMapFilter(query, country);
            applyCardFilter(query, country);
        };

        if (queryInput !== null) {
            queryInput.addEventListener('input', onInput);
        }
        if (countryInput !== null) {
            countryInput.addEventListener('change', onInput);
        }
    }

    initMap();
    initFilters();
})();
