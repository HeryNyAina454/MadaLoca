// MadaLoca : perte de connexion (niveau 3, partie 2). Aucune bibliothèque externe.
//
// 1. Un bandeau indique quand le navigateur est hors ligne (événements « online » et « offline »).
// 2. Les formulaires POST sont envoyés avec fetch() au lieu de quitter la page. Si le réseau échoue :
//    la page reste affichée, la saisie est conservée, un message clair et un bouton « Réessayer » apparaissent.
//    La saisie est aussi copiée dans sessionStorage : elle est retrouvée si l'on recharge la page.
// 3. Le nouvel essai renvoie le MÊME jeton anti-doublon (_once) : si le premier envoi était en fait arrivé
//    au serveur, celui-ci renvoie vers l'élément déjà créé au lieu d'en créer un second.
// Sans JavaScript, les formulaires fonctionnent normalement (envoi classique).
(function () {
    var MSG_OFFLINE = 'Vous êtes hors ligne : vérifiez votre connexion. Vos saisies restent sur la page.';
    var MSG_FAILED = 'Erreur : la connexion au serveur a échoué (réseau coupé ?). Votre saisie est conservée.';
    var MSG_ONCE = 'Réessayer est sans risque : un enregistrement déjà reçu ne sera pas créé une seconde fois.';
    var MSG_DRAFT = 'Saisie précédente récupérée après la coupure. Vérifiez-la puis envoyez le formulaire.';
    var SKIP = ['_csrf', 'password', 'password_confirm', 'current_password', 'old_password', 'new_password', 'new_password_confirm'];

    function storageOk() {
        try { sessionStorage.setItem('_t', '1'); sessionStorage.removeItem('_t'); return true; } catch (e) { return false; }
    }
    var canStore = storageOk();

    // --- 1. Bandeau en ligne / hors ligne ---
    var banner = document.createElement('div');
    banner.id = 'net-status';
    banner.className = 'flash flash-error net-banner';
    banner.setAttribute('role', 'status');
    banner.hidden = true;
    banner.textContent = MSG_OFFLINE;
    var main = document.getElementById('contenu');
    if (main) { main.insertBefore(banner, main.firstChild); }

    function updateBanner() { banner.hidden = navigator.onLine; }
    window.addEventListener('online', updateBanner);
    window.addEventListener('offline', updateBanner);
    updateBanner();

    // --- Brouillon dans sessionStorage (jamais les mots de passe ni le jeton CSRF) ---
    function draftKey(form) { return 'brouillon:' + location.pathname + '>' + form.getAttribute('action'); }

    function saveDraft(form) {
        if (!canStore) { return; }
        var fields = [];
        Array.prototype.forEach.call(form.elements, function (el) {
            if (!el.name || SKIP.indexOf(el.name) !== -1 || el.type === 'password' || el.type === 'submit') { return; }
            if ((el.type === 'checkbox' || el.type === 'radio')) {
                fields.push([el.name, el.value, el.checked]);
            } else {
                fields.push([el.name, el.value]);
            }
        });
        sessionStorage.setItem(draftKey(form), JSON.stringify(fields));
    }

    function clearDraft(form) { if (canStore) { sessionStorage.removeItem(draftKey(form)); } }

    function restoreDraft(form) {
        if (!canStore) { return; }
        var raw = sessionStorage.getItem(draftKey(form));
        if (!raw) { return; }
        var fields;
        try { fields = JSON.parse(raw); } catch (e) { return; }
        var counters = {};
        fields.forEach(function (f) {
            var name = f[0];
            var list = form.querySelectorAll('[name="' + name.replace(/"/g, '\\"') + '"]');
            if (f.length === 3) {
                Array.prototype.forEach.call(list, function (el) { if (el.value === f[1]) { el.checked = f[2]; } });
                return;
            }
            // Champs répétés (line_product[]…) : on les remplit dans l'ordre
            var i = counters[name] || 0;
            if (list[i]) { list[i].value = f[1]; }
            counters[name] = i + 1;
        });
        showNotice(form, 'flash flash-info', MSG_DRAFT, false);
    }

    // --- Message au-dessus du formulaire, avec bouton « Réessayer » ---
    function showNotice(form, cls, text, retry) {
        var old = form.previousElementSibling;
        if (old && old.classList.contains('net-notice')) { old.remove(); }
        var box = document.createElement('div');
        box.className = cls + ' net-notice';
        box.setAttribute('role', retry ? 'alert' : 'status');
        var p = document.createElement('div');
        p.textContent = text;
        box.appendChild(p);
        if (retry) {
            var hint = document.createElement('p');
            hint.className = 'hint';
            hint.textContent = MSG_ONCE;
            p.appendChild(hint);
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn-secondary';
            btn.textContent = 'Réessayer';
            btn.addEventListener('click', function () { send(form, null); });
            p.appendChild(btn);
        }
        form.parentNode.insertBefore(box, form);
        if (retry) { box.querySelector('button').focus(); }
    }

    function resetButton(form) {
        var b = form.querySelector('button[aria-busy]');
        if (b) {
            b.disabled = false;
            b.removeAttribute('aria-busy');
            if (b.dataset.label) { b.textContent = b.dataset.label; }
        }
    }

    function failed(form) {
        saveDraft(form);
        resetButton(form);
        showNotice(form, 'flash flash-error', navigator.onLine ? MSG_FAILED : MSG_OFFLINE, true);
    }

    // Affiche la page renvoyée par le serveur (succès, erreurs de saisie, 403…) comme une navigation normale
    function render(url, html) {
        document.open();
        document.write(html);
        document.close();
        if (url) { history.replaceState(null, '', url); }
    }

    // --- 2. Envoi des formulaires POST avec fetch ---
    function send(form, submitter) {
        if (!navigator.onLine) { failed(form); return; }
        var data = new FormData(form);
        if (submitter && submitter.name) { data.append(submitter.name, submitter.value); }
        fetch(form.getAttribute('action') || location.href, {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'fetch' }
        }).then(function (response) {
            return response.text().then(function (html) {
                clearDraft(form);
                render(response.redirected ? response.url : null, html);
            });
        }).catch(function () { failed(form); });
    }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        // Formulaires de filtre (GET), envoi déjà annulé (confirmation refusée, erreur de saisie) : rien à faire ici
        if (e.defaultPrevented || form.method.toLowerCase() !== 'post' || form.hasAttribute('data-no-fetch') || !window.fetch) { return; }
        e.preventDefault();
        send(form, e.submitter || null);
    });

    // --- Brouillon éventuel laissé par une coupure, puis un rechargement ---
    document.querySelectorAll('form[method="post"]').forEach(restoreDraft);
})();
