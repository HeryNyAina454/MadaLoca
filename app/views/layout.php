<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · MadaLoca</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="/">MadaLoca</a>
    <nav aria-label="Menu principal">
        <a href="/">Accueil</a>
        <a href="/clients">Clients</a>
    </nav>
</header>
<main>
    <?php foreach ($flashes as $f): ?>
        <div class="flash flash-<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>">
            <?= e($f['message']) ?>
        </div>
    <?php endforeach; ?>
    <?= $content ?>
</main>
</body>
</html>
