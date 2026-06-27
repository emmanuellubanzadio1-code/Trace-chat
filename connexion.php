<?php
// fichier : connexion.php
// rôle : établir la connexion à la base de données MySQL

$host = 'localhost';
$dbname = 'auth_system';   // nom de votre base
$user = 'root';             // utilisateur MySQL (XAMPP = root)
$pass = '';                 // mot de passe (XAMPP = vide)

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Optionnel : définir le mode de fetch par défaut
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}
?>