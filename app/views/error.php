<div class="error-page">
    <h1><?= e($heading) ?></h1>
    <p><?= e($message) ?></p>
    <div class="actions">
        <?php if (!empty($link)): ?>
            <a class="btn" href="<?= e($link[0]) ?>"><?= e($link[1]) ?></a>
        <?php endif; ?>
        <?php if (Auth::check()): ?>
            <a class="btn" href="/commandes">Aller aux locations</a>
            <a href="/">Retour à l'accueil</a>
        <?php else: ?>
            <a class="btn" href="/connexion">Se connecter</a>
            <a href="/">Retour à l'accueil</a>
        <?php endif; ?>
    </div>
</div>
