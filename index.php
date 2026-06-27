<?php
require_once './connexion.php';
session_start();

if (!isset($_SESSION['initiated'])) {
    session_regenerate_id(true);
    $_SESSION['initiated'] = true;
}

// Déjà connecté → vers le chat.
// L'administration ne passe plus par ici : elle a son propre accès
// dédié sur admin_login.php, totalement séparé du compte utilisateur.
if (isset($_SESSION['user_id'])) {
    header("Location: chat.php");
    exit;
}

$error   = '';
$success = '';

// INSCRIPTION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($email) || empty($phone) || empty($password)) {
        $error = "Tous les champs sont obligatoires.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email invalide.";
    } elseif (!preg_match('/^\+?[0-9]{8,15}$/', $phone)) {
        $error = "Numéro de téléphone invalide. Exemple : +243812345678";
    } elseif (strlen($password) < 4) {
        $error = "Mot de passe trop court (minimum 4 caractères).";
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, phone, password) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$username, $email, $phone, $hashed]);
            $success = "Inscription réussie ! Connectez-vous maintenant.";
        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                $error = "Nom d'utilisateur, email ou téléphone déjà utilisé.";
            } else {
                $error = "Erreur technique, veuillez réessayer.";
            }
        }
    }
}

// CONNEXION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $login    = trim($_POST['login_input'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($login) || empty($password)) {
        $error = "Veuillez remplir tous les champs.";
    } else {
        $stmt = $pdo->prepare("
            SELECT * FROM users 
            WHERE (username = ? OR email = ? OR phone = ?)
            AND status = 'active'
        ");
        $stmt->execute([$login, $login, $login]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // Cet espace est réservé aux comptes utilisateur normaux.
            // Un compte admin doit se connecter via admin_login.php.
            if (($user['role'] ?? '') === 'admin') {
                $error = "Ce compte est administrateur. Connecte-toi via l'espace d'administration.";
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['username']   = $user['username'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_phone'] = $user['phone'];

                $pdo->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?")
                    ->execute([$user['id']]);

                header("Location: chat.php");
                exit;
            }
        } else {
            $error = "Identifiants incorrects ou compte bloqué.";
        }
    }
}

// DÉCONNEXION
if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TraceChat — Connexion</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: #1a1a2e;
            padding: 20px;
        }

        .footer {
            margin-top: 24px;
            text-align: center;
            font-size: 13px;
            color: #fff;
        }
        .footer a {
            color: #00d4ff;
            text-decoration: none;
            font-weight: 600;
        }

        .auth-wrapper {
            position: relative;
            width: 100%;
            max-width: 820px;
            height: 520px;
            border: 2px solid #00d4ff;
            box-shadow: 0 0 30px rgba(0,212,255,0.3);
            overflow: hidden;
            background: #1a1a2e;
        }

        .background-shape {
            position: absolute;
            right: 0; top: -5px;
            height: 620px; width: 860px;
            background: linear-gradient(45deg, #1a1a2e, #00d4ff);
            transform: rotate(10deg) skewY(40deg);
            transform-origin: bottom right;
            transition: 1.5s ease;
            transition-delay: 1.6s;
            z-index: 0;
        }
        .auth-wrapper.toggled .background-shape {
            transform: rotate(0deg) skewY(0deg);
            transition-delay: 0.5s;
        }

        .secondary-shape {
            position: absolute;
            left: 250px; top: 100%;
            height: 700px; width: 860px;
            background: #1a1a2e;
            border-top: 3px solid #00d4ff;
            transform: rotate(0deg) skewY(0deg);
            transform-origin: bottom left;
            transition: 1.5s ease;
            transition-delay: 0.5s;
            z-index: 0;
        }
        .auth-wrapper.toggled .secondary-shape {
            transform: rotate(-11deg) skewY(-41deg);
            transition-delay: 1.2s;
        }

        .credentials-panel {
            position: absolute;
            top: 0; width: 50%; height: 100%;
            display: flex; justify-content: center;
            flex-direction: column; z-index: 2;
        }

        /* ── CONNEXION ── */
        .credentials-panel.signin {
            left: 0;
            padding: 0 36px;
        }
        .credentials-panel.signin .slide-element {
            transform: translateX(0%);
            transition: 0.7s;
            opacity: 1;
        }
        .credentials-panel.signin .slide-element:nth-child(1) { transition-delay: 2.1s; }
        .credentials-panel.signin .slide-element:nth-child(2) { transition-delay: 2.2s; }
        .credentials-panel.signin .slide-element:nth-child(3) { transition-delay: 2.3s; }
        .credentials-panel.signin .slide-element:nth-child(4) { transition-delay: 2.4s; }
        .credentials-panel.signin .slide-element:nth-child(5) { transition-delay: 2.5s; }

        .auth-wrapper.toggled .credentials-panel.signin .slide-element {
            transform: translateX(-120%);
            opacity: 0;
        }
        .auth-wrapper.toggled .credentials-panel.signin .slide-element:nth-child(1) { transition-delay: 0s; }
        .auth-wrapper.toggled .credentials-panel.signin .slide-element:nth-child(2) { transition-delay: 0.1s; }
        .auth-wrapper.toggled .credentials-panel.signin .slide-element:nth-child(3) { transition-delay: 0.2s; }
        .auth-wrapper.toggled .credentials-panel.signin .slide-element:nth-child(4) { transition-delay: 0.3s; }
        .auth-wrapper.toggled .credentials-panel.signin .slide-element:nth-child(5) { transition-delay: 0.4s; }

        /* ── INSCRIPTION ── */
        .credentials-panel.signup {
            right: 0;
            padding: 0 40px;
        }
        .credentials-panel.signup .slide-element {
            transform: translateX(120%);
            transition: 0.7s ease;
            opacity: 0;
            filter: blur(10px);
        }
        .credentials-panel.signup .slide-element:nth-child(1) { transition-delay: 0s; }
        .credentials-panel.signup .slide-element:nth-child(2) { transition-delay: 0.1s; }
        .credentials-panel.signup .slide-element:nth-child(3) { transition-delay: 0.2s; }
        .credentials-panel.signup .slide-element:nth-child(4) { transition-delay: 0.3s; }
        .credentials-panel.signup .slide-element:nth-child(5) { transition-delay: 0.4s; }
        .credentials-panel.signup .slide-element:nth-child(6) { transition-delay: 0.5s; }
        .credentials-panel.signup .slide-element:nth-child(7) { transition-delay: 0.6s; }

        .auth-wrapper.toggled .credentials-panel.signup .slide-element {
            transform: translateX(0%);
            opacity: 1;
            filter: blur(0px);
        }
        .auth-wrapper.toggled .credentials-panel.signup .slide-element:nth-child(1) { transition-delay: 1.7s; }
        .auth-wrapper.toggled .credentials-panel.signup .slide-element:nth-child(2) { transition-delay: 1.8s; }
        .auth-wrapper.toggled .credentials-panel.signup .slide-element:nth-child(3) { transition-delay: 1.9s; }
        .auth-wrapper.toggled .credentials-panel.signup .slide-element:nth-child(4) { transition-delay: 2.0s; }
        .auth-wrapper.toggled .credentials-panel.signup .slide-element:nth-child(5) { transition-delay: 2.1s; }
        .auth-wrapper.toggled .credentials-panel.signup .slide-element:nth-child(6) { transition-delay: 2.2s; }
        .auth-wrapper.toggled .credentials-panel.signup .slide-element:nth-child(7) { transition-delay: 2.3s; }

        .credentials-panel h2 {
            font-size: 28px;
            text-align: center;
            margin-bottom: 6px;
        }

        .field-wrapper {
            position: relative;
            width: 100%;
            height: 46px;
            margin-top: 18px;
        }
        .field-wrapper input {
            width: 100%; height: 100%;
            background: transparent; border: none; outline: none;
            font-size: 15px; color: #fff; font-weight: 500;
            border-bottom: 2px solid #fff;
            padding-right: 26px;
            transition: 0.5s;
        }
        .field-wrapper input:focus,
        .field-wrapper input:valid {
            border-bottom: 2px solid #00d4ff;
        }
        .field-wrapper label {
            position: absolute;
            top: 50%; left: 0;
            transform: translateY(-50%);
            font-size: 14px; color: #fff;
            transition: 0.5s; pointer-events: none;
        }
        .field-wrapper input:focus ~ label,
        .field-wrapper input:valid ~ label {
            top: -5px;
            color: #00d4ff;
            font-size: 12px;
        }
        .field-wrapper i {
            position: absolute;
            top: 50%; right: 0;
            font-size: 16px;
            transform: translateY(-50%);
            color: #fff; transition: 0.3s;
        }
        .field-wrapper input:focus ~ i,
        .field-wrapper input:valid ~ i {
            color: #00d4ff;
        }

        .submit-button {
            position: relative;
            width: 100%; height: 44px;
            background: transparent;
            border-radius: 40px; cursor: pointer;
            font-size: 15px; font-weight: 600;
            border: 2px solid #00d4ff;
            overflow: hidden; z-index: 1;
            transition: all 0.2s; color: #fff;
        }
        .submit-button::before {
            content: "";
            position: absolute;
            height: 300%; width: 100%;
            background: linear-gradient(#1a1a2e, #00d4ff, #1a1a2e, #00d4ff);
            top: -100%; left: 0; z-index: -1; transition: 0.5s;
        }
        .submit-button:hover::before { top: 0; }

        .switch-link {
            font-size: 13px;
            text-align: center;
            margin: 14px 0 4px;
        }
        .switch-link a {
            text-decoration: none;
            color: #00d4ff;
            font-weight: 600;
            cursor: pointer;
        }
        .switch-link a:hover { text-decoration: underline; }

        /* Sections welcome */
        .welcome-section {
            position: absolute; top: 0;
            height: 100%; width: 50%;
            display: flex; justify-content: center;
            flex-direction: column;
            z-index: 1; pointer-events: none;
        }
        .welcome-section.signin {
            right: 0; text-align: right;
            padding: 0 36px 60px 140px;
        }
        .welcome-section.signin .slide-element {
            transform: translateX(0); transition: 0.7s ease;
            opacity: 1; filter: blur(0px);
        }
        .welcome-section.signin .slide-element:nth-child(1) { transition-delay: 2.0s; }
        .welcome-section.signin .slide-element:nth-child(2) { transition-delay: 2.1s; }

        .auth-wrapper.toggled .welcome-section.signin .slide-element {
            transform: translateX(120%); opacity: 0; filter: blur(10px);
        }
        .auth-wrapper.toggled .welcome-section.signin .slide-element:nth-child(1) { transition-delay: 0s; }
        .auth-wrapper.toggled .welcome-section.signin .slide-element:nth-child(2) { transition-delay: 0.1s; }

        .welcome-section.signup {
            left: 0; text-align: left;
            padding: 0 140px 60px 36px;
        }
        .welcome-section.signup .slide-element {
            transform: translateX(-120%); transition: 0.7s ease;
            opacity: 0; filter: blur(10px);
        }
        .welcome-section.signup .slide-element:nth-child(1) { transition-delay: 0s; }
        .welcome-section.signup .slide-element:nth-child(2) { transition-delay: 0.1s; }

        .auth-wrapper.toggled .welcome-section.signup .slide-element {
            transform: translateX(0%); opacity: 1; filter: blur(0);
        }
        .auth-wrapper.toggled .welcome-section.signup .slide-element:nth-child(1) { transition-delay: 1.7s; }
        .auth-wrapper.toggled .welcome-section.signup .slide-element:nth-child(2) { transition-delay: 1.8s; }

        .welcome-section h2 {
            text-transform: uppercase;
            font-size: 32px; line-height: 1.3;
            letter-spacing: 1px; font-weight: 700; color: #fff;
        }
        .welcome-section p {
            color: rgba(255,255,255,0.55);
            font-size: 12px; margin-top: 8px;
        }

        /* Alertes */
        .alert {
            text-align: center; padding: 7px 10px;
            margin-bottom: 8px; border-radius: 30px;
            font-size: 12px; font-weight: 500;
        }
        .alert-error {
            background: rgba(255,80,80,0.2);
            border: 1px solid #ff5252; color: #ffaaaa;
        }
        .alert-success {
            background: rgba(0,212,255,0.15);
            border: 1px solid #00d4ff; color: #aaffff;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .auth-wrapper { height: auto; min-height: 580px; }
            .background-shape, .secondary-shape { display: none; }
            .credentials-panel, .welcome-section { width: 100%; position: relative; }
            .credentials-panel.signin,
            .credentials-panel.signup { padding: 36px 24px; left: 0; right: 0; }
            .credentials-panel.signin { display: flex; }
            .credentials-panel.signup { display: none; }
            .auth-wrapper.toggled .credentials-panel.signin { display: none; }
            .auth-wrapper.toggled .credentials-panel.signup { display: flex; }
            .credentials-panel .slide-element { transform: none !important; opacity: 1 !important; filter: none !important; }
            .welcome-section { display: none; }
        }
    </style>
</head>
<body>

<div class="auth-wrapper" id="authWrapper">
    <div class="background-shape"></div>
    <div class="secondary-shape"></div>

    <!-- ── PANNEAU CONNEXION ── -->
    <div class="credentials-panel signin">
        <h2 class="slide-element">Connexion</h2>

        <?php if ($error && isset($_POST['login'])): ?>
        <div class="alert alert-error slide-element"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="alert alert-success slide-element"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="field-wrapper slide-element">
                <input type="text" name="login_input" id="loginInput" required>
                <label for="loginInput">Nom, Email ou Téléphone</label>
                <i class="fa-solid fa-user"></i>
            </div>
            <div class="field-wrapper slide-element">
                <input type="password" name="password" id="loginPwd" required>
                <label for="loginPwd">Mot de passe</label>
                <i class="fa-solid fa-lock"></i>
            </div>
            <div class="field-wrapper slide-element">
                <button type="submit" name="login" class="submit-button">
                    Se connecter
                </button>
            </div>
            <div class="switch-link slide-element">
                Pas encore de compte ?
                <a class="register-trigger">S'inscrire</a>
            </div>
        </form>
    </div>

    <!-- ── PANNEAU INSCRIPTION ── -->
    <div class="credentials-panel signup">
        <h2 class="slide-element">Inscription</h2>

        <?php if ($error && isset($_POST['register'])): ?>
        <div class="alert alert-error slide-element"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="field-wrapper slide-element">
                <input type="text" name="username" id="sUsername" required
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                <label for="sUsername">Nom d'utilisateur</label>
                <i class="fa-solid fa-user"></i>
            </div>
            <div class="field-wrapper slide-element">
                <input type="email" name="email" id="sEmail" required
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                <label for="sEmail">Adresse email</label>
                <i class="fa-solid fa-envelope"></i>
            </div>
            <div class="field-wrapper slide-element">
                <input type="tel" name="phone" id="sPhone" required
                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                <label for="sPhone">Téléphone (+243...)</label>
                <i class="fa-solid fa-phone"></i>
            </div>
            <div class="field-wrapper slide-element">
                <input type="password" name="password" id="sPwd" required>
                <label for="sPwd">Mot de passe</label>
                <i class="fa-solid fa-lock"></i>
            </div>
            <div class="field-wrapper slide-element">
                <button type="submit" name="register" class="submit-button">
                    Créer mon compte
                </button>
            </div>
            <div class="switch-link slide-element">
                Déjà inscrit ?
                <a class="login-trigger">Se connecter</a>
            </div>
        </form>
    </div>

    <!-- Sections welcome -->
    <div class="welcome-section signin">
        <h2 class="slide-element">Bon retour !</h2>
        <p class="slide-element">Connecte-toi pour rejoindre la discussion</p>
    </div>
    <div class="welcome-section signup">
        <h2 class="slide-element">Bienvenue !</h2>
        <p class="slide-element">Crée ton compte et rejoins TraceChat</p>
    </div>
</div>

<div class="footer">
    Réalisé avec ❤️ par <a href="#">TraceChat</a>
</div>

<script>
(function () {
    const wrapper  = document.getElementById('authWrapper');
    const toSignup = document.querySelector('.register-trigger');
    const toSignin = document.querySelector('.login-trigger');

    if (toSignup) {
        toSignup.addEventListener('click', e => {
            e.preventDefault();
            wrapper.classList.add('toggled');
        });
    }
    if (toSignin) {
        toSignin.addEventListener('click', e => {
            e.preventDefault();
            wrapper.classList.remove('toggled');
        });
    }

    <?php if ($error && isset($_POST['register'])): ?>
        wrapper.classList.add('toggled');
    <?php elseif ($error && isset($_POST['login'])): ?>
        wrapper.classList.remove('toggled');
    <?php elseif ($success): ?>
        wrapper.classList.remove('toggled');
    <?php endif; ?>
})();
</script>
</body>
</html>