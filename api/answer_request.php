<?php
session_start();
require_once dirname(__DIR__) . '/connexion.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false]);
    exit;
}

$me     = (int)$_SESSION['user_id'];
$body   = json_decode(file_get_contents('php://input'), true);
$rid    = (int)($body['request_id'] ?? 0);
$action = $body['action'] ?? '';

$stmt = $pdo->prepare("SELECT * FROM friend_requests WHERE id = ? AND receiver_id = ?");
$stmt->execute([$rid, $me]);
$req = $stmt->fetch();

if (!$req) { echo json_encode(['success' => false]); exit; }

if ($action === 'accept') {
    $pdo->prepare("UPDATE friend_requests SET status = 'accepted' WHERE id = ?")->execute([$rid]);
    try {
        $pdo->prepare("INSERT INTO friends (user_id, friend_id) VALUES (?,?),(?,?)")
            ->execute([$me, $req['sender_id'], $req['sender_id'], $me]);
    } catch (PDOException $e) {}
    echo json_encode(['success' => true]);
} elseif ($action === 'decline') {
    $pdo->prepare("UPDATE friend_requests SET status = 'declined' WHERE id = ?")->execute([$rid]);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}