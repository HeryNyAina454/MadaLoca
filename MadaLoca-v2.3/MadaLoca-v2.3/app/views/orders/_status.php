<?php // Badge de statut : texte + forme, pas seulement la couleur ?>
<span class="badge badge-<?= e($status) ?>"><?= e(Order::STATUSES[$status] ?? $status) ?></span>
