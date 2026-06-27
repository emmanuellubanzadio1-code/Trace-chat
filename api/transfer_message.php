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
$mid  = (int)($body['message_id'] ?? 0);
$to   = (int)($body['to_user_id'] ?? 0);

if (!$mid || !$to) { echo json_encode(['success' => false]); exit; }

$stmt = $pdo->prepare("SELECT * FROM messages WHERE id = ?");
$stmt->execute([$mid]);
$original = $stmt->fetch();
$newTransferCount = 
$original['transfer_count'] + 1;
if (!$original) { echo json_encode(['success' => false]); exit; }

$stmt = $pdo->prepare("
    SELECT c.id FROM conversations c
    JOIN conversation_members cm1 ON cm1.conversation_id = c.id AND cm1.user_id = ?
    JOIN conversation_members cm2 ON cm2.conversation_id = c.id AND cm2.user_id = ?
    WHERE c.type = 'private' LIMIT 1
");
$stmt->execute([$me, $to]);
$conv = $stmt->fetch();

if ($conv) {
    $cid = (int)$conv['id'];
} else {
    $pdo->prepare("INSERT INTO conversations (type, created_by) VALUES ('private', ?)")->execute([$me]);
    $cid = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO conversation_members (conversation_id, user_id) VALUES (?,?),(?,?)")
        ->execute([$cid, $me, $cid, $to]);
}

$stmt = $pdo->prepare("
    INSERT INTO messages (conversation_id, content, original_sender_id, current_sender_id, is_transferred, file_id, trace_code, transfer_count)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->execute([
    $cid,
    $original['content'],
    $original['original_sender_id'],
    $me,
    $original['file_id']
]);
$newId = (int)$pdo->lastInsertId();

$pdo->prepare("INSERT INTO transfer_history (content_type, content_id, from_user_id, to_user_id) VALUES ('message',?,?,?)")
    ->execute([$newId, $me, $to]);

echo json_encode(['success' => true]);