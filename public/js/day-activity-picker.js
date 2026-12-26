(function () {
    'use strict';

    var modal = document.getElementById('day-activity-picker');
    if (!modal) {
        return;
    }

    var scriptTag = document.querySelector('script[data-picker-search-url]');
    if (!scriptTag) {
        return;
    }

    var searchUrlTemplate = scriptTag.getAttribute('data-picker-search-url') || '';
    var searchInput = document.getElementById('picker-search');
    var resultsContainer = document.getElementById('picker-results');
    var filtersContainer = document.getElementById('picker-filters');
    var mapContainer = document.getElementById('picker-map');
    var form = document.getElementById('picker-form');
    if (!searchInput || !resultsContainer || !filtersContainer || !form) {
        return;
    }

    var dayIndexInput = form.querySelector('[data-picker-day-index]');
    var startMinutesInput = form.querySelector('[data-picker-start-minutes]');
    var placeSlugInput = form.querySelector('[data-picker-place-slug]');
    var activityIdInput = form.querySelector('[data-picker-activity-id]');
    var titleInput = document.getElementById('picker-title');
    var timeInput = document.getElementById('picker-time');
    var durationInput = document.getElementById('picker-duration');
    var dayLabel = modal.querySelector('[data-picker-day-label]');

    var currentDayIndex = 1;
    var activeCategory = '';
    var searchTimer = null;
    var map = null;
    var markerLayer = null;

    function escapeHtml(value) {
        var element = document.createElement('div');
        element.textContent = String(value == null ? '' : value);
        return element.innerHTML;
    }

    function minutesToTime(minutes) {
        minutes = Math.max(0, Math.min(1439, minutes));
        return String(Math.floor(minutes / 60)).padStart(2, '0') + ':' + String(minutes % 60).padStart(2, '0');
    }

    function timeToMinutes(value) {
        var parts = String(value || '').split(':');
        if (parts.length < 2) {
            return 540;
        }
        var hours = parseInt(parts[0], 10) || 0;
        var minutes = parseInt(parts[1], 10) || 0;
        return Math.max(0, Math.min(1439, hours * 60 + minutes));
    }

    function open(dayIndex, defaultStartMinutes) {
        currentDayIndex = dayIndex;
        if (dayLabel) {
            dayLabel.textContent = 'Tag ' + dayIndex;
        }
        if (dayIndexInput) {
            dayIndexInput.value = String(dayIndex);
        }
        if (timeInput) {
            timeInput.value = minutesToTime(defaultStartMinutes);
        }
        if (startMinutesInput) {
            startMinutesInput.value = String(defaultStartMinutes);
        }
        activeCategory = '';
        if (searchInput) {
            searchInput.value = '';
        }
        clearSelection();
        modal.style.display = 'flex';
        loadResults();
        if (searchInput) {
            searchInput.focus();
        }
    }

    function close() {
        modal.style.display = 'none';
    }

    function clearSelection() {
        if (titleInput) {
            titleInput.value = '';
        }
        if (durationInput) {
            durationInput.value = '90';
        }
        if (placeSlugInput) {
            placeSlugInput.value = '';
        }
        if (activityIdInput) {
            activityIdInput.value = '';
        }
    }

    function ensureMap() {
        if (map || typeof window.L === 'undefined' || !mapContainer) {
            return;
        }

        map = window.L.map(mapContainer, { scrollWheelZoom: false });
        window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>-Mitwirkende'
        }).addTo(map);
        markerLayer = window.L.layerGroup().addTo(map);
    }

    function renderMarkers(items) {
        if (!map || !markerLayer) {
            return;
        }

        markerLayer.clearLayers();
        var bounds = [];
        items.forEach(function (item) {
            if (typeof item.lat !== 'number' || typeof item.lon !== 'number') {
                return;
            }

            bounds.push([item.lat, item.lon]);
            window.L.marker([item.lat, item.lon], {
                icon: window.L.divIcon({
                    className: 'trip-map-marker trip-map-marker-activity',
                    html: '<span>' + (item.type === 'place' ? '📸' : '🎯') + '</span>',
                    iconSize: [28, 28],
                    iconAnchor: [14, 14]
                })
            }).addTo(markerLayer).bindPopup('<strong>' + escapeHtml(item.name) + '</strong><br>' + escapeHtml(item.category || ''));
        });

        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [16, 16], maxZoom: 15 });
        } else {
            map.setView([20, 10], 2);
        }
    }

    function renderFilters(categories) {
        filtersContainer.textContent = '';
        var allButton = document.createElement('button');
        allButton.type = 'button';
        allButton.className = activeCategory === '' ? 'btn btn-sm' : 'btn btn-secondary btn-sm';
        allButton.textContent = 'Alle';
        allButton.addEventListener('click', function () {
            activeCategory = '';
            loadResults();
        });
        filtersContainer.appendChild(allButton);

        categories.forEach(function (category) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = activeCategory === category ? 'btn btn-sm' : 'btn btn-secondary btn-sm';
            button.textContent = category;
            button.addEventListener('click', function () {
                activeCategory = category;
                loadResults();
            });
            filtersContainer.appendChild(button);
        });
    }

    function renderResults(items) {
        resultsContainer.textContent = '';
        if (items.length === 0) {
            var empty = document.createElement('p');
            empty.className = 'text-sm text-muted';
            empty.textContent = 'Keine Treffer. Versuche einen anderen Suchbegriff oder Filter.';
            resultsContainer.appendChild(empty);
            return;
        }

        items.forEach(function (item) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-secondary btn-sm';
            button.style.display = 'block';
            button.style.width = '100%';
            button.style.textAlign = 'left';
            button.innerHTML = '<strong>' + escapeHtml(item.name) + '</strong> <span class="text-xs text-muted">(' + escapeHtml(item.category) + ' · ca. ' + item.durationMinutes + ' Min.)</span>';
            button.addEventListener('click', function () {
                if (titleInput) {
                    titleInput.value = item.name;
                }
                if (durationInput) {
                    durationInput.value = String(item.durationMinutes < 15 ? 15 : item.durationMinutes);
                }
                if (placeSlugInput) {
                    placeSlugInput.value = item.type === 'place' ? item.ref : '';
                }
                if (activityIdInput) {
                    activityIdInput.value = item.type === 'activity' ? item.ref : '';
                }
            });
            resultsContainer.appendChild(button);
        });
    }

    function loadResults() {
        var url = searchUrlTemplate.replace('/DAY/', '/' + currentDayIndex + '/');
        var params = new URLSearchParams();
        if (searchInput && searchInput.value.trim() !== '') {
            params.set('q', searchInput.value.trim());
        }
        if (activeCategory !== '') {
            params.set('category', activeCategory);
        }
        var query = params.toString();
        url += (query !== '' ? '?' + query : '');

        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                renderFilters(data.categories || []);
                renderResults(data.items || []);
                renderMarkers(data.items || []);
            })
            .catch(function () {
                resultsContainer.textContent = '';
                var error = document.createElement('p');
                error.className = 'text-sm text-muted';
                error.textContent = 'Die Suche ist derzeit nicht verfügbar.';
                resultsContainer.appendChild(error);
            });
    }

    document.querySelectorAll('[data-open-day-picker]').forEach(function (button) {
        button.addEventListener('click', function () {
            var dayIndex = parseInt(button.getAttribute('data-open-day-picker'), 10) || 1;
            var defaultStart = parseInt(button.getAttribute('data-default-start'), 10) || 540;
            ensureMap();
            open(dayIndex, defaultStart);
        });
    });

    modal.querySelectorAll('[data-picker-close]').forEach(function (element) {
        element.addEventListener('click', close);
    });

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            close();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && modal.style.display !== 'none') {
            close();
        }
    });

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            if (searchTimer !== null) {
                window.clearTimeout(searchTimer);
            }
            searchTimer = window.setTimeout(loadResults, 300);
        });
    }

    form.addEventListener('submit', function () {
        if (timeInput && startMinutesInput) {
            startMinutesInput.value = String(timeToMinutes(timeInput.value));
        }
    });
})();
