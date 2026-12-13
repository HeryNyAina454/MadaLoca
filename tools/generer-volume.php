<?php
// Ajoute un grand nombre de clients et de locations pour tester le tri, la recherche et les filtres.
// Usage : php tools/generer-volume.php 10000      (nombre de locations, 10 000 par défaut)
// Pour revenir aux données de démonstration : php database/init.php
$n = max(1, (int) ($argv[1] ?? 10000));
$pdo = new PDO('sqlite:' . __DIR__ . '/../database/madaloca.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');

$firstNames = ['Rakoto', 'Rabe', 'Soa', 'Hery', 'Fara', 'Tiana', 'Mamy', 'Lova', 'Nirina', 'Haja', 'Voahangy', 'Andry'];
$lastNames  = ['Rasolofo', 'Randria', 'Rakotomalala', 'Andriamanana', 'Razanakoto', 'Ravelojaona', 'Rabearivelo', 'Rajaonarison'];
$statuses   = ['brouillon', 'reservee', 'en_cours', 'rendue', 'rendue', 'rendue', 'annulee'];

$products = $pdo->query('SELECT id, daily_price FROM products WHERE deleted_at IS NULL')->fetchAll(PDO::FETCH_KEY_PAIR);
$productIds = array_keys($products);
$userIds = $pdo->query('SELECT id FROM users')->fetchAll(PDO::FETCH_COLUMN);

$t0 = microtime(true);
$pdo->beginTransaction(); // une seule transaction : beaucoup plus rapide avec SQLite

// Un client pour 5 locations
$insCustomer = $pdo->prepare(
    'INSERT INTO customers (first_name, last_name, phone, license_number) VALUES (?, ?, ?, ?)'
);
$customerIds = [];
for ($i = 0; $i < max(1, intdiv($n, 5)); $i++) {
    $insCustomer->execute([
        $firstNames[array_rand($firstNames)], $lastNames[array_rand($lastNames)],
        sprintf('03%d %02d %03d %02d', random_int(2, 4), random_int(0, 99), random_int(0, 999), random_int(0, 99)),
        'VOL-' . uniqid() . '-' . $i,
    ]);
    $customerIds[] = (int) $pdo->lastInsertId();
}

// Locations réparties sur les 2 dernières années. La disponibilité n'est pas vérifiée :
// ces données servent uniquement à mesurer les temps de réponse des listes.
$insOrder = $pdo->prepare(
    'INSERT INTO orders (customer_id, user_id, start_date, end_date, status, created_at) VALUES (?, ?, ?, ?, ?, ?)'
);
$insLine = $pdo->prepare('INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
$total = $pdo->prepare(
    'UPDATE orders SET total = (SELECT COALESCE(SUM(unit_price * quantity), 0) FROM order_lines WHERE order_id = :id)
     * (CAST(julianday(end_date) - julianday(start_date) AS INTEGER) + 1) WHERE id = :id'
);
for ($i = 0; $i < $n; $i++) {
    $start = time() - random_int(-30, 730) * 86400;
    $end = $start + random_int(0, 10) * 86400;
    $insOrder->execute([
        $customerIds[array_rand($customerIds)], $userIds[array_rand($userIds)],
        date('Y-m-d', $start), date('Y-m-d', $end), $statuses[array_rand($statuses)],
        gmdate('Y-m-d H:i:s', $start - random_int(1, 20) * 86400),
    ]);
    $orderId = (int) $pdo->lastInsertId();
    foreach ((array) array_rand($productIds, random_int(1, 2)) as $k) {
        $pid = $productIds[$k];
        $insLine->execute([$orderId, $pid, 1, $products[$pid]]);
    }
    $total->execute([':id' => $orderId]);
}

// Historique des statuts (niveau 3) pour les locations ajoutées : même reconstitution que seed.sql
$noHistory = 'id NOT IN (SELECT order_id FROM order_status_history)';
$pdo->exec("INSERT INTO order_status_history (order_id, old_status, new_status, user_id, created_at)
            SELECT id, NULL, 'brouillon', user_id, created_at FROM orders WHERE $noHistory");
$pdo->exec("INSERT INTO order_status_history (order_id, old_status, new_status, user_id, created_at)
            SELECT id, 'brouillon', 'reservee', user_id, datetime(created_at, '+1 hour') FROM orders
            WHERE status IN ('reservee', 'en_cours', 'rendue') AND id IN (SELECT order_id FROM order_status_history GROUP BY order_id HAVING COUNT(*) = 1)");
$pdo->exec("INSERT INTO order_status_history (order_id, old_status, new_status, user_id, created_at)
            SELECT id, 'reservee', 'en_cours', user_id, start_date || ' 05:00:00' FROM orders
            WHERE status IN ('en_cours', 'rendue') AND id IN (SELECT order_id FROM order_status_history GROUP BY order_id HAVING COUNT(*) = 2)");
$pdo->exec("INSERT INTO order_status_history (order_id, old_status, new_status, user_id, created_at)
            SELECT id, 'en_cours', 'rendue', user_id, end_date || ' 14:00:00' FROM orders
            WHERE status = 'rendue' AND id IN (SELECT order_id FROM order_status_history GROUP BY order_id HAVING COUNT(*) = 3)");
$pdo->exec("INSERT INTO order_status_history (order_id, old_status, new_status, user_id, created_at)
            SELECT id, 'brouillon', 'annulee', user_id, datetime(created_at, '+1 day') FROM orders
            WHERE status = 'annulee' AND id IN (SELECT order_id FROM order_status_history GROUP BY order_id HAVING COUNT(*) = 1)");
$pdo->commit();

printf("%d locations et %d clients ajoutés en %.1f s.\n", $n, count($customerIds), microtime(true) - $t0);
echo "Mesurez maintenant le temps de chargement de /commandes (onglet Réseau du navigateur).\n";
