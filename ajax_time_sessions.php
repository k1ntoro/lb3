<?php
require_once 'db_connect.php';

header('Content-Type: application/xml; charset=utf-8');

$start_time = isset($_GET['start_time']) ? $_GET['start_time'] : '00:00:00';
$end_time = isset($_GET['end_time']) ? $_GET['end_time'] : '23:59:59';

$stmt = $pdo->prepare('
    SELECT s.id_seanse, s.start, s.stop, s.in_traffic, s.out_traffic, c.name as client_name, c.id_client
    FROM seanse s
    JOIN client c ON s.fid_client = c.id_client
    WHERE 
        (s.start >= ? AND s.start <= ?) OR
        (s.stop >= ? AND s.stop <= ?) OR
        (s.start <= ? AND s.stop >= ?)
    ORDER BY s.start ASC
');

$stmt->execute([
    $start_time, $end_time,   
    $start_time, $end_time,   
    $start_time, $end_time    
]);

$sessions = $stmt->fetchAll();

echo '<?xml version="1.0" encoding="UTF-8"?>';
echo '<sessions>';

foreach ($sessions as $session) {
    echo '<session>';
    echo '<id_seanse>' . $session['id_seanse'] . '</id_seanse>';
    echo '<client_name>' . htmlspecialchars($session['client_name']) . '</client_name>';
    echo '<id_client>' . $session['id_client'] . '</id_client>';
    echo '<start>' . $session['start'] . '</start>';
    echo '<stop>' . $session['stop'] . '</stop>';
    echo '<in_traffic>' . $session['in_traffic'] . '</in_traffic>';
    echo '<out_traffic>' . $session['out_traffic'] . '</out_traffic>';
    echo '</session>';
}

echo '</sessions>';