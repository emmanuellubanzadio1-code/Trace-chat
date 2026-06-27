<?php
session_start();
require_once dirname(__DIR__) . '/connexion.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false]);
    exit;
}

$me   = (int)$_SESSION['user_id'];
$body = json_decode(file_get_contents('php://input'), true);
$to   = (int)($body['to_user_id'] ?? 0);

if (!$to || $to === $me) {
    echo json_encode(['success' => false, 'error' => 'Invalide']);
    exit;
}

try {
    $pdo->prepare("INSERT INTO friend_requests (sender_id, receiver_id) VALUES (?, ?)")
        ->execute([$me, $to]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Demande déjà envoyée']);
}