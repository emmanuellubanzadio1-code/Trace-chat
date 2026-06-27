<?php
session_start();
require_once dirname(__DIR__) . '/connexion.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Non connecté']);
    exit;
}

$me      = (int)$_SESSION['user_id'];
$content = trim($_POST['content'] ?? '');
$fid     = (int)($_POST['friend_id'] ?? 0);
$cid     = (int)($_POST['conv_id'] ?? 0);
$fileId  = null;

if (!empty($_FILES['file']['tmp_name'])) {
    $file     = $_FILES['file'];
    $origName = basename($file['name']);
    $mime     = mime_content_type($file['tmp_name']);
    $size     = $file['size'];
    $allowed  = ['image/jpeg','image/png','image/gif','image/webp',
                 'application/pdf','application/msword','video/mp4',
                 'audio/mpeg','text/plain',
                 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                 'application/vnd.ms-excel',
                 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];

    if (in_array($mime, $allowed) && $size <= 10 * 1024 * 1024) {
        $ext    = pathinfo($origName, PATHINFO_EXTENSION);
        $stored = uniqid('f_', true) . '.' . $ext;
        $dir    = dirname(__DIR__) . '/uploads/';
        if (!is_dir($dir)) mkdir($dir, 0775, true);

        if (move_uploaded_file($file['tmp_name'], $dir . $stored)) {
            $hash = hash_file('sha256', $dir . $stored);
            $stmt = $pdo->prepare("
                INSERT INTO files (filename_original, filename_stored, file_type, file_size, file_hash, original_uploader_id, current_owner_id)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$origName, $stored, $mime, $size, $hash, $me, $me]);
            $fileId = (int)$pdo->lastInsertId();
        }
    }
}

if (!$content && !$fileId) {
    echo json_encode(['success' => false, 'error' => 'Message vide']);
    exit;
}

if ($fid && !$cid) {
    $stmt = $pdo->prepare("
        SELECT c.id FROM conversations c
        JOIN conversation_members cm1 ON cm1.conversation_id = c.id AND cm1.user_id = ?
        JOIN conversation_members cm2 ON cm2.conversation_id = c.id AND cm2.user_id = ?
        WHERE c.type = 'private' LIMIT 1
    ");
    $stmt->execute([$me, $fid]);
    $conv = $stmt->fetch();

    if ($conv) {
        $cid = (int)$conv['id'];
    } else {
        $pdo->prepare("INSERT INTO conversations (type, created_by) VALUES ('private', ?)")->execute([$me]);
        $cid = (int)$pdo->lastInsertId();
        $pdo->prepare("INSERT INTO conversation_members (conversation_id, user_id) VALUES (?,?),(?,?)")
            ->execute([$cid, $me, $cid, $fid]);
    }
}

if (!$cid) {
    echo json_encode(['success' => false, 'error' => 'Conversation introuvable']);
    exit;
}

$stmt = $pdo->prepare("
    $traceCode  = 'TRC-' .
    strtoupper(substr(md5(uniqid)),0,10));
    INSERT INTO messages (conversation_id, content, original_sender_id, current_sender_id, file_id,trace_code,transfert_count)
    VALUES (?, ?, ?, ?, ?, ?, 0)
");
$stmt->execute([$cid, $content ?: null, $me, $me, $fileId]);

echo json_encode(['success' => true]);