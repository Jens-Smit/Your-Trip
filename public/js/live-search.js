(function () {
    'use strict';

    var DEBOUNCE_MS = 300;

    function init(form) {
        var timer = null;

        function scheduleSubmit() {
            if (timer !== null) {
                clearTimeout(timer);
            }
            timer = setTimeout(function () {
                timer = null;
                form.requestSubmit();
            }, DEBOUNCE_MS);
        }

        form.addEventListener('input', scheduleSubmit);
        form.addEventListener('change', scheduleSubmit);
    }

    document.querySelectorAll('form.filter-form').forEach(init);
})();
