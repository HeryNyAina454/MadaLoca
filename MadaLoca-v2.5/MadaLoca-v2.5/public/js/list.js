// Listes : recherche avec délai de déclenchement (debounce) et filtres appliqués dès qu'ils changent.
// Sans JavaScript, le bouton « Filtrer » envoie le même formulaire : l'adresse contient toujours les paramètres.
(function () {
    var DELAY = 400; // ms après la dernière frappe avant d'envoyer la recherche

    document.querySelectorAll('form[data-autosubmit]').forEach(function (form) {
        var timer = null;

        function send() {
            // Nouvelle recherche : on repart de la première page (le champ page n'est pas dans le formulaire)
            var btn = form.querySelector('button[type=submit]');
            if (btn) { btn.setAttribute('aria-busy', 'true'); }
            form.requestSubmit ? form.requestSubmit() : form.submit();
        }

        form.querySelectorAll('[data-debounce]').forEach(function (input) {
            var last = input.value;
            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    var value = input.value.trim();
                    if (value === last.trim()) { return; }
                    // 0 ou au moins 2 caractères : évite une requête pour une seule lettre
                    if (value.length === 1) { return; }
                    send();
                }, DELAY);
            });
        });

        form.querySelectorAll('select, input[type=date], input[type=checkbox]').forEach(function (el) {
            el.addEventListener('change', send);
        });
    });

    // Après rechargement, on remet le curseur à la fin du champ de recherche qui était en cours de saisie
    var q = document.querySelector('[data-debounce]');
    if (q && q.value !== '' && sessionStorageOk() && sessionStorage.getItem('typing') === location.pathname) {
        q.focus();
        q.setSelectionRange(q.value.length, q.value.length);
    }
    if (q) {
        q.addEventListener('input', function () { if (sessionStorageOk()) { sessionStorage.setItem('typing', location.pathname); } });
        q.addEventListener('blur', function () { if (sessionStorageOk()) { sessionStorage.removeItem('typing'); } });
    }

    function sessionStorageOk() {
        try { return !!window.sessionStorage; } catch (e) { return false; }
    }
})();
