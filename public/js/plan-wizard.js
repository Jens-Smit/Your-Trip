(function () {
    'use strict';

    var startInput = document.getElementById('trip_planning_request_startDate');
    var endInput = document.getElementById('trip_planning_request_endDate');
    var button = document.getElementById('travel-range-button');
    var buttonLabel = document.getElementById('travel-range-button-label');
    var calendar = document.getElementById('travel-range-calendar');

    if (!startInput || !endInput || !button || !buttonLabel || !calendar) {
        return;
    }

    var MONTHS = [
        'Januar', 'Februar', 'Maerz', 'April', 'Mai', 'Juni',
        'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'
    ];
    var WEEKDAYS = ['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'];

    var minIso = startInput.min || new Date().toISOString().slice(0, 10);
    var minDate = parseIso(minIso) || new Date();
    var viewDate = startInput.value ? parseIso(startInput.value) : new Date(minDate.getTime());
    var pendingStart = null;

    function parseIso(value) {
        if (!value) {
            return null;
        }

        var date = new Date(value + 'T00:00:00');
        return isNaN(date.getTime()) ? null : date;
    }

    function toIso(date) {
        var month = String(date.getMonth() + 1).padStart(2, '0');
        var day = String(date.getDate()).padStart(2, '0');

        return date.getFullYear() + '-' + month + '-' + day;
    }

    function format(date) {
        var month = String(date.getMonth() + 1).padStart(2, '0');
        var day = String(date.getDate()).padStart(2, '0');

        return day + '.' + month + '.' + date.getFullYear();
    }

    function sameDay(a, b) {
        return a && b && a.getTime() === b.getTime();
    }

    function inRange(date) {
        var start = parseIso(startInput.value);
        var end = parseIso(endInput.value);

        return start && end && date > start && date < end;
    }

    function isEndpoint(date) {
        var start = parseIso(startInput.value);
        var end = parseIso(endInput.value);

        return sameDay(date, start) || sameDay(date, end) || sameDay(date, pendingStart);
    }

    function updateButtonLabel() {
        var start = parseIso(startInput.value);
        var end = parseIso(endInput.value);

        if (start && end) {
            buttonLabel.textContent = format(start) + ' \u2013 ' + format(end);
        } else if (start || pendingStart) {
            buttonLabel.textContent = format(start || pendingStart) + ' \u2013 Gehen ausw\u00e4hlen';
        } else {
            buttonLabel.textContent = 'Kommen und Gehen ausw\u00e4hlen';
        }
    }

    function render() {
        var year = viewDate.getFullYear();
        var month = viewDate.getMonth();
        var firstDay = new Date(year, month, 1);
        var daysInMonth = new Date(year, month + 1, 0).getDate();
        var leadingBlanks = (firstDay.getDay() + 6) % 7;

        calendar.textContent = '';

        var header = document.createElement('div');
        header.className = 'travel-range-header';

        var prev = document.createElement('button');
        prev.type = 'button';
        prev.className = 'travel-range-nav';
        prev.setAttribute('aria-label', 'Voriger Monat');
        prev.textContent = '\u2039';
        prev.addEventListener('click', function (event) {
            event.stopPropagation();
            viewDate = new Date(year, month - 1, 1);
            render();
        });

        var title = document.createElement('span');
        title.className = 'travel-range-title';
        title.textContent = MONTHS[month] + ' ' + year;

        var next = document.createElement('button');
        next.type = 'button';
        next.className = 'travel-range-nav';
        next.setAttribute('aria-label', 'Naechster Monat');
        next.textContent = '\u203a';
        next.addEventListener('click', function (event) {
            event.stopPropagation();
            viewDate = new Date(year, month + 1, 1);
            render();
        });

        header.appendChild(prev);
        header.appendChild(title);
        header.appendChild(next);
        calendar.appendChild(header);

        var grid = document.createElement('div');
        grid.className = 'travel-range-grid';

        WEEKDAYS.forEach(function (weekday) {
            var label = document.createElement('span');
            label.className = 'travel-range-dow';
            label.textContent = weekday;
            grid.appendChild(label);
        });

        for (var blank = 0; blank < leadingBlanks; ++blank) {
            var filler = document.createElement('span');
            grid.appendChild(filler);
        }

        for (var day = 1; day <= daysInMonth; ++day) {
            var date = new Date(year, month, day);
            var dayButton = document.createElement('button');
            dayButton.type = 'button';
            dayButton.className = 'travel-range-day';
            dayButton.textContent = String(day);
            dayButton.dataset.iso = toIso(date);

            if (date < minDate) {
                dayButton.disabled = true;
                dayButton.classList.add('travel-range-day-disabled');
            }
            if (isEndpoint(date)) {
                dayButton.classList.add('travel-range-day-selected');
            } else if (inRange(date)) {
                dayButton.classList.add('travel-range-day-in-range');
            }

            dayButton.addEventListener('click', onDayPick);
            grid.appendChild(dayButton);
        }

        calendar.appendChild(grid);
    }

    function onDayPick(event) {
        event.stopPropagation();
        var date = parseIso(event.currentTarget.dataset.iso);

        if (!date || date < minDate) {
            return;
        }

        if (!pendingStart || date < pendingStart) {
            pendingStart = date;
            startInput.value = toIso(date);
            endInput.value = '';
        } else {
            endInput.value = toIso(date);
            pendingStart = null;
            close();
        }

        updateButtonLabel();
        render();
    }

    function open() {
        calendar.classList.remove('hidden');
        button.setAttribute('aria-expanded', 'true');
        render();
    }

    function close() {
        calendar.classList.add('hidden');
        button.setAttribute('aria-expanded', 'false');
        pendingStart = null;
    }

    button.addEventListener('click', function () {
        if (calendar.classList.contains('hidden')) {
            open();
        } else {
            close();
        }
    });

    document.addEventListener('click', function (event) {
        if (calendar.classList.contains('hidden')) {
            return;
        }

        if (!calendar.contains(event.target) && !button.contains(event.target)) {
            close();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !calendar.classList.contains('hidden')) {
            close();
        }
    });

    updateButtonLabel();
})();
