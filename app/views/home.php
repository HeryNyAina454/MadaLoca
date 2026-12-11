<?php $user = Auth::user(); ?>
<div class="hero">
    <h1>MadaLoca</h1>
    <p>Location de voitures à Madagascar : clients, véhicules, options et réservations au même endroit.</p>
    <?php if ($user): ?>
        <p>Bonjour <?= e($user['name']) ?>. Que voulez-vous faire ?</p>
        <div class="actions">
            <a class="btn" href="/commandes/nouvelle">Nouvelle location</a>
            <a class="btn btn-secondary" href="/commandes">Voir les locations</a>
            <?php if (in_array($user['role'], ['gestionnaire', 'administrateur'], true)): ?>
                <a href="/tableau-de-bord">Tableau de bord</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <p>Connectez-vous pour accéder à l'application.</p>
        <div class="actions">
            <a class="btn" href="/connexion">Se connecter</a>
            <a href="/inscription">Créer un compte</a>
        </div>
    <?php endif; ?>
</div>
