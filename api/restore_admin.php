<?php
session_start();
if (isset($_SESSION['admin_id'])) {
    require_once dirname(__DIR__) . '/connexion.php';
    $stmt = $pdo->prepare("SELECT id, username, email FROM users WHERE id=?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    if ($admin) {
        $_SESSION['user_id']   = $admin['id'];
        $_SESSION['username']  = $admin['username'];
        $_SESSION['user_email']= $admin['email'];
        unset($_SESSION['admin_id']);
    }
}
header("Location: ../administrateur.php"); exit;
