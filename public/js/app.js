// MadaLoca : comportements communs à toutes les pages (aucune bibliothèque externe)
(function () {
    // --- Validation côté client ---
    // Elle reprend les règles des attributs HTML (required, minlength, maxlength, min, max, pattern, type)
    // et affiche le message sous le champ, comme le serveur. Le serveur refait TOUJOURS la validation.
    function clearError(field) {
        field.removeAttribute('aria-invalid');
        var box = field.closest('.field') || field.parentNode;
        var old = box.querySelector('.field-error[data-client]');
        if (old) { old.remove(); }
    }

    function showError(field, message) {
        var box = field.closest('.field') || field.parentNode;
        var p = document.createElement('p');
        p.className = 'field-error';
        p.dataset.client = '1';
        p.id = 'err-' + (field.id || field.name);
        p.textContent = 'Erreur : ' + message;
        box.appendChild(p);
        field.setAttribute('aria-invalid', 'true');
        field.setAttribute('aria-describedby', p.id);
    }

    function validate(form) {
        var first = null;
        form.querySelectorAll('input, select, textarea').forEach(function (field) {
            if (!field.willValidate) { return; }
            clearError(field);
            if (!field.checkValidity()) {
                showError(field, field.dataset.msg || field.validationMessage);
                if (!first) { first = field; }
            }
        });
        // Contrôle supplémentaire : confirmation du mot de passe
        var confirm = form.querySelector('[data-same-as]');
        if (confirm) {
            var source = form.querySelector('#' + confirm.dataset.sameAs);
            if (source && confirm.value !== source.value) {
                clearError(confirm);
                showError(confirm, confirm.dataset.msgSame || 'La confirmation ne correspond pas.');
                if (!first) { first = confirm; }
            }
        }
        if (first) { first.focus(); }
        return first === null;
    }

    // Les erreurs disparaissent dès que le champ est corrigé
    document.addEventListener('input', function (e) {
        var f = e.target;
        if (f.matches && f.matches('[aria-invalid="true"]') && f.checkValidity()) {
            f.removeAttribute('aria-invalid');
            var box = f.closest('.field');
            var msg = box && box.querySelector('.field-error');
            if (msg) { msg.remove(); }
        }
    });

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form.method.toLowerCase() === 'get') { return; } // filtres de liste : pas de validation
        // 1. Confirmation avant une action importante
        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
            e.preventDefault();
            return;
        }
        // 2. Validation côté client (formulaires marqués novalidate : on gère l'affichage nous-mêmes)
        if (form.hasAttribute('novalidate') && !validate(form)) {
            e.preventDefault();
            return;
        }
        // 3. Protection contre le double envoi : bouton désactivé et indicateur de chargement
        var btn = form.querySelector('button[type=submit]');
        if (!btn || !form.dataset.loading) { return; }
        btn.dataset.label = btn.textContent;
        btn.textContent = form.dataset.loading;
        btn.setAttribute('aria-busy', 'true');
        btn.disabled = true;
    });

    // Retour arrière du navigateur : on remet le bouton dans son état normal
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('button[aria-busy]').forEach(function (b) {
            b.disabled = false; b.removeAttribute('aria-busy');
            if (b.dataset.label) { b.textContent = b.dataset.label; }
        });
    });
})();
