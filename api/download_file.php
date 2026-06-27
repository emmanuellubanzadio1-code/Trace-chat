<?php
session_start();
require_once dirname(__DIR__) . '/connexion.php';

if (!isset($_SESSION['user_id'])) { http_response_code(403); exit; }

$id   = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM files WHERE id = ?");
$stmt->execute([$id]);
$file = $stmt->fetch();

if (!$file) { http_response_code(404); die('Fichier introuvable'); }

$path = dirname(__DIR__) . '/uploads/' . $file['filename_stored'];
if (!file_exists($path)) { http_response_code(404); die('Fichier manquant'); }

header('Content-Type: ' . $file['file_type']);
header('Content-Disposition: attachment; filename="' . addslashes($file['filename_original']) . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
exit;