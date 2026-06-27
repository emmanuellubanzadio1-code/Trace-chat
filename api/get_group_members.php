<?php
session_start();
require_once dirname(__DIR__) . '/connexion.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Non connecté']);
    exit;
}

$me     = (int)$_SESSION['user_id'];
$cid    = (int)($_GET['conv_id'] ?? 0);

if (!$cid) {
    echo json_encode(['success' => false, 'error' => 'conv_id manquant']);
    exit;
}

// Vérifier que le groupe existe et que l'utilisateur en est membre
$stmt = $pdo->prepare("
    SELECT c.id, c.name, c.created_at, c.created_by
    FROM conversations c
    JOIN conversation_members cm ON cm.conversation_id = c.id
    WHERE c.id = ? AND c.type = 'group' AND cm.user_id = ?
");
$stmt->execute([$cid, $me]);
$conv = $stmt->fetch();

if (!$conv) {
    echo json_encode(['success' => false, 'error' => 'Groupe introuvable']);
    exit;
}

// Récupérer tous les membres
$stmt = $pdo->prepare("
    SELECT u.id, u.username, u.email, u.phone,
           CASE WHEN u.id = ? THEN 1 ELSE 0 END AS is_admin
    FROM conversation_members cm
    JOIN users u ON u.id = cm.user_id
    WHERE cm.conversation_id = ?
    ORDER BY (u.id = ?) DESC, u.username ASC
");
$stmt->execute([$conv['created_by'], $cid, $conv['created_by']]);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'success'    => true,
    'members'    => $members,
    'name'       => $conv['name'],
    'created_at' => $conv['created_at']
]);
