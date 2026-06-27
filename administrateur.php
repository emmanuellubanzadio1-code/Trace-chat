<?php
session_start();
require_once 'connexion.php';

// ── Protection : admin uniquement ──────────────────────────────────────────
// On considère que l'admin a un rôle 'admin' en session ou on vérifie en BDD.
// Adaptez selon votre système d'authentification.
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Vérifier que l'utilisateur connecté est admin (colonne role = 'admin')
// Vérification admin : colonne role peut ne pas exister, on accepte id=1 sinon
try {
    \$stmtCheck = \$pdo->prepare("SELECT role FROM users WHERE id = 1");
    \$stmtCheck->execute([\$_SESSION['user_id']]);
    \$cu = \$stmtCheck->fetch();
    if (!\$cu || \$cu['role'] !== 'admin') {
        header("Location: chat.php");
        exit;
    }
} catch (PDOException \$e) {
    // Colonne role absente : seul id=1 accède
    if ((int)\$_SESSION['user_id'] !== 1) {
        header("Location: chat.php");
        exit;
    }
}

// ── Actions POST ────────────────────────────────────────────────────────────
$action = $_POST['action'] ?? '';

if ($action === 'delete_user' && isset($_POST['user_id'])) {
    $uid = (int)$_POST['user_id'];
    if ($uid !== (int)$_SESSION['user_id']) {
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);
        $_SESSION['flash'] = '✅ Utilisateur supprimé.';
    }
    header("Location: administrateur.php"); exit;
}

if ($action === 'toggle_status' && isset($_POST['user_id'])) {
    $uid = (int)$_POST['user_id'];
    $pdo->prepare("UPDATE users SET status = IF(status='active','blocked','active') WHERE id = ?")->execute([$uid]);
    $_SESSION['flash'] = '✅ Statut modifié.';
    header("Location: administrateur.php"); exit;
}

if ($action === 'delete_group' && isset($_POST['group_id'])) {
    $gid = (int)$_POST['group_id'];
    $pdo->prepare("DELETE FROM conversations WHERE id = ? AND type = 'group'")->execute([$gid]);
    $_SESSION['flash'] = '✅ Groupe supprimé.';
    header("Location: administrateur.php"); exit;
}

if ($action === 'delete_message' && isset($_POST['msg_id'])) {
    $mid = (int)$_POST['msg_id'];
    $pdo->prepare("DELETE FROM messages WHERE id = ?")->execute([$mid]);
    $_SESSION['flash'] = '✅ Message supprimé.';
    header("Location: administrateur.php"); exit;
}

// ── Données ─────────────────────────────────────────────────────────────────
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// Stats globales
$stats = [];
$stats['users']    = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$stats['active']   = $pdo->query("SELECT COUNT(*) FROM users WHERE status='active'")->fetchColumn();
$stats['blocked']   = $pdo->query("SELECT COUNT(*) FROM users WHERE status='blocked'")->fetchColumn();
$stats['groups']   = $pdo->query("SELECT COUNT(*) FROM conversations WHERE type='group'")->fetchColumn();
$stats['messages'] = $pdo->query("SELECT COUNT(*) FROM messages")->fetchColumn();
$stats['files']    = $pdo->query("SELECT COUNT(*) FROM files")->fetchColumn() ?? 0;

