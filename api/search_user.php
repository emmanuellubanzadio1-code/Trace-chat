<?php
session_start();
require_once dirname(__DIR__) . '/connexion.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['user' => null]);
    exit;
}

$me = (int)$_SESSION['user_id'];
$q  = trim($_GET['q'] ?? '');

if (!$q) {
    echo json_encode(['user' => null]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, username, email, phone
    FROM users
    WHERE (phone = ? OR email = ?) AND id != ? AND status = 'active'
    LIMIT 1
");
$stmt->execute([$q, $q, $me]);
$user = $stmt->fetch();
echo json_encode(['user' => $user ?: null]);