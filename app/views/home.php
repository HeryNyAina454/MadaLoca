<?php $user = Auth::user(); ?>
<div class="hero">
    <h1>MadaLoca</h1>
    <p><?= e(t('Location de voitures à Madagascar : clients, véhicules, options et réservations au même endroit.')) ?></p>
    <?php if ($user): ?>
        <p><?= e(t('Bonjour {nom}. Que voulez-vous faire ?', ['nom' => $user['name']])) ?></p>
        <div class="actions">
            <a class="btn" href="/commandes/nouvelle"><?= e(t('Nouvelle location')) ?></a>
            <a class="btn btn-secondary" href="/commandes"><?= e(t('Voir les locations')) ?></a>
            <?php if (in_array($user['role'], ['gestionnaire', 'administrateur'], true)): ?>
                <a href="/tableau-de-bord"><?= e(t('Tableau de bord')) ?></a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <p><?= e(t('Connectez-vous pour accéder à l\'application.')) ?></p>
        <div class="actions">
            <a class="btn" href="/connexion"><?= e(t('Se connecter')) ?></a>
            <a href="/inscription"><?= e(t('Créer un compte')) ?></a>
        </div>
    <?php endif; ?>
</div>