// Utilisateurs
$users = $pdo->query("
    SELECT id, user, u.email, u.phone, u.status, u.created_at,
           COUNT(DISTINCT m.id) AS msg_count
    FROM users u
    LEFT JOIN messages m ON m.current_sender_id = u.id
    GROUP BY u.id
    ORDER BY u.created_at DESC
")->fetchAll();

// Groupes
$groups = $pdo->query("
    SELECT c.id, c.name, c.created_at,
           u.username AS creator,
           COUNT(DISTINCT cm.user_id) AS member_count,
           COUNT(DISTINCT m.id) AS msg_count
    FROM conversations c
    JOIN users u ON u.id = c.created_by
    LEFT JOIN conversation_members cm ON cm.conversation_id = c.id
    LEFT JOIN messages m ON m.conversation_id = c.id
    WHERE c.type = 'group'
    GROUP BY c.id
    ORDER BY c.created_at DESC
")->fetchAll();

// Derniers messages (50)
$messages = $pdo->query("
    SELECT m.id, m.content, m.created_at, m.is_transferred,
           u.username AS sender,
           c.name AS conv_name, c.type AS conv_type
    FROM messages m
    JOIN users u ON u.id = m.current_sender_id
    LEFT JOIN conversations c ON c.id = m.conversation_id
    ORDER BY m.created_at DESC
    LIMIT 50
")->fetchAll();

// Demandes d'amis
$requests = $pdo->query("
    SELECT fr.id, fr.status, fr.created_at,
           s.username AS sender, r.username AS receiver
    FROM friend_requests fr
    JOIN users s ON s.id = fr.sender_id
    JOIN users r ON r.id = fr.receiver_id
    ORDER BY fr.created_at DESC
    LIMIT 30
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration — TraceChat</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --bg:      #0f0f1e;
            --sidebar: #0a0a1a;
            --surface: #1a1a2e;
            --surf2:   #20203a;
            --surf3:   #252545;
            --border:  #2a2a4a;
            --accent:  #00d4ff;
            --text:    #ffffff;
            --muted:   #8888aa;
            --dim:     #555580;
            --danger:  #ff5252;
            --warn:    #ffb300;
            --success: #00e676;
        }
        html, body { height: 100%; font-family: 'Poppins', sans-serif; background: var(--bg); color: var(--text); }
        body { display: flex; }

        /* ── SIDEBAR ── */
        .adm-sidebar {
            width: 220px; min-width: 220px; height: 100vh;
            background: var(--sidebar); border-right: 1px solid var(--border);
            display: flex; flex-direction: column; position: sticky; top: 0;
        }
        .adm-brand {
            padding: 20px 16px 16px;
            border-bottom: 1px solid var(--border);
        }
        .adm-brand h2 { font-size: 17px; font-weight: 700; }
        .adm-brand h2 span { color: var(--accent); }
        .adm-brand p { font-size: 10px; color: var(--muted); margin-top: 3px; }

        .adm-nav { flex: 1; padding: 12px 8px; }
        .nav-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px; border-radius: 10px; cursor: pointer;
            font-size: 13px; color: var(--muted); transition: all .2s;
            text-decoration: none; margin-bottom: 3px;
        }
        .nav-item:hover { background: var(--surf2); color: var(--text); }
        .nav-item.active { background: rgba(0,212,255,.12); color: var(--accent); font-weight: 600; }
        .nav-ico { font-size: 16px; width: 20px; text-align: center; }

        .adm-footer {
            padding: 12px 16px; border-top: 1px solid var(--border);
            font-size: 11px; color: var(--muted);
        }
        .adm-footer a { color: var(--accent); text-decoration: none; }

        /* ── MAIN ── */
        .adm-main {
            flex: 1; overflow-y: auto; padding: 28px 32px;
        }
        .adm-main::-webkit-scrollbar { width: 4px; }
        .adm-main::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }

        .page-title {
            font-size: 22px; font-weight: 700; margin-bottom: 6px;
        }
        .page-title span { color: var(--accent); }
        .page-sub { font-size: 12px; color: var(--muted); margin-bottom: 28px; }

        /* ── STATS CARDS ── */
        .stats-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 16px; margin-bottom: 36px;
        }
        .stat-card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 14px; padding: 18px 16px;
        }
        .stat-card .s-ico { font-size: 26px; margin-bottom: 8px; }
        .stat-card .s-val { font-size: 28px; font-weight: 700; }
        .stat-card .s-lbl { font-size: 11px; color: var(--muted); margin-top: 2px; }
        .stat-card.accent { border-color: rgba(0,212,255,.3); background: rgba(0,212,255,.05); }
        .stat-card.danger { border-color: rgba(255,82,82,.3); background: rgba(255,82,82,.05); }
        .stat-card.warn   { border-color: rgba(255,179,0,.3); background: rgba(255,179,0,.05); }

        /* ── SECTIONS ── */
        .section { display: none; }
        .section.active { display: block; }

        .section-title {
            font-size: 16px; font-weight: 600; margin-bottom: 16px;
            padding-bottom: 10px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; gap: 8px;
        }

        /* ── TABLE ── */
        .adm-table-wrap {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 14px; overflow: hidden; margin-bottom: 28px;
        }
        .adm-table { width: 100%; border-collapse: collapse; font-size: 12px; }
        .adm-table th {
            background: var(--surf3); padding: 10px 14px;
            text-align: left; color: var(--muted); font-weight: 600;
            font-size: 11px; text-transform: uppercase; letter-spacing: .5px;
        }
        .adm-table td { padding: 10px 14px; border-top: 1px solid var(--border); vertical-align: middle; }
        .adm-table tr:hover td { background: var(--surf2); }

        /* ── BADGES ── */
        .badge-role {
            display: inline-block; padding: 2px 8px; border-radius: 6px;
            font-size: 10px; font-weight: 600;
        }
        .badge-role.admin  { background: rgba(0,212,255,.15); color: var(--accent); border: 1px solid rgba(0,212,255,.3); }
        .badge-role.user   { background: rgba(136,136,170,.15); color: var(--muted); border: 1px solid var(--border); }
        .badge-status.active { color: var(--success); }
        .badge-status.banned { color: var(--danger); }
        .badge-fr.pending  { color: var(--warn); }
        .badge-fr.accepted { color: var(--success); }
        .badge-fr.declined { color: var(--danger); }

        /* ── BTNS ── */
        .abtn {
            padding: 4px 10px; border: none; border-radius: 7px;
            font-size: 11px; font-weight: 600; cursor: pointer;
            font-family: 'Poppins', sans-serif;
        }
        .abtn.danger { background: rgba(255,82,82,.15); color: var(--danger); border: 1px solid rgba(255,82,82,.3); }
        .abtn.warn   { background: rgba(255,179,0,.15);  color: var(--warn);   border: 1px solid rgba(255,179,0,.3); }
        .abtn.ok     { background: rgba(0,230,118,.15);  color: var(--success); border: 1px solid rgba(0,230,118,.3); }

        /* ── SEARCH ── */
        .tbl-search {
            background: var(--surf2); border: 1px solid var(--border);
            border-radius: 9px; padding: 8px 13px; color: var(--text);
            font-family: 'Poppins', sans-serif; font-size: 12px; outline: none;
            width: 240px; margin-bottom: 14px;
        }
        .tbl-search:focus { border-color: var(--accent); }
        .tbl-search::placeholder { color: var(--muted); }

        /* ── FLASH ── */
        .flash {
            background: rgba(0,230,118,.1); border: 1px solid rgba(0,230,118,.3);
            border-radius: 10px; padding: 10px 16px; margin-bottom: 20px;
            font-size: 13px; color: var(--success); display: flex; align-items: center; gap: 8px;
        }

        /* ── CONFIRM DIALOG ── */
        .confirm-overlay {
            position: fixed; inset: 0; background: rgba(0,0,0,.8);
            display: none; align-items: center; justify-content: center; z-index: 9999;
        }
        .confirm-overlay.show { display: flex; }
        .confirm-box {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 16px; padding: 28px; width: 340px; text-align: center;
        }
        .confirm-box h4 { font-size: 15px; margin-bottom: 10px; }
        .confirm-box p { font-size: 12px; color: var(--muted); margin-bottom: 20px; line-height: 1.5; }
        .confirm-btns { display: flex; gap: 10px; }
        .confirm-btns button {
            flex: 1; padding: 10px; border: none; border-radius: 9px;
            font-family: 'Poppins', sans-serif; font-size: 13px; font-weight: 600; cursor: pointer;
        }
        .confirm-btns .yes { background: var(--danger); color: #fff; }
        .confirm-btns .no  { background: var(--surf3); color: var(--muted); border: 1px solid var(--border); }

        /* Truncate long text */
        .truncate { max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    </style>
</head>
<body>

<!-- ── SIDEBAR ─────────────────────────────────────── -->
<div class="adm-sidebar">
    <div class="adm-brand">
        <h2>Trace<span>Chat</span></h2>
        <p>🛡️ Panneau d'administration</p>
    </div>
    <nav class="adm-nav">
        <a class="nav-item active" onclick="switchSection('dashboard', this)" href="#">
            <span class="nav-ico">📊</span> Tableau de bord
        </a>
        <a class="nav-item" onclick="switchSection('users', this)" href="#">
            <span class="nav-ico">👤</span> Utilisateurs
            <span style="margin-left:auto;font-size:10px;background:rgba(0,212,255,.15);
                         color:var(--accent);padding:1px 7px;border-radius:10px;">
                <?= $stats['users'] ?>
            </span>
        </a>
        <a class="nav-item" onclick="switchSection('groups', this)" href="#">
            <span class="nav-ico">👥</span> Groupes
            <span style="margin-left:auto;font-size:10px;background:rgba(0,212,255,.15);
                         color:var(--accent);padding:1px 7px;border-radius:10px;">
                <?= $stats['groups'] ?>
            </span>
        </a>
        <a class="nav-item" onclick="switchSection('messages', this)" href="#">
            <span class="nav-ico">💬</span> Messages
        </a>
        <a class="nav-item" onclick="switchSection('requests', this)" href="#">
            <span class="nav-ico">🔔</span> Demandes d'amis
        </a>
    </nav>
    <div class="adm-footer">
        Connecté : <strong><?= htmlspecialchars($_SESSION['username']) ?></strong><br>
        <a href="chat.php">← Retour au chat</a> &nbsp;|&nbsp;
        <a href="logout.php">Déconnexion</a>
    </div>
</div>

<!-- ── MAIN ─────────────────────────────────────────── -->
<div class="adm-main">

    <?php if ($flash): ?>
    <div class="flash"><?= htmlspecialchars($flash) ?></div>
    <?php endif; ?>

    <!-- ══ TABLEAU DE BORD ══ -->
    <div class="section active" id="sec-dashboard">
        <div class="page-title">Tableau de <span>bord</span></div>
        <div class="page-sub">Vue d'ensemble de TraceChat</div>

        <div class="stats-grid">
            <div class="stat-card accent">
                <div class="s-ico">👤</div>
                <div class="s-val"><?= $stats['users'] ?></div>
                <div class="s-lbl">Utilisateurs total</div>
            </div>
            <div class="stat-card">
                <div class="s-ico">✅</div>
                <div class="s-val" style="color:var(--success)"><?= $stats['active'] ?></div>
                <div class="s-lbl">Actifs</div>
            </div>
            <div class="stat-card danger">
                <div class="s-ico">🚫</div>
                <div class="s-val" style="color:var(--danger)"><?= $stats['blocked'] ?></div>
                <div class="s-lbl">Bloqués</div>
            </div>
            <div class="stat-card">
                <div class="s-ico">👥</div>
                <div class="s-val"><?= $stats['groups'] ?></div>
                <div class="s-lbl">Groupes</div>
            </div>
            <div class="stat-card">
                <div class="s-ico">💬</div>
                <div class="s-val"><?= $stats['messages'] ?></div>
                <div class="s-lbl">Messages</div>
            </div>
            <div class="stat-card warn">
                <div class="s-ico">📎</div>
                <div class="s-val"><?= $stats['files'] ?></div>
                <div class="s-lbl">Fichiers partagés</div>
            </div>
        </div>

        <!-- Top utilisateurs actifs -->
        <div class="section-title">🏆 Top utilisateurs (par messages)</div>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Utilisateur</th>
                        <th>Email</th>
                        <th>Messages envoyés</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $top = $pdo->query("
                        SELECT u.username, u.email, u.status, COUNT(m.id) AS cnt
                        FROM users u
                        LEFT JOIN messages m ON m.current_sender_id = u.id
                        GROUP BY u.id ORDER BY cnt DESC LIMIT 10
                    ")->fetchAll();
                    foreach ($top as $i => $t): ?>
                    <tr>
                        <td style="color:var(--muted)"><?= $i + 1 ?></td>
                        <td><strong><?= htmlspecialchars($t['username']) ?></strong></td>
                        <td style="color:var(--muted)"><?= htmlspecialchars($t['email']) ?></td>
                        <td><strong style="color:var(--accent)"><?= $t['cnt'] ?></strong></td>
                        <td><span class="badge-status <?= $t['status'] ?>"><?= $t['status'] === 'active' ? '✅ Actif' : '🚫 Bloqué' ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ══ UTILISATEURS ══ -->
    <div class="section" id="sec-users">
        <div class="page-title">Gestion des <span>utilisateurs</span></div>
        <div class="page-sub"><?= $stats['users'] ?> utilisateurs inscrits</div>

        <input type="text" class="tbl-search" placeholder="🔍 Rechercher un utilisateur..."
               oninput="filterTable(this, 'tbl-users')">

        <div class="adm-table-wrap">
            <table class="adm-table" id="tbl-users">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Rôle</th>
                        <th>Statut</th>
                        <th>Messages</th>
                        <th>Inscrit le</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td style="color:var(--muted)"><?= $u['id'] ?></td>
                        <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                        <td class="truncate" title="<?= htmlspecialchars($u['email']) ?>">
                            <?= htmlspecialchars($u['email']) ?>
                        </td>
                        <td><?= htmlspecialchars($u['phone'] ?? '—') ?></td>
                        <td>
                            <span class="badge-role <?= $u['role'] ?>">
                                <?= $u['role'] === 'admin' ? '🛡️ Admin' : '👤 User' ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge-status <?= $u['status'] ?>">
                                <?= $u['status'] === 'active' ? '✅ Actif' : '🚫 Bloqué' ?>
                            </span>
                        </td>
                        <td style="color:var(--accent);font-weight:600"><?= $u['msg_count'] ?></td>
                        <td style="color:var(--muted);font-size:11px;">
                            <?= date('d/m/Y', strtotime($u['created_at'])) ?>
                        </td>
                        <td>
                            <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <button type="submit" class="abtn warn"
                                    title="<?= $u['status'] === 'active' ? 'Bloquér' : 'Débloquer' ?>">
                                    <?= $u['status'] === 'active' ? '🚫 Bloquér' : '✅ Débloquer' ?>
                                </button>
                            </form>
                            <button class="abtn danger" onclick="confirmDelete('user', <?= $u['id'] ?>, '<?= htmlspecialchars($u['username'], ENT_QUOTES) ?>')">
                                🗑️ Suppr.
                            </button>
                            <?php else: ?>
                            <span style="font-size:11px;color:var(--muted)">— vous —</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ══ GROUPES ══ -->
    <div class="section" id="sec-groups">
        <div class="page-title">Gestion des <span>groupes</span></div>
        <div class="page-sub"><?= $stats['groups'] ?> groupes créés</div>

        <input type="text" class="tbl-search" placeholder="🔍 Rechercher un groupe..."
               oninput="filterTable(this, 'tbl-groups')">

        <div class="adm-table-wrap">
            <table class="adm-table" id="tbl-groups">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Créé par</th>
                        <th>Membres</th>
                        <th>Messages</th>
                        <th>Créé le</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($groups as $g): ?>
                    <tr>
                        <td style="color:var(--muted)"><?= $g['id'] ?></td>
                        <td><strong>👥 <?= htmlspecialchars($g['name']) ?></strong></td>
                        <td><?= htmlspecialchars($g['creator']) ?></td>
                        <td style="color:var(--accent);font-weight:600"><?= $g['member_count'] ?></td>
                        <td style="color:var(--accent);font-weight:600"><?= $g['msg_count'] ?></td>
                        <td style="color:var(--muted);font-size:11px;">
                            <?= date('d/m/Y', strtotime($g['created_at'])) ?>
                        </td>
                        <td>
                            <button class="abtn danger"
                                onclick="confirmDelete('group', <?= $g['id'] ?>, '<?= htmlspecialchars($g['name'], ENT_QUOTES) ?>')">
                                🗑️ Supprimer
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ══ MESSAGES ══ -->
    <div class="section" id="sec-messages">
        <div class="page-title">Derniers <span>messages</span></div>
        <div class="page-sub">50 messages les plus récents</div>

        <input type="text" class="tbl-search" placeholder="🔍 Rechercher dans les messages..."
               oninput="filterTable(this, 'tbl-messages')">

        <div class="adm-table-wrap">
            <table class="adm-table" id="tbl-messages">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Expéditeur</th>
                        <th>Conversation</th>
                        <th>Contenu</th>
                        <th>Transféré</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($messages as $m): ?>
                    <tr>
                        <td style="color:var(--muted)"><?= $m['id'] ?></td>
                        <td><strong><?= htmlspecialchars($m['sender']) ?></strong></td>
                        <td style="color:var(--muted)">
                            <?= $m['conv_name'] ? ('👥 ' . htmlspecialchars($m['conv_name'])) : '💬 Privé' ?>
                        </td>
                        <td class="truncate" title="<?= htmlspecialchars($m['content'] ?? '') ?>">
                            <?= $m['content'] ? htmlspecialchars(substr($m['content'], 0, 60)) . (strlen($m['content']) > 60 ? '…' : '') : '<em style="color:var(--muted)">Fichier</em>' ?>
                        </td>
                        <td><?= $m['is_transferred'] ? '<span style="color:var(--accent)">↗️ Oui</span>' : '—' ?></td>
                        <td style="color:var(--muted);font-size:11px;">
                            <?= date('d/m/Y H:i', strtotime($m['created_at'])) ?>
                        </td>
                        <td>
                            <button class="abtn danger"
                                onclick="confirmDelete('message', <?= $m['id'] ?>, 'ce message')">
                                🗑️ Suppr.
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ══ DEMANDES ══ -->
    <div class="section" id="sec-requests">
        <div class="page-title">Demandes <span>d'amis</span></div>
        <div class="page-sub">30 demandes les plus récentes</div>

        <div class="adm-table-wrap">
            <table class="adm-table" id="tbl-requests">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Expéditeur</th>
                        <th>Destinataire</th>
                        <th>Statut</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $rq): ?>
                    <tr>
                        <td style="color:var(--muted)"><?= $rq['id'] ?></td>
                        <td><strong><?= htmlspecialchars($rq['sender']) ?></strong></td>
                        <td><?= htmlspecialchars($rq['receiver']) ?></td>
                        <td>
                            <span class="badge-fr <?= $rq['status'] ?>">
                                <?php
                                $icons = ['pending' => '⏳ En attente', 'accepted' => '✅ Acceptée', 'declined' => '❌ Refusée'];
                                echo $icons[$rq['status']] ?? $rq['status'];
                                ?>
                            </span>
                        </td>
                        <td style="color:var(--muted);font-size:11px;">
                            <?= date('d/m/Y H:i', strtotime($rq['created_at'])) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- ── CONFIRM DIALOG ─────────────────────────── -->
<div class="confirm-overlay" id="confirmOverlay">
    <div class="confirm-box">
        <div style="font-size:36px;margin-bottom:12px;">⚠️</div>
        <h4 id="confirmTitle">Confirmer la suppression</h4>
        <p id="confirmText">Cette action est irréversible.</p>
        <div class="confirm-btns">
            <button class="yes" id="confirmYes">Oui, supprimer</button>
            <button class="no" onclick="closeConfirm()">Annuler</button>
        </div>
    </div>
</div>

<!-- Formulaires cachés pour les suppressions -->
<form method="POST" id="formDeleteUser" style="display:none">
    <input type="hidden" name="action" value="delete_user">
    <input type="hidden" name="user_id" id="delUserId">
</form>
<form method="POST" id="formDeleteGroup" style="display:none">
    <input type="hidden" name="action" value="delete_group">
    <input type="hidden" name="group_id" id="delGroupId">
</form>
<form method="POST" id="formDeleteMessage" style="display:none">
    <input type="hidden" name="action" value="delete_message">
    <input type="hidden" name="msg_id" id="delMsgId">
</form>

<script>
// ── Navigation sections ─────────────────────────────────
function switchSection(name, el) {
    document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    document.getElementById('sec-' + name).classList.add('active');
    el.classList.add('active');
    event.preventDefault();
}

// ── Filtre tableau ──────────────────────────────────────
function filterTable(inp, tblId) {
    const q = inp.value.toLowerCase();
    const rows = document.querySelectorAll('#' + tblId + ' tbody tr');
    rows.forEach(r => {
        r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}

// ── Confirm dialog ──────────────────────────────────────
let pendingAction = null;

function confirmDelete(type, id, label) {
    document.getElementById('confirmTitle').textContent = 'Supprimer ' + label + ' ?';
    document.getElementById('confirmText').textContent  =
        'Cette action est irréversible. Toutes les données associées seront supprimées.';
    document.getElementById('confirmOverlay').classList.add('show');

    document.getElementById('confirmYes').onclick = function() {
        if (type === 'user') {
            document.getElementById('delUserId').value = id;
            document.getElementById('formDeleteUser').submit();
        } else if (type === 'group') {
            document.getElementById('delGroupId').value = id;
            document.getElementById('formDeleteGroup').submit();
        } else if (type === 'message') {
            document.getElementById('delMsgId').value = id;
            document.getElementById('formDeleteMessage').submit();
        }
    };
}

function closeConfirm() {
    document.getElementById('confirmOverlay').classList.remove('show');
}
document.getElementById('confirmOverlay').addEventListener('click', function(e) {
    if (e.target === this) closeConfirm();
});
</script>
</body>
</html>