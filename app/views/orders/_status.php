<?php // Badge de statut : texte + forme, pas seulement la couleur ?>
<span class="badge badge-<?= e($status) ?>"><?= e(t(Order::STATUSES[$status] ?? $status)) ?></span>
