(function () {
    'use strict';

    var start = document.getElementById('trip_planning_request_startDate');
    var end = document.getElementById('trip_planning_request_endDate');
    if (!start || !end) {
        return;
    }

    function syncEnd() {
        end.min = start.value || start.min;

        if (!start.value) {
            return;
        }

        if (!end.value || end.value < start.value) {
            end.value = start.value;
        }
    }

    start.addEventListener('change', syncEnd);
    syncEnd();
})();
