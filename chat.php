<?php
session_start();
require_once 'connexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$me = [
    'id'       => $_SESSION['user_id'],
    'username' => $_SESSION['username'],
    'email'    => $_SESSION['user_email'] ?? ''
];

// Récupérer les amis
$stmt = $pdo->prepare("
    SELECT id, username, email, phone
    FROM users
    WHERE ID != ?
    ORDER BY username ASC
");
$stmt->execute([$me['id']]);
$friends = $stmt->fetchAll();

// Récupérer les groupes
$stmt = $pdo->prepare("
    SELECT c.id, c.name
    FROM conversations c
    JOIN conversation_members cm ON cm.conversation_id = c.id
    WHERE cm.user_id = ? AND c.type = 'group'
    ORDER BY c.created_at DESC
");
$stmt->execute([$me['id']]);
$groups = $stmt->fetchAll();

// Demandes d'amis en attente
$stmt = $pdo->prepare("
    SELECT fr.id, fr.sender_id, u.username, u.email, u.phone
    FROM friend_requests fr
    JOIN users u ON u.id = fr.sender_id
    WHERE fr.receiver_id = ? AND fr.status = 'pending'
");
$stmt->execute([$me['id']]);
$pending = $stmt->fetchAll();

// Tous les utilisateurs (pour la création de groupe)
$stmt2 = $pdo->prepare("SELECT id, username, phone, email FROM users WHERE id != ? AND status = 'active' ORDER BY username ASC");
$stmt2->execute([$me['id']]);
$allUsers = $stmt2->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TraceChat</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg:       #1a1a2e;
            --sidebar:  #12122a;
            --surface:  #1e1e3a;
            --surface2: #252545;
            --border:   #2a2a4a;
            --accent:   #00d4ff;
            --text:     #ffffff;
            --muted:    #8888aa;
            --dim:      #555580;
            --sent:     #005c7a;
            --recv:     #1e1e3a;
            --danger:   #ff5252;
            --success:  #00e676;
        }

        html, body { height: 100%; overflow: hidden; font-family: 'Poppins', sans-serif; }
        body { background: var(--bg); color: var(--text); display: flex; }

        /* ── SIDEBAR ── */
        .sidebar {
            width: 300px; min-width: 300px; height: 100vh;
            background: var(--sidebar);
            border-right: 1px solid var(--border);
            display: flex; flex-direction: column;
        }

        .s-header {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
        }
        .brand { font-size: 19px; font-weight: 700; }
        .brand span { color: var(--accent); }

        .s-actions { display: flex; gap: 6px; }
        .ibtn {
            width: 34px; height: 34px;
            background: var(--surface2); border: 1px solid var(--border);
            border-radius: 9px; display: flex; align-items: center;
            justify-content: center; cursor: pointer; font-size: 15px;
            color: var(--muted); transition: all .2s;
            text-decoration: none; position: relative;
        }
        .ibtn:hover { background: var(--border); color: var(--text); }
        .badge {
            position: absolute; top: -5px; right: -5px;
            background: var(--danger); color: #fff;
            font-size: 9px; font-weight: 700;
            border-radius: 50%; width: 15px; height: 15px;
            display: flex; align-items: center; justify-content: center;
        }

        .s-search { padding: 10px 14px; border-bottom: 1px solid var(--border); }
        .s-search input {
            width: 100%; background: var(--surface2);
            border: 1px solid var(--border); border-radius: 9px;
            padding: 8px 12px 8px 32px; color: var(--text);
            font-family: 'Poppins', sans-serif; font-size: 12px; outline: none;
        }
        .s-search input:focus { border-color: var(--accent); }
        .s-search input::placeholder { color: var(--muted); }
        .s-search-wrap { position: relative; }
        .s-search-icon { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); font-size: 13px; color: var(--muted); }

        .tabs { display: flex; border-bottom: 1px solid var(--border); }
        .tab {
            flex: 1; padding: 9px; background: none; border: none;
            color: var(--muted); font-family: 'Poppins', sans-serif;
            font-size: 11px; font-weight: 500; cursor: pointer;
            border-bottom: 2px solid transparent; transition: all .2s;
        }
        .tab.active { color: var(--accent); border-bottom-color: var(--accent); }

        .list { flex: 1; overflow-y: auto; }
        .list::-webkit-scrollbar { width: 3px; }
        .list::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }

        .litem {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 14px; cursor: pointer; transition: background .15s;
        }
        .litem:hover { background: var(--surface2); }
        .litem.active { background: var(--surface); border-left: 3px solid var(--accent); }

        .av {
            width: 42px; height: 42px; border-radius: 50%;
            background: linear-gradient(135deg, #00d4ff, #005c7a);
            display: flex; align-items: center; justify-content: center;
            font-size: 15px; font-weight: 600; color: #fff; flex-shrink: 0;
        }
        .av.grp { border-radius: 11px; background: linear-gradient(135deg, #7c3aed, #4c1d95); }

        .linfo { flex: 1; min-width: 0; }
        .lname { font-size: 13px; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .lsub  { font-size: 11px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 1px; }

        .s-footer {
            padding: 10px 14px; border-top: 1px solid var(--border);
            display: flex; align-items: center; gap: 9px;
        }
        .mav {
            width: 32px; height: 32px; border-radius: 50%;
            background: linear-gradient(135deg, #00d4ff, #005c7a);
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; font-weight: 600; color: #fff;
        }

        /* ── CHAT ── */
        .chat { flex: 1; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }

        .empty {
            flex: 1; display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            color: var(--muted); gap: 14px;
        }
        .empty .eico { font-size: 64px; opacity: .2; }
        .empty h3 { font-size: 18px; font-weight: 600; color: var(--dim); }
        .empty p { font-size: 12px; }

        .c-header {
            padding: 12px 18px; border-bottom: 1px solid var(--border);
            background: var(--sidebar); display: flex; align-items: center; gap: 10px;
        }
        .c-header-info h3 { font-size: 14px; font-weight: 600; }
        .c-header-info span { font-size: 11px; color: var(--muted); }
        .c-header-actions { margin-left: auto; display: flex; gap: 6px; }

        .messages {
            flex: 1; overflow-y: auto; padding: 16px 14px;
            display: flex; flex-direction: column; gap: 3px;
            background: var(--bg); min-height: 0;
        }
        .messages::-webkit-scrollbar { width: 3px; }
        .messages::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }

        .mrow { display: flex; align-items: flex-end; gap: 6px; }
        .mrow.sent { flex-direction: row-reverse; }

        .mav2 {
            width: 24px; height: 24px; border-radius: 50%;
            background: linear-gradient(135deg, #7c3aed, #4c1d95);
            display: flex; align-items: center; justify-content: center;
            font-size: 9px; font-weight: 600; color: #fff; flex-shrink: 0;
        }

        .bubble {
            max-width: 60%; padding: 8px 12px;
            border-radius: 15px; font-size: 13px;
            line-height: 1.5; word-break: break-word;
        }
        .bubble.sent {
            background: var(--sent); border-bottom-right-radius: 3px;
            border: 1px solid rgba(0,212,255,.2);
        }
        .bubble.recv {
            background: var(--recv); border-bottom-left-radius: 3px;
            border: 1px solid var(--border);
        }
        .btime {
            font-size: 10px; color: var(--dim); margin-top: 3px;
            display: flex; align-items: center; gap: 3px;
        }
        .sent .btime { justify-content: flex-end; color: rgba(0,212,255,.4); }

        .tr-badge {
            display: inline-flex; align-items: center; gap: 2px;
            font-size: 10px; color: var(--accent);
            background: rgba(0,212,255,.08);
            border: 1px solid rgba(0,212,255,.2);
            border-radius: 5px; padding: 1px 6px; margin-bottom: 3px;
        }
        .orig-sender { font-size: 10px; color: var(--accent); margin-bottom: 2px; font-weight: 500; }

        .fbubble {
            display: flex; align-items: center; gap: 8px;
            background: rgba(255,255,255,.05); border-radius: 9px;
            padding: 8px; cursor: pointer; transition: background .2s;
        }
        .fbubble:hover { background: rgba(255,255,255,.1); }

        /* ── INPUT BAR ── */
        .ibar {
            padding: 10px 14px; border-top: 1px solid var(--border);
            background: var(--sidebar); display: flex; align-items: flex-end; gap: 8px;
        }
        .attach {
            width: 38px; height: 38px; background: var(--surface2);
            border: 1px solid var(--border); border-radius: 9px;
            display: flex; align-items: center; justify-content: center;
            font-size: 17px; color: var(--muted); cursor: pointer; flex-shrink: 0;
        }
        .attach:hover { background: var(--border); color: var(--text); }
        #msgInput {
            flex: 1; background: var(--surface2); border: 1px solid var(--border);
            border-radius: 13px; padding: 9px 13px; color: var(--text);
            font-family: 'Poppins', sans-serif; font-size: 13px; outline: none;
            resize: none; max-height: 90px; line-height: 1.4;
        }
        #msgInput:focus { border-color: var(--accent); }
        #msgInput::placeholder { color: var(--muted); }
        .sbtn {
            width: 40px; height: 40px;
            background: linear-gradient(135deg, #00d4ff, #005c7a);
            border: none; border-radius: 11px; display: flex;
            align-items: center; justify-content: center; font-size: 17px;
            cursor: pointer; flex-shrink: 0;
            box-shadow: 0 4px 14px rgba(0,212,255,.3); transition: transform .2s;
        }
        .sbtn:hover { transform: scale(1.05); }

        .upbar {
            display: none; align-items: center; gap: 8px;
            padding: 7px 14px; background: var(--surface2);
            border-top: 1px solid var(--border); font-size: 12px;
        }
        .upbar.show { display: flex; }
        .upbar .xbtn { cursor: pointer; color: var(--danger); margin-left: auto; }

        /* ── MODALS ── */
        .overlay {
            position: fixed; inset: 0; background: rgba(0,0,0,.75);
            display: none; align-items: center; justify-content: center; z-index: 1000;
        }
        .overlay.show { display: flex; }
        .modal {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 16px; padding: 24px; width: 380px;
            max-width: 95vw; max-height: 85vh; overflow-y: auto;
        }
        .modal h3 { font-size: 16px; font-weight: 600; margin-bottom: 16px; color: var(--accent); }
        .modal input {
            width: 100%; background: var(--surface2); border: 1px solid var(--border);
            border-radius: 9px; padding: 10px 13px; color: var(--text);
            font-family: 'Poppins', sans-serif; font-size: 13px; outline: none; margin-bottom: 10px;
        }
        .modal input:focus { border-color: var(--accent); }
        .mbtn {
            width: 100%; padding: 11px; border: none; border-radius: 9px;
            font-family: 'Poppins', sans-serif; font-size: 13px; font-weight: 600;
            cursor: pointer; margin-top: 4px;
        }
        .mbtn.p { background: linear-gradient(135deg, #00d4ff, #005c7a); color: #fff; }
        .mbtn.s { background: var(--surface2); color: var(--muted); border: 1px solid var(--border); margin-top: 6px; }

        .mitem {
            display: flex; align-items: center; gap: 9px; padding: 9px;
            border-radius: 9px; cursor: pointer; transition: background .15s; margin-bottom: 3px;
        }
        .mitem:hover { background: var(--surface2); }
        .mitem.sel { background: rgba(0,212,255,.1); border: 1px solid rgba(0,212,255,.3); }
        .smav {
            width: 32px; height: 32px; border-radius: 50%;
            background: linear-gradient(135deg, #00d4ff, #005c7a);
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; font-weight: 600; color: #fff;
        }

        .rqitem {
            display: flex; align-items: center; gap: 9px; padding: 9px;
            border-radius: 9px; background: var(--surface2); margin-bottom: 7px;
        }
        .rqbtns { display: flex; gap: 5px; margin-left: auto; }
        .rqbtn {
            padding: 4px 10px; border: none; border-radius: 7px;
            font-size: 11px; font-weight: 600; cursor: pointer;
        }
        .rqbtn.ok { background: rgba(0,230,118,.15); color: var(--success); border: 1px solid rgba(0,230,118,.3); }
        .rqbtn.no { background: rgba(255,82,82,.15); color: var(--danger); border: 1px solid rgba(255,82,82,.3); }

        /* ── CONTEXT MENU ── */
        .ctx {
            position: fixed; background: var(--surface); border: 1px solid var(--border);
            border-radius: 11px; padding: 5px; z-index: 9999; display: none;
            box-shadow: 0 8px 28px rgba(0,0,0,.6); min-width: 150px;
        }
        .ctx.show { display: block; }
        .cxitem {
            padding: 8px 13px; border-radius: 7px; cursor: pointer;
            font-size: 12px; display: flex; align-items: center; gap: 7px; transition: background .15s;
        }
        .cxitem:hover { background: var(--surface2); }
        .cxitem.red { color: var(--danger); }

        /* ── TOAST ── */
        .toast {
            position: fixed; bottom: 20px; right: 20px;
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 11px; padding: 11px 16px;
            font-size: 13px; z-index: 99999; display: none;
            box-shadow: 0 6px 24px rgba(0,0,0,.5);
        }
        .toast.show { display: block; }

        /* ── CONFIRM BOX (style WhatsApp) ── */
        .confirm-box {
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px;
            text-align: center;
            margin-bottom: 6px;
        }
        .confirm-box .cb-ico { font-size: 40px; margin-bottom: 10px; }
        .confirm-box p { font-size: 13px; color: var(--muted); line-height: 1.5; }
        .confirm-box strong { color: var(--text); }

        /* ── MEMBERS SEARCH dans modal ── */
        #mbrSearch {
            width: 100%; background: var(--surface2); border: 1px solid var(--border);
            border-radius: 9px; padding: 8px 12px; color: var(--text);
            font-family: 'Poppins', sans-serif; font-size: 12px; outline: none;
            margin-bottom: 10px;
        }
        #mbrSearch:focus { border-color: var(--accent); }
        #mbrSearch::placeholder { color: var(--muted); }

        #mlist { max-height: 240px; overflow-y: auto; }
        #mlist::-webkit-scrollbar { width: 3px; }
        #mlist::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <div class="s-header">
        <div class="brand">Trace<span>Chat</span></div>
        <div class="s-actions">
            <div class="ibtn" onclick="show('mReqs')" title="Demandes">
                🔔
                <?php if (count($pending) > 0): ?>
                <span class="badge"><?= count($pending) ?></span>
                <?php endif; ?>
            </div>
            <div class="ibtn" onclick="show('mAdd')" title="Ajouter ami">➕</div>
            <div class="ibtn" onclick="show('mGrp')" title="Créer un groupe">👥</div>
            <a href="logout.php" class="ibtn" title="Déconnexion">🚪</a>
        </div>
    </div>

    <div class="s-search">
        <div class="s-search-wrap">
            <span class="s-search-icon">🔍</span>
            <input type="text" placeholder="Rechercher..." oninput="filterList(this.value)">
        </div>
    </div>

    <div class="tabs">
        <button class="tab active" onclick="showTab('amis', this)">💬 Amis</button>
        <button class="tab" onclick="showTab('groupes', this)">👥 Groupes</button>
    </div>

    <!-- Liste amis -->
    <div class="list" id="t-amis">
        <?php if (empty($friends)): ?>
        <div style="text-align:center;padding:36px 16px;color:var(--muted);font-size:12px;">
            Aucun ami.<br>Appuie sur ➕ pour en ajouter.
        </div>
        <?php endif; ?>
        <?php foreach ($friends as $f): ?>
        <div class="litem" id="fi-<?= $f['id'] ?>"
             onclick="openChat(<?= $f['id'] ?>, '<?= htmlspecialchars($f['username'], ENT_QUOTES) ?>')"
             data-name="<?= strtolower($f['username']) ?>">
            <div class="av"><?= strtoupper(substr($f['username'], 0, 1)) ?></div>
            <div class="linfo">
                <div class="lname"><?= htmlspecialchars($f['username']) ?></div>
                <div class="lsub"><?= htmlspecialchars($f['phone'] ?? $f['email']) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Liste groupes -->
    <div class="list" id="t-groupes" style="display:none">
        <?php if (empty($groups)): ?>
        <div style="text-align:center;padding:36px 16px;color:var(--muted);font-size:12px;">
            Aucun groupe.<br>Appuie sur 👥 pour en créer un.
        </div>
        <?php endif; ?>
        <?php foreach ($groups as $g): ?>
        <div class="litem"
             onclick="openGroup(<?= $g['id'] ?>, '<?= htmlspecialchars($g['name'], ENT_QUOTES) ?>')"
             data-name="<?= strtolower($g['name']) ?>">
            <div class="av grp"><?= strtoupper(substr($g['name'], 0, 1)) ?></div>
            <div class="linfo">
                <div class="lname"><?= htmlspecialchars($g['name']) ?></div>
                <div class="lsub">Groupe</div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="s-footer">
        <div class="mav"><?= strtoupper(substr($me['username'], 0, 1)) ?></div>
        <div>
            <div style="font-size:13px;font-weight:500"><?= htmlspecialchars($me['username']) ?></div>
            <div style="font-size:11px;color:var(--muted)"><?= htmlspecialchars($me['email']) ?></div>
        </div>
    </div>
</div>

<!-- ZONE CHAT -->
<div class="chat">
    <div class="empty" id="chatEmpty">
        <div class="eico">💬</div>
        <h3>TraceChat</h3>
        <p>Sélectionne un ami pour commencer</p>
    </div>

    <div id="chatActive" style="display:none;flex-direction:column;flex:1;min-height:0;">
        <div class="c-header" onclick="onHeaderClick()" style="cursor:pointer;">
            <div class="av" id="hAv">A</div>
            <div class="c-header-info">
                <h3 id="hName">Nom</h3>
                <span id="hSub">Ami</span>
            </div>
            <div class="c-header-actions" onclick="event.stopPropagation()">
                <div class="ibtn" onclick="show('mTrans')" title="Transférer">↗️</div>
            </div>
        </div>

        <div class="upbar" id="upbar">
            <span>📎</span>
            <span id="upname"></span>
            <span class="xbtn" onclick="cancelUpload()">✕</span>
        </div>

        <div class="messages" id="msgBox"></div>

        <div class="ibar">
            <label class="attach">
                📎
                <input type="file" id="fileInput" style="display:none" onchange="previewFile(this)">
            </label>
            <textarea id="msgInput" placeholder="Écrire un message..."
                      rows="1" onkeydown="handleKey(event)" oninput="autoResize(this)"></textarea>
            <button class="sbtn" onclick="sendMsg()">➤</button>
        </div>
    </div>
</div>

<!-- CONTEXT MENU -->
<div class="ctx" id="ctx">
    <div class="cxitem" onclick="ctxFwd()">↗️ Transférer</div>
    <div class="cxitem red" onclick="ctxDel()">🗑️ Supprimer</div>
</div>

<!-- MODAL AJOUTER AMI -->
<div class="overlay" id="mAdd">
    <div class="modal">
        <h3>➕ Ajouter un ami</h3>
        <p style="font-size:12px;color:var(--muted);margin-bottom:14px;">
            Entre le numéro de téléphone ou l'email
        </p>
        <input type="text" id="fsearch" placeholder="📱 Numéro ou 📧 Email">
        <div id="fresult" style="margin-bottom:10px;"></div>
        <button class="mbtn p" onclick="searchFriend()">Rechercher</button>
        <button class="mbtn s" onclick="hide('mAdd')">Annuler</button>
    </div>
</div>

<!-- MODAL DEMANDES -->
<div class="overlay" id="mReqs">
    <div class="modal">
        <h3>🔔 Demandes d'amis</h3>
        <?php if (empty($pending)): ?>
        <p style="font-size:13px;color:var(--muted);text-align:center;padding:18px 0;">Aucune demande</p>
        <?php endif; ?>
        <?php foreach ($pending as $r): ?>
        <div class="rqitem" id="rq-<?= $r['id'] ?>">
            <div class="smav"><?= strtoupper(substr($r['username'], 0, 1)) ?></div>
            <div>
                <div style="font-size:13px;font-weight:500"><?= htmlspecialchars($r['username']) ?></div>
                <div style="font-size:11px;color:var(--muted)"><?= htmlspecialchars($r['phone'] ?? $r['email']) ?></div>
            </div>
            <div class="rqbtns">
                <button class="rqbtn ok" onclick="answerReq(<?= $r['id'] ?>, <?= $r['sender_id'] ?>, 'accept')">✓</button>
                <button class="rqbtn no" onclick="answerReq(<?= $r['id'] ?>, <?= $r['sender_id'] ?>, 'decline')">✕</button>
            </div>
        </div>
        <?php endforeach; ?>
        <button class="mbtn s" onclick="hide('mReqs')">Fermer</button>
    </div>
</div>

<!-- ═══════════════════════════════════════════
     MODAL GROUPE — Flow en 3 étapes (WhatsApp)
     ═══════════════════════════════════════════ -->
<div class="overlay" id="mGrp">
    <div class="modal">
        <h3>👥 Nouveau groupe</h3>

        <!-- ÉTAPE 0 : Confirmation -->
        <div id="grpStep0">
            <div class="confirm-box">
                <div class="cb-ico">👥</div>
                <p>
                    Voulez-vous créer un <strong>nouveau groupe</strong> ?<br>
                    Vous pourrez lui donner un nom et choisir les membres.
                </p>
            </div>
            <button class="mbtn p" onclick="grpGoStep1()">Oui, créer un groupe ✓</button>
            <button class="mbtn s" onclick="hide('mGrp')">Annuler</button>
        </div>

        <!-- ÉTAPE 1 : Nom du groupe -->
        <div id="grpStep1" style="display:none">
            <p style="font-size:12px;color:var(--muted);margin-bottom:14px;">
                Étape 1 / 2 — Donne un nom à ton groupe
            </p>
            <input type="text" id="gname" placeholder="Ex : Les amis de la fac" maxlength="60">
            <button class="mbtn p" onclick="grpGoStep2()">Suivant → Choisir les membres</button>
            <button class="mbtn s" onclick="grpGoStep0()">← Retour</button>
        </div>

        <!-- ÉTAPE 2 : Sélection des membres -->
        <div id="grpStep2" style="display:none">
            <p style="font-size:12px;color:var(--muted);margin-bottom:4px;">
                Étape 2 / 2 — Choisis les membres
            </p>
            <p style="font-size:11px;color:var(--accent);margin-bottom:10px;font-weight:500;" id="grpNameDisplay"></p>

            <input type="text" id="mbrSearch" placeholder="🔍 Rechercher un utilisateur..."
                   oninput="filterMembers(this.value)">

            <div id="mlist">
                <?php if (empty($allUsers)): ?>
                <p style="font-size:12px;color:var(--muted);text-align:center;padding:16px 0;">
                    Aucun autre utilisateur inscrit
                </p>
                <?php endif; ?>
                <?php foreach ($allUsers as $u): ?>
                <div class="mitem" onclick="toggleMbr(this, <?= $u['id'] ?>)" id="mbr-<?= $u['id'] ?>"
                     data-uname="<?= strtolower($u['username']) ?>">
                    <div class="smav"><?= strtoupper(substr($u['username'], 0, 1)) ?></div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:13px;font-weight:500"><?= htmlspecialchars($u['username']) ?></div>
                        <div style="font-size:11px;color:var(--muted)"><?= htmlspecialchars($u['phone'] ?? $u['email']) ?></div>
                    </div>
                    <span id="chk-<?= $u['id'] ?>" style="font-size:18px;color:var(--accent);display:none;">✓</span>
                </div>
                <?php endforeach; ?>
            </div>

            <div id="selectedCount"
                 style="font-size:12px;color:var(--accent);margin-top:10px;margin-bottom:6px;font-weight:500;">
                0 membre sélectionné
            </div>

            <button class="mbtn p" onclick="createGroup()">✅ Créer le groupe</button>
            <button class="mbtn s" onclick="grpGoStep1()">← Retour</button>
        </div>
    </div>
</div>

<!-- MODAL TRANSFERT -->
<div class="overlay" id="mTrans">
    <div class="modal">
        <h3>↗️ Transférer vers...</h3>
        <p style="font-size:12px;color:var(--muted);margin-bottom:12px;">
            Clic droit sur un message, puis choisis ici
        </p>
        <?php foreach ($friends as $f): ?>
        <div class="mitem" onclick="doTransfer(<?= $f['id'] ?>)">
            <div class="smav"><?= strtoupper(substr($f['username'], 0, 1)) ?></div>
            <div>
                <div style="font-size:13px;font-weight:500"><?= htmlspecialchars($f['username']) ?></div>
                <div style="font-size:11px;color:var(--muted)"><?= htmlspecialchars($f['phone'] ?? $f['email']) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
        <button class="mbtn s" onclick="hide('mTrans')">Annuler</button>
    </div>
</div>

<div class="toast" id="toast"></div>

<script>
const ME = <?= $me['id'] ?>;
let cFid = null, cCid = null, cMid = null;
let selFile = null, selMbrs = [], lastId = 0, poll = null;
let chatMode = 'private'; // 'private' ou 'group'

// ══════════════════════════
//  TABS
// ══════════════════════════
function showTab(t, b) {
    document.querySelectorAll('.tab').forEach(x => x.classList.remove('active'));
    b.classList.add('active');
    document.getElementById('t-amis').style.display    = t === 'amis'    ? 'block' : 'none';
    document.getElementById('t-groupes').style.display = t === 'groupes' ? 'block' : 'none';
}

// ══════════════════════════
//  FILTRE SIDEBAR
// ══════════════════════════
function filterList(q) {
    q = q.toLowerCase();
    document.querySelectorAll('.litem').forEach(el => {
        el.style.display = (el.dataset.name || '').includes(q) ? 'flex' : 'none';
    });
}

// ══════════════════════════
//  OUVRIR CHAT PRIVÉ
// ══════════════════════════
function openChat(fid, uname) {
    cFid = fid; cCid = null; lastId = 0;
    document.getElementById('chatEmpty').style.display  = 'none';
    document.getElementById('chatActive').style.display = 'flex';
    document.getElementById('hAv').textContent   = uname[0].toUpperCase();
    document.getElementById('hName').textContent = uname;
    document.getElementById('hSub').textContent  = 'Ami';
    document.getElementById('msgBox').innerHTML  = '';
    document.querySelectorAll('.litem').forEach(el => el.classList.remove('active'));
    const el = document.getElementById('fi-' + fid);
    if (el) el.classList.add('active');
    if (poll) clearInterval(poll);
    loadMsgs();
    poll = setInterval(loadMsgs, 2000);
}

// ══════════════════════════
//  OUVRIR GROUPE
// ══════════════════════════
function openGroup(cid, name) {
    cFid = null; cCid = cid; lastId = 0;
    chatMode = 'group';
    document.getElementById('chatEmpty').style.display  = 'none';
    document.getElementById('chatActive').style.display = 'flex';
    document.getElementById('hAv').textContent   = name[0].toUpperCase();
    document.getElementById('hAv').className     = 'av grp';
    document.getElementById('hName').textContent = name;
    document.getElementById('hSub').textContent  = '👥 Groupe · Clique pour voir les membres';
    document.getElementById('msgBox').innerHTML  = '';
    document.querySelectorAll('.litem').forEach(el => el.classList.remove('active'));
    if (poll) clearInterval(poll);
    loadMsgs();
    poll = setInterval(loadMsgs, 2000);
}

// ══════════════════════════
//  CHARGER MESSAGES
// ══════════════════════════
async function loadMsgs() {
    const p = new URLSearchParams({ last_id: lastId });
    if (cFid) p.append('friend_id', cFid);
    if (cCid) p.append('conv_id', cCid);
    try {
        const r = await fetch('api/get_messages.php?' + p);
        const d = await r.json();
        if (d.messages && d.messages.length > 0) {
            d.messages.forEach(m => renderMsg(m));
            lastId = d.messages[d.messages.length - 1].id;
            scrollBot();
        }
    } catch(e) {}
}

// ══════════════════════════
//  AFFICHER MESSAGE
// ══════════════════════════
function renderMsg(m) {
    const sent = parseInt(m.current_sender_id) === ME;
    const box  = document.getElementById('msgBox');
    const row  = document.createElement('div');
    row.className = 'mrow ' + (sent ? 'sent' : 'recv');
    row.dataset.id = m.id;
    row.oncontextmenu = e => showCtx(e, m.id);

    let inner = '';
    if (!sent) inner += `<div class="mav2">${(m.sender_name||'?')[0].toUpperCase()}</div>`;

    let bc = '';
    // Nom expéditeur visible dans les groupes (messages reçus)
    if (!sent && chatMode === 'group') {
        bc += `<div style="font-size:10px;color:var(--accent);font-weight:700;margin-bottom:3px;">${esc(m.sender_name||'')}</div>`;
    }
    if (parseInt(m.is_transferred)) {
        bc += `<div class="tr-badge">↗️ Transféré</div>`;
        // Auteur original TOUJOURS affiché — même après 10 transferts, on sait qui a écrit en premier
        bc += `<div class="orig-sender">✍️ Auteur original : ${esc(m.original_sender_name||'?')}</div>`;
    }
    if (m.file_id) {
        bc += `<div class="fbubble" onclick="dlFile(${m.file_id})">
            <span style="font-size:24px">${fIcon(m.file_type)}</span>
            <div>
                <div style="font-size:12px;font-weight:500">${esc(m.file_name || 'Fichier')}</div>
                <div style="font-size:10px;color:var(--muted)">${m.file_size ? fmtSz(m.file_size) : ''}</div>
            </div>
            <span>⬇️</span>
        </div>`;
    } else {
        bc += esc(m.content || '');
    }
    bc += `<div class="btime">
        <span>${fmtT(m.created_at)}</span>
        ${sent ? '<span>✓✓</span>' : ''}
    </div>`;

    inner += `<div class="bubble ${sent ? 'sent' : 'recv'}">${bc}</div>`;
    row.innerHTML = inner;
    box.appendChild(row);
}

// ══════════════════════════
//  ENVOYER MESSAGE
// ══════════════════════════
async function sendMsg() {
    const inp = document.getElementById('msgInput');
    const txt = inp.value.trim();
    if (!txt && !selFile) return;
    if (!cFid && !cCid) return;
    const fd = new FormData();
    if (txt)   fd.append('content', txt);
    if (cFid)  fd.append('friend_id', cFid);
    if (cCid)  fd.append('conv_id', cCid);
    if (selFile) fd.append('file', selFile);
    inp.value = ''; autoResize(inp); cancelUpload();
    try {
        const r = await fetch('api/send_message.php', { method: 'POST', body: fd });
        const d = await r.json();
        if (d.success) loadMsgs();
        else toast('❌ ' + (d.error || 'Erreur'));
    } catch(e) { toast('❌ Erreur réseau'); }
}

// ══════════════════════════
//  CHERCHER AMI
// ══════════════════════════
async function searchFriend() {
    const q = document.getElementById('fsearch').value.trim();
    if (!q) return;
    try {
        const r = await fetch('api/search_user.php?q=' + encodeURIComponent(q));
        const d = await r.json();
        const div = document.getElementById('fresult');
        if (d.user) {
            div.innerHTML = `
                <div class="mitem" style="background:var(--surface2);border:1px solid var(--border);margin-bottom:8px;">
                    <div class="smav">${d.user.username[0].toUpperCase()}</div>
                    <div>
                        <div style="font-size:13px;font-weight:500">${esc(d.user.username)}</div>
                        <div style="font-size:11px;color:var(--muted)">${esc(d.user.phone || d.user.email)}</div>
                    </div>
                    <button onclick="sendReq(${d.user.id})"
                        style="margin-left:auto;padding:5px 10px;background:rgba(0,212,255,.15);
                               border:1px solid rgba(0,212,255,.3);border-radius:7px;
                               color:var(--accent);font-size:11px;cursor:pointer;font-weight:600;">
                        Ajouter
                    </button>
                </div>`;
        } else {
            div.innerHTML = `<p style="font-size:12px;color:var(--muted);">Aucun utilisateur trouvé</p>`;
        }
    } catch(e) { toast('❌ Erreur réseau'); }
}

async function sendReq(uid) {
    try {
        const r = await fetch('api/send_request.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ to_user_id: uid })
        });
        const d = await r.json();
        if (d.success) { toast('✅ Demande envoyée !'); hide('mAdd'); }
        else toast('❌ ' + (d.error || 'Erreur'));
    } catch(e) { toast('❌ Erreur réseau'); }
}

async function answerReq(rid, sid, action) {
    try {
        const r = await fetch('api/answer_request.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ request_id: rid, action })
        });
        const d = await r.json();
        document.getElementById('rq-' + rid)?.remove();
        if (d.success) {
            toast(action === 'accept' ? '✅ Ami ajouté !' : '❌ Refusé');
            if (action === 'accept') setTimeout(() => location.reload(), 1200);
        }
    } catch(e) {}
}

// ══════════════════════════════════════════
//  GROUPE — NAVIGATION ENTRE ÉTAPES
// ══════════════════════════════════════════
function grpGoStep0() {
    document.getElementById('grpStep0').style.display = 'block';
    document.getElementById('grpStep1').style.display = 'none';
    document.getElementById('grpStep2').style.display = 'none';
}
function grpGoStep1() {
    document.getElementById('grpStep0').style.display = 'none';
    document.getElementById('grpStep1').style.display = 'block';
    document.getElementById('grpStep2').style.display = 'none';
    document.getElementById('gname').focus();
}
function grpGoStep2() {
    const name = document.getElementById('gname').value.trim();
    if (!name) { toast('⚠️ Entre un nom de groupe'); return; }
    document.getElementById('grpStep1').style.display = 'none';
    document.getElementById('grpStep2').style.display = 'block';
    document.getElementById('grpNameDisplay').textContent = '📝 Groupe : ' + name;
    // Reset recherche membres
    document.getElementById('mbrSearch').value = '';
    filterMembers('');
}

// Reset du modal quand on le ferme
function openGrpModal() {
    // Reset tous les états
    selMbrs = [];
    document.querySelectorAll('.mitem[id^="mbr-"]').forEach(el => {
        el.classList.remove('sel');
    });
    document.querySelectorAll('[id^="chk-"]').forEach(el => {
        el.style.display = 'none';
    });
    document.getElementById('selectedCount').textContent = '0 membre sélectionné';
    document.getElementById('gname').value = '';
    document.getElementById('mbrSearch').value = '';
    filterMembers('');
    grpGoStep0();
    show('mGrp');
}

// Surcharger le bouton 👥 dans la sidebar
document.querySelector('.ibtn[title="Créer un groupe"]').onclick = openGrpModal;

// ══════════════════════════════════════════
//  GROUPE — TOGGLE MEMBRE
// ══════════════════════════════════════════
function toggleMbr(el, id) {
    const i = selMbrs.indexOf(id);
    const chk = document.getElementById('chk-' + id);
    if (i > -1) {
        selMbrs.splice(i, 1);
        el.classList.remove('sel');
        chk.style.display = 'none';
    } else {
        selMbrs.push(id);
        el.classList.add('sel');
        chk.style.display = 'inline';
    }
    const n = selMbrs.length;
    document.getElementById('selectedCount').textContent =
        n + ' membre' + (n > 1 ? 's' : '') + ' sélectionné' + (n > 1 ? 's' : '');
}

// ══════════════════════════════════════════
//  GROUPE — FILTRE MEMBRES
// ══════════════════════════════════════════
function filterMembers(q) {
    q = q.toLowerCase();
    document.querySelectorAll('#mlist .mitem').forEach(el => {
        const name = (el.dataset.uname || '');
        el.style.display = name.includes(q) ? 'flex' : 'none';
    });
}

// ══════════════════════════════════════════
//  GROUPE — CRÉER
// ══════════════════════════════════════════
async function createGroup() {
    const name = document.getElementById('gname').value.trim();
    if (!name) { toast('⚠️ Entre un nom'); return; }
    if (selMbrs.length === 0) { toast('⚠️ Sélectionne au moins un membre'); return; }

    try {
        const r = await fetch('api/create_group.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ name, members: selMbrs })
            currentConversation = data.conv_id;
            loadmessages();
            closeModal();
        });
        const d = await r.json();
        hide('mGrp');
        selMbrs = [];
        grpGoStep0();
        document.getElementById('gname').value = '';
        if (d.success) {
            toast('✅ Groupe "' + name + '" créé !');
            setTimeout(() => location.reload(), 1200);
        } else {
            toast('❌ ' + (d.error || 'Erreur'));
        }
    } catch(e) {
        toast('❌ Erreur réseau');
    }
}

// ══════════════════════════
//  TRANSFERT
// ══════════════════════════
async function doTransfer(uid) {
    if (!cMid) { toast('⚠️ Clic droit sur un message d\'abord'); return; }
    try {
        const r = await fetch('api/transfer_message.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message_id: cMid, to_user_id: uid })
        });
        const d = await r.json();
        hide('mTrans'); cMid = null;
        if (d.success) toast('✅ Transféré !');
        else toast('❌ ' + (d.error || 'Erreur'));
    } catch(e) { toast('❌ Erreur réseau'); hide('mTrans'); }
}

// ══════════════════════════
//  CONTEXT MENU
// ══════════════════════════
function showCtx(e, mid) {
    e.preventDefault(); cMid = mid;
    const c = document.getElementById('ctx');
    c.style.left = e.pageX + 'px';
    c.style.top  = e.pageY + 'px';
    c.classList.add('show');
}
function closeCtx() { document.getElementById('ctx').classList.remove('show'); }
function ctxFwd()   { closeCtx(); show('mTrans'); }
async function ctxDel() {
    closeCtx(); if (!cMid) return;
    try {
        const r = await fetch('api/delete_message.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message_id: cMid })
        });
        const d = await r.json();
        if (d.success) {
            document.querySelector(`[data-id="${cMid}"]`)?.remove();
            toast('🗑️ Supprimé');
        }
    } catch(e) {}
    cMid = null;
}
document.addEventListener('click', closeCtx);

// ══════════════════════════
//  FICHIERS
// ══════════════════════════
function previewFile(inp) {
    if (!inp.files[0]) return;
    selFile = inp.files[0];
    document.getElementById('upname').textContent = selFile.name;
    document.getElementById('upbar').classList.add('show');
}
function cancelUpload() {
    selFile = null;
    document.getElementById('fileInput').value = '';
    document.getElementById('upbar').classList.remove('show');
}
function dlFile(id) { window.open('api/download_file.php?id=' + id, '_blank'); }

// ══════════════════════════
//  MODALS
// ══════════════════════════
function show(id) { document.getElementById(id).classList.add('show'); }
function hide(id) { document.getElementById(id).classList.remove('show'); }
document.querySelectorAll('.overlay').forEach(o => {
    o.addEventListener('click', e => { if (e.target === o) o.classList.remove('show'); });
});

// ══════════════════════════
//  UTILS
// ══════════════════════════

// ══════════════════════════════════════════
//  PANNEAU MEMBRES GROUPE
// ══════════════════════════════════════════
function onHeaderClick() {
    if (chatMode === 'group' && cCid) openGrpPanel(cCid);
}

async function openGrpPanel(cid) {
    const name = document.getElementById('hName').textContent;
    document.getElementById('gpAv').textContent   = name[0].toUpperCase();
    document.getElementById('gpName').textContent = name;
    document.getElementById('gpCount').textContent = '⏳ Chargement…';
    document.getElementById('gpMembers').innerHTML = '<div style="text-align:center;padding:20px;color:#8888aa;font-size:12px;">⏳</div>';
    document.getElementById('grpPanel').style.right  = '0';
    document.getElementById('grpOverlay').style.display = 'block';
    try {
        const r = await fetch('api/get_group_members.php?conv_id=' + cid);
        const d = await r.json();
        if (!d.success) { toast('❌ ' + (d.error||'Erreur')); return; }
        document.getElementById('gpCount').textContent = d.members.length + ' membre(s)';
        const box = document.getElementById('gpMembers');
        box.innerHTML = '';
        d.members.forEach(m => {
            const isMe = parseInt(m.id) === ME;
            const div = document.createElement('div');
            div.style.cssText = 'display:flex;align-items:center;gap:9px;padding:8px 6px;border-radius:9px;';
            div.innerHTML = `
                <div style="width:36px;height:36px;border-radius:50%;flex-shrink:0;background:linear-gradient(135deg,#00d4ff,#005c7a);display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;color:#fff;">${esc(m.username[0].toUpperCase())}</div>
                <div style="flex:1;min-width:0;">
                    <div style="font-size:13px;font-weight:500;color:#fff;">${esc(m.username)}${isMe?' <span style="color:#8888aa;font-size:10px">(vous)</span>':''}</div>
                    <div style="font-size:11px;color:#8888aa;">${esc(m.phone||m.email||'')}</div>
                </div>
                ${m.is_admin?'<span style="font-size:10px;background:rgba(0,212,255,.15);color:#00d4ff;padding:2px 7px;border-radius:5px;border:1px solid rgba(0,212,255,.3);">Admin</span>':''}
            `;
            box.appendChild(div);
        });
    } catch(e) { toast('❌ Erreur réseau'); }
}

function closeGrpPanel() {
    document.getElementById('grpPanel').style.right   = '-350px';
    document.getElementById('grpOverlay').style.display = 'none';
}

function handleKey(e)  { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMsg(); } }
function autoResize(el){ el.style.height = 'auto'; el.style.height = Math.min(el.scrollHeight, 90) + 'px'; }
function scrollBot()   { const b = document.getElementById('msgBox'); b.scrollTop = b.scrollHeight; }
function fmtT(dt)  { if (!dt) return ''; return new Date(dt).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }); }
function fmtSz(b)  { return b < 1024 ? b + 'B' : b < 1048576 ? (b/1024).toFixed(1) + 'KB' : (b/1048576).toFixed(1) + 'MB'; }
function fIcon(t)  { if (!t) return '📄'; if (t.includes('image')) return '🖼️'; if (t.includes('pdf')) return '📕'; if (t.includes('video')) return '🎬'; return '📄'; }
function esc(s)    { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
function toast(msg){ const t = document.getElementById('toast'); t.textContent = msg; t.classList.add('show'); setTimeout(() => t.classList.remove('show'), 3000); }
</script>

<!-- PANNEAU INFO GROUPE (glisse depuis la droite, style WhatsApp) -->
<div id="grpPanel" style="
    position:fixed; top:0; right:-350px; width:300px; height:100vh;
    background:#12122a; border-left:1px solid #2a2a4a;
    z-index:800; transition:right .28s ease;
    display:flex; flex-direction:column;
    box-shadow:-4px 0 24px rgba(0,0,0,.5);
">
    <div style="padding:12px 14px;border-bottom:1px solid #2a2a4a;background:#0a0a1a;display:flex;align-items:center;gap:10px;">
        <button onclick="closeGrpPanel()" style="background:none;border:none;color:#8888aa;font-size:18px;cursor:pointer;">✕</button>
        <span style="font-size:13px;font-weight:600;color:#fff;">Infos du groupe</span>
    </div>
    <div style="padding:22px 14px 16px;text-align:center;border-bottom:1px solid #2a2a4a;">
        <div id="gpAv" style="width:60px;height:60px;border-radius:14px;background:linear-gradient(135deg,#7c3aed,#4c1d95);display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:700;color:#fff;margin:0 auto 10px;">G</div>
        <div id="gpName" style="font-size:15px;font-weight:700;color:#fff;"></div>
        <div id="gpCount" style="font-size:11px;color:#8888aa;margin-top:4px;"></div>
    </div>
    <div style="padding:10px 14px 6px;font-size:10px;color:#555580;text-transform:uppercase;letter-spacing:.7px;font-weight:700;">Membres</div>
    <div id="gpMembers" style="flex:1;overflow-y:auto;padding:0 8px 16px;"></div>
</div>
<div id="grpOverlay" onclick="closeGrpPanel()" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:799;"></div>
</body>
</html>