(function () {
    'use strict';

    /**
     * The destination search is submitted exclusively via the "Suchen"
     * button. No auto-submit on input or change events: every keystroke
     * would otherwise trigger a full page reload with an API lookup.
     */
    function init(form) {
        form.addEventListener('submit', function () {
            var button = form.querySelector('button[type="submit"]');
            if (button !== null) {
                button.disabled = true;
                button.textContent = 'Suche …';
            }
        });
    }

    document.querySelectorAll('form.filter-form').forEach(init);
})();
