<?php $user = Auth::user(); ?>
<h1>MadaLoca</h1>
<p>Gestion de la location de voitures.</p>
<?php if ($user): ?>
    <p>Bonjour <?= e($user['name']) ?>.</p>
    <p><a class="btn" href="/clients">Voir les clients</a></p>
<?php else: ?>
    <p>Connectez-vous pour accéder à l'application.</p>
    <p><a class="btn" href="/connexion">Se connecter</a> <a href="/inscription">Créer un compte</a></p>
<?php endif; ?>
