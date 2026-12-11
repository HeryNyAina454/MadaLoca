<?php $user = Auth::user(); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · MadaLoca</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<a class="skip" href="#contenu">Aller au contenu</a>
<header class="topbar">
    <a class="brand" href="/">MadaLoca</a>
    <nav aria-label="Menu principal">
        <a href="/">Accueil</a>
        <?php if ($user): ?>
            <a href="/commandes">Locations</a>
            <a href="/clients">Clients</a>
            <a href="/produits">Produits</a>
            <a href="/categories">Catégories</a>
        <?php else: ?>
            <a href="/connexion">Connexion</a>
            <a href="/inscription">Inscription</a>
        <?php endif; ?>
    </nav>
    <?php if ($user): ?>
        <form class="logout" method="post" action="/deconnexion">
            <?= csrf_field() ?>
            <span><?= e($user['name']) ?> (<?= e($user['role']) ?>)</span>
            <button type="submit">Déconnexion</button>
        </form>
    <?php endif; ?>
</header>
<main id="contenu">
    <?php foreach ($flashes as $f): ?>
        <div class="flash flash-<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>">
            <?= e($f['message']) ?>
        </div>
    <?php endforeach; ?>
    <?= $content ?>
</main>
<script>
// Retour visuel pendant l'envoi : bouton désactivé, indicateur de chargement, texte explicite
document.addEventListener('submit', function (e) {
    var form = e.target;
    // Confirmation avant une action importante (annulation d'une location...)
    if (form.dataset && form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        e.preventDefault();
        return;
    }
    if (!form.dataset || !form.dataset.loading) { return; }
    var btn = form.querySelector('button[type=submit]');
    if (!btn) { return; }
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
</script>
<script src="/js/list.js" defer></script>
</body>
</html>
