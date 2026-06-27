<?php
session_start();
require_once dirname(__DIR__) . '/connexion.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false]);
    exit;
}

$me      = (int)$_SESSION['user_id'];
$body    = json_decode(file_get_contents('php://input'), true);
$name    = trim($body['name'] ?? '');
$members = $body['members'] ?? [];

if (!$name) {
    echo json_encode(['success' => false, 'error' => 'Nom requis']);
    exit;
}

try {
    $pdo->prepare("INSERT INTO conversations (type, name, created_by) VALUES ('group', ?, ?)")
        ->execute([$name, $me]);
    $cid = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO conversation_members (conversation_id, user_id) VALUES (?,?)")
        ->execute([$cid, $me]);

    foreach ($members as $mid) {
        $mid = (int)$mid;
        if ($mid && $mid !== $me) {
            try {
                $pdo->prepare("INSERT INTO conversation_members (conversation_id, user_id) VALUES (?,?)")
                    ->execute([$cid, $mid]);
            } catch (PDOException $e) {}
        }
    }

    echo json_encode(['success' => true, 'conv_id' => $cid]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}