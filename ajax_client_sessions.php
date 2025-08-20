<?php
require_once 'db_connect.php';

$client_id = isset($_GET['client_id']) ? (int)$_GET['client_id'] : 0;

$stmt = $pdo->prepare('SELECT name FROM client WHERE id_client = :client_id');
$stmt->bindValue(':client_id', $client_id, PDO::PARAM_INT);
$stmt->execute();
$client = $stmt->fetch();

if (!$client) {
    echo '<div class="error">Клієнт не знайдений</div>';
    exit;
}

$stmt = $pdo->prepare('
    SELECT id_seanse, start, stop, in_traffic, out_traffic 
    FROM seanse 
    WHERE fid_client = :client_id
    ORDER BY start ASC
');
$stmt->bindValue(':client_id', $client_id, PDO::PARAM_INT);
$stmt->execute();
$sessions = $stmt->fetchAll();

echo '<h2>Сеанси роботи клієнта: ' . htmlspecialchars($client['name']) . '</h2>';

if (count($sessions) > 0): ?>
    <table>
        <thead>
            <tr>
                <th>ID сеансу</th>
                <th>Час початку</th>
                <th>Час завершення</th>
                <th>Вхідний трафік (Мб)</th>
                <th>Вихідний трафік (Мб)</th>
                <th>Загальний трафік (Мб)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($sessions as $session): ?>
                <tr>
                    <td><?= $session['id_seanse'] ?></td>
                    <td><?= $session['start'] ?></td>
                    <td><?= $session['stop'] ?></td>
                    <td><?= $session['in_traffic'] ?></td>
                    <td><?= $session['out_traffic'] ?></td>
                    <td><?= $session['in_traffic'] + $session['out_traffic'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <div class="no-results">У цього клієнта немає зареєстрованих сеансів.</div>
<?php endif;