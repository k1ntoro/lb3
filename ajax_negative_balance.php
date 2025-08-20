<?php
require_once 'db_connect.php';

header('Content-Type: application/json; charset=utf-8');

$stmt = $pdo->prepare('
    SELECT id_client, name, login, ip, balance
    FROM client
    WHERE balance < 0
    ORDER BY balance ASC
');
$stmt->execute();
$clients = $stmt->fetchAll();

echo json_encode($clients);