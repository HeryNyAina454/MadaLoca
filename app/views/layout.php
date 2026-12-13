<?php
$user = Auth::user();
// Lien du menu actif : la page courante est signalée par aria-current (lecteurs d'écran) et par un soulignement
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$nav = function (string $href, string $label) use ($path): string {
    $active = $href === '/' ? $path === '/' : str_starts_with($path, $href);
    return '<a href="' . e($href) . '"' . ($active ? ' aria-current="page"' : '') . '>' . e(t($label)) . '</a>';
};
?>
<!DOCTYPE html>
<html lang="<?= e(lang()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t($title)) ?> · MadaLoca</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<a class="skip" href="#contenu"><?= e(t('Aller au contenu')) ?></a>
<header class="topbar">
    <a class="brand" href="/"><img src="/img/logo.svg" alt="" width="32" height="32"> MadaLoca</a>
    <nav aria-label="<?= e(t('Menu principal')) ?>">
        <?= $nav('/', 'Accueil') ?>
        <?php if ($user): ?>
            <?php if (in_array($user['role'], ['gestionnaire', 'administrateur'], true)): ?>
                <?= $nav('/tableau-de-bord', 'Tableau de bord') ?>
            <?php endif; ?>
            <?= $nav('/commandes', 'Locations') ?>
            <?= $nav('/clients', 'Clients') ?>
            <?= $nav('/produits', 'Produits') ?>
            <?= $nav('/categories', 'Catégories') ?>
            <?php if (in_array($user['role'], ['gestionnaire', 'administrateur'], true)): ?>
                <?= $nav('/corbeille', 'Corbeille') ?>
            <?php endif; ?>
            <?php if ($user['role'] === 'administrateur'): ?>
                <?= $nav('/admin/utilisateurs', 'Utilisateurs') ?>
                <?= $nav('/admin/journal', 'Journal') ?>
            <?php endif; ?>
        <?php else: ?>
            <?= $nav('/connexion', 'Connexion') ?>
            <?= $nav('/inscription', 'Inscription') ?>
        <?php endif; ?>
    </nav>
    <?php if ($user): ?>
        <form class="logout" method="post" action="/deconnexion">
            <?= csrf_field() ?>
            <a href="/profil"><?= e($user['name']) ?> (<?= e(t($user['role'])) ?>)</a>
            <button type="submit"><?= e(t('Déconnexion')) ?></button>
        </form>
    <?php endif; ?>
</header>
<main id="contenu">
    <?php if ($crumbs): ?>
        <nav class="crumbs" aria-label="<?= e(t('Fil d\'Ariane')) ?>">
            <ol>
            <?php foreach ($crumbs as $i => [$label, $href]): ?>
                <?php if ($href !== null && $i < count($crumbs) - 1): ?>
                    <li><a href="<?= e($href) ?>"><?= e(t($label)) ?></a></li>
                <?php else: ?>
                    <li aria-current="page"><?= e(t($label)) ?></li>
                <?php endif; ?>
            <?php endforeach; ?>
            </ol>
        </nav>
    <?php endif; ?>
    <?php if ($user && $user['email_verified_at'] === null && !str_starts_with($path, '/verification-email')): ?>
        <div class="flash flash-info" role="status">
            <div><?= e(t('Votre adresse e-mail n\'est pas encore vérifiée : l\'accès aux clients, véhicules et locations est bloqué.')) ?>
            <a href="/verification-email"><?= e(t('Confirmer mon adresse')) ?></a></div>
        </div>
    <?php endif; ?>
    <?php foreach ($flashes as $f): ?>
        <div class="flash flash-<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>">
            <?= e($f['message']) ?>
        </div>
    <?php endforeach; ?>
    <?= $content ?>
</main>
<footer class="site-footer">
    <form method="post" action="/langue" class="lang-switch" aria-label="<?= e(t('Langue de l\'interface')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI'] ?? '/') ?>">
        <span><?= e(t('Langue :')) ?></span>
        <?php foreach (Preference::LANGUAGES as $code => $name): ?>
            <button type="submit" name="language" value="<?= e($code) ?>" lang="<?= e($code) ?>" class="btn-link"
                <?= lang() === $code ? 'aria-current="true" disabled' : '' ?>><?= e($name) ?></button>
        <?php endforeach; ?>
    </form>
</footer>
<script src="/js/app.js"></script>
<script src="/js/list.js" defer></script>
<script src="/js/reseau.js"></script>
</body>
</html>
