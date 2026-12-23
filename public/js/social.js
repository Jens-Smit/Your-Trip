(function () {
    'use strict';

    // SR-3: progressive enhancement for like buttons. Sends the CSRF form
    // via fetch when available; without JavaScript the plain form submit
    // in the template remains the fallback.
    document.querySelectorAll('[data-like-button]').forEach(function (widget) {
        var form = widget.querySelector('form');
        if (!form || typeof window.fetch !== 'function') {
            return;
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            var button = form.querySelector('[data-like-submit]');
            var counter = widget.querySelector('[data-like-count]');
            var token = form.querySelector('input[name="_token"]');

            var body = new URLSearchParams();
            if (token) {
                body.set('_token', token.value);
            }

            window.fetch(form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: body,
                credentials: 'same-origin'
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('like request failed');
                }
                return response.json();
            }).then(function (result) {
                if (button) {
                    button.classList.toggle('btn-accent', result.liked);
                    button.classList.toggle('btn-secondary', !result.liked);
                    button.setAttribute('aria-pressed', result.liked ? 'true' : 'false');
                    button.textContent = '';
                    button.appendChild(document.createTextNode((result.liked ? '♥' : '♡') + ' '));
                    var count = document.createElement('span');
                    count.setAttribute('data-like-count', '');
                    count.textContent = result.likeCount;
                    if (result.likeCount < 5) {
                        count.classList.add('hidden');
                    } else {
                        button.appendChild(document.createTextNode(' Likes'));
                    }
                    button.appendChild(count);
                    if (counter) {
                        counter.textContent = result.likeCount;
                    }
                }
            }).catch(function () {
                form.submit();
            });
        });
    });
})();
