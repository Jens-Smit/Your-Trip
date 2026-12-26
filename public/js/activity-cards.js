(function () {
    'use strict';

    // Opens the detail dialog of an activity card on click/enter. Interactive
    // elements inside the card (like button, links) keep their own behavior.
    // Without JavaScript the card stays readable and the detail page remains
    // reachable via the dialog fallback content in the template.

    function openDialog(card) {
        var dialog = document.getElementById(card.getAttribute('data-dialog-id'));
        if (dialog && typeof dialog.showModal === 'function') {
            dialog.showModal();
        }
    }

    document.querySelectorAll('[data-activity-card]').forEach(function (card) {
        card.addEventListener('click', function (event) {
            if (event.target.closest('a, button, form, input')) {
                return;
            }
            openDialog(card);
        });

        card.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openDialog(card);
            }
        });
    });

    document.addEventListener('click', function (event) {
        var closeButton = event.target.closest('[data-activity-dialog-close]');
        if (closeButton) {
            closeButton.closest('dialog').close();
            return;
        }

        var dialog = event.target.closest('dialog.activity-dialog');
        if (dialog && event.target === dialog) {
            dialog.close();
        }
    });
})();
