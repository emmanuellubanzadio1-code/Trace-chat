<?php
session_start();
require_once dirname(__DIR__) . '/connexion.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) { echo json_encode(['success' => false]); exit; }

$me   = (int)$_SESSION['user_id'];
$body = json_decode(file_get_contents('php://input'), true);
$mid  = (int)($body['message_id'] ?? 0);

$stmt = $pdo->prepare("SELECT id FROM messages WHERE id = ? AND current_sender_id = ?");
$stmt->execute([$mid, $me]);
if (!$stmt->fetch()) { echo json_encode(['success' => false, 'error' => 'Non autorisé']); exit; }

$pdo->prepare("UPDATE messages SET is_deleted = 1 WHERE id = ?")->execute([$mid]);
echo json_encode(['success' => true]);