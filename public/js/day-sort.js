(function () {
    'use strict';

    /**
     * Drag & Drop der Planelemente innerhalb eines Tages. Nach dem Ablegen
     * wird die neue Reihenfolge an den Server geschickt; dort passen sich
     * die Startzeiten an (erste Aktivität behält ihre Zeit, jede weitere
     * beginnt nach dem Ende der vorherigen).
     */
    document.querySelectorAll('[data-day-sort]').forEach(function (container) {
        var reorderUrl = container.getAttribute('data-reorder-url') || '';
        if (reorderUrl === '') {
            return;
        }

        var dragged = null;

        container.addEventListener('dragstart', function (event) {
            var target = event.target.closest('article[data-activity-id]');
            if (!target || !container.contains(target)) {
                return;
            }

            dragged = target;
            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                try {
                    event.dataTransfer.setData('text/plain', target.getAttribute('data-activity-id') || '');
                } catch (error) {
                    // Ältere Browser ohne setData bleiben funktionsfähig über `dragged`.
                }
            }
        });

        container.addEventListener('dragover', function (event) {
            var target = event.target.closest('article[data-activity-id]');
            if (!dragged || !target || target === dragged) {
                return;
            }

            event.preventDefault();
            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = 'move';
            }
        });

        container.addEventListener('drop', function (event) {
            var target = event.target.closest('article[data-activity-id]');
            if (!dragged || !target || target === dragged || !container.contains(target)) {
                return;
            }

            event.preventDefault();
            var reference = target;
            var rect = target.getBoundingClientRect();
            var after = (event.clientY - rect.top) > rect.height / 2;
            if (after && reference.nextSibling) {
                reference = reference.nextSibling;
            }
            container.insertBefore(dragged, reference);

            var ids = [];
            container.querySelectorAll('article[data-activity-id]').forEach(function (article) {
                var id = article.getAttribute('data-activity-id');
                if (id && id !== '') {
                    ids.push(id);
                }
            });

            var tokenInput = container.querySelector('.day-reorder-token');
            var body = new URLSearchParams();
            body.set('_token', tokenInput ? tokenInput.value : '');
            ids.forEach(function (id) {
                body.append('activityIds[]', id);
            });

            var draggedElement = dragged;
            draggedElement.style.opacity = '0.5';

            fetch(reorderUrl, {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: body
            }).then(function (response) {
                if (response.ok) {
                    window.location.reload();

                    return null;
                }

                return response.json().catch(function () {
                    return {};
                }).then(function (data) {
                    window.alert(data && data.error ? data.error : 'Die Reihenfolge konnte nicht gespeichert werden.');
                    window.location.reload();
                });
            }).catch(function () {
                window.location.reload();
            });
        });

        container.addEventListener('dragend', function () {
            dragged = null;
        });
    });
})();
