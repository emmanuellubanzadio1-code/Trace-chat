<?php
session_start();
require_once dirname(__DIR__) . '/connexion.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) { echo json_encode(['messages'=>[]]); exit; }

$me     = (int)$_SESSION['user_id'];
$lastId = (int)($_GET['last_id'] ?? 0);
$fid    = (int)($_GET['friend_id'] ?? 0);
$cid    = (int)($_GET['conv_id'] ?? 0);

if ($fid && !$cid) {
    $stmt = $pdo->prepare("SELECT c.id FROM conversations c JOIN conversation_members cm1 ON cm1.conversation_id=c.id AND cm1.user_id=? JOIN conversation_members cm2 ON cm2.conversation_id=c.id AND cm2.user_id=? WHERE c.type='private' LIMIT 1");
    $stmt->execute([$me, $fid]);
    $conv = $stmt->fetch();
    if ($conv) $cid = (int)$conv['id'];
}

if (!$cid) { echo json_encode(['messages'=>[]]); exit; }

$stmt = $pdo->prepare("
    SELECT
        m.id, m.content, m.original_sender_id, m.current_sender_id,
        m.is_transferred, m.file_id, m.created_at,
        u1.username AS sender_name,
        u2.username AS original_sender_name,
        u2.phone    AS original_sender_phone,
        f.filename_original AS file_name,
        f.file_type, f.file_size
    FROM messages m
    JOIN users u1 ON u1.id = m.current_sender_id
    JOIN users u2 ON u2.id = m.original_sender_id
    LEFT JOIN files f ON f.id = m.file_id
    WHERE m.conversation_id = ? AND m.id > ? AND m.is_deleted = 0
    ORDER BY m.created_at ASC
    LIMIT 50
");
$stmt->execute([$cid, $lastId]);
echo json_encode(['messages' => $stmt->fetchAll()]);
