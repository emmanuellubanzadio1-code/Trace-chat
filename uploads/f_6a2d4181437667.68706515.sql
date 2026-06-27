-- ============================================================
-- TRACECHAT V2 — Base de données complète
-- ============================================================

CREATE DATABASE IF NOT EXISTS tracechat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tracechat;

-- 1. Utilisateurs
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    phone VARCHAR(20) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') DEFAULT 'user',
    status ENUM('active', 'blocked') DEFAULT 'active',
    avatar VARCHAR(255) DEFAULT NULL,
    last_seen DATETIME DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 2. Conversations (privées ou groupes)
CREATE TABLE conversations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('private', 'group') DEFAULT 'private',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 3. Membres des conversations
CREATE TABLE conversation_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT NOT NULL,
    user_id INT NOT NULL,
    joined_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_member (conversation_id, user_id)
);

-- 4. Messages
CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT NOT NULL,
    content TEXT,
    original_sender_id INT NOT NULL,
    current_sender_id INT NOT NULL,
    recipient_id INT,
    message_hash VARCHAR(64),
    is_transferred TINYINT(1) DEFAULT 0,
    is_deleted TINYINT(1) DEFAULT 0,
    file_id INT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (original_sender_id) REFERENCES users(id),
    FOREIGN KEY (current_sender_id) REFERENCES users(id)
);

-- 5. Fichiers
CREATE TABLE files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filename_original VARCHAR(255) NOT NULL,
    filename_stored VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_hash VARCHAR(64) NOT NULL,
    file_type VARCHAR(50),
    file_size INT,
    original_uploader_id INT NOT NULL,
    current_owner_id INT NOT NULL,
    transfer_count INT DEFAULT 0,
    uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (original_uploader_id) REFERENCES users(id),
    FOREIGN KEY (current_owner_id) REFERENCES users(id)
);

-- 6. Historique des transferts
CREATE TABLE transfer_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    content_type ENUM('message', 'file') NOT NULL,
    content_id INT NOT NULL,
    from_user_id INT NOT NULL,
    to_user_id INT NOT NULL,
    transferred_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (from_user_id) REFERENCES users(id),
    FOREIGN KEY (to_user_id) REFERENCES users(id)
);

-- 7. Groupes
CREATE TABLE groups_chat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    creator_id INT NOT NULL,
    conversation_id INT NOT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (creator_id) REFERENCES users(id),
    FOREIGN KEY (conversation_id) REFERENCES conversations(id)
);

-- 8. Audit logs
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(255) NOT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Index pour les performances
CREATE INDEX idx_messages_conversation ON messages(conversation_id);
CREATE INDEX idx_messages_sender ON messages(original_sender_id);
CREATE INDEX idx_transfer_content ON transfer_history(content_type, content_id);
CREATE INDEX idx_members_conversation ON conversation_members(conversation_id);
CREATE INDEX idx_members_user ON conversation_members(user_id);

-- Admin par défaut (mot de passe: Admin@1234)
INSERT INTO users (username, phone, password_hash, role) VALUES
('Administrateur', '+0000000000', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
