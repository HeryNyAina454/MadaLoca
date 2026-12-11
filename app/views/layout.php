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
            <?php if (in_array($user['role'], ['gestionnaire', 'administrateur'], true)): ?>
                <a href="/tableau-de-bord">Tableau de bord</a>
            <?php endif; ?>
            <a href="/commandes">Locations</a>
            <a href="/clients">Clients</a>
            <a href="/produits">Produits</a>
            <a href="/categories">Catégories</a>
            <?php if ($user['role'] === 'administrateur'): ?>
                <a href="/admin/supprimes">Éléments supprimés</a>
            <?php endif; ?>
        <?php else: ?>
            <a href="/connexion">Connexion</a>
            <a href="/inscription">Inscription</a>
        <?php endif; ?>
    </nav>
    <?php if ($user): ?>
        <form class="logout" method="post" action="/deconnexion">
            <?= csrf_field() ?>
            <a href="/profil"><?= e($user['name']) ?> (<?= e($user['role']) ?>)</a>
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
<script src="/js/app.js"></script>
<script src="/js/list.js" defer></script>
</body>
</html>
