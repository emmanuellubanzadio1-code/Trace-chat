-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : lun. 15 juin 2026 à 18:16
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `auth_system`
--

-- --------------------------------------------------------

--
-- Structure de la table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `conversations`
--

CREATE TABLE `conversations` (
  `id` int(11) NOT NULL,
  `type` enum('private','group') DEFAULT 'private',
  `name` varchar(100) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `conversations`
--

INSERT INTO `conversations` (`id`, `type`, `name`, `created_by`, `created_at`) VALUES
(4, 'private', NULL, 1, '2026-06-13 12:39:29'),
(6, 'private', NULL, 3, '2026-06-15 13:25:01'),
(8, 'group', 'Les Amis d\'Adodo', 1, '2026-06-15 16:26:32'),
(9, 'group', 'Les Amis de Rilord', 1, '2026-06-15 16:27:10'),
(10, 'private', NULL, 1, '2026-06-15 16:27:47'),
(11, 'private', NULL, 1, '2026-06-15 16:27:52');

-- --------------------------------------------------------

--
-- Structure de la table `conversation_members`
--

CREATE TABLE `conversation_members` (
  `id` int(11) NOT NULL,
  `conversation_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `joined_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `conversation_members`
--

INSERT INTO `conversation_members` (`id`, `conversation_id`, `user_id`, `joined_at`) VALUES
(1, 4, 1, '2026-06-13 12:39:29'),
(2, 4, 3, '2026-06-13 12:39:29'),
(5, 6, 3, '2026-06-15 13:25:01'),
(6, 6, 4, '2026-06-15 13:25:01'),
(11, 8, 1, '2026-06-15 16:26:32'),
(12, 8, 3, '2026-06-15 16:26:32'),
(13, 8, 4, '2026-06-15 16:26:32'),
(14, 8, 5, '2026-06-15 16:26:32'),
(15, 9, 1, '2026-06-15 16:27:10'),
(16, 9, 3, '2026-06-15 16:27:10'),
(17, 9, 4, '2026-06-15 16:27:10'),
(18, 9, 5, '2026-06-15 16:27:10'),
(19, 10, 1, '2026-06-15 16:27:47'),
(20, 10, 4, '2026-06-15 16:27:47'),
(21, 11, 1, '2026-06-15 16:27:52'),
(22, 11, 5, '2026-06-15 16:27:52');

-- --------------------------------------------------------

--
-- Structure de la table `files`
--

CREATE TABLE `files` (
  `id` int(11) NOT NULL,
  `filename_original` varchar(255) NOT NULL,
  `filename_stored` varchar(255) NOT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `file_size` int(11) DEFAULT NULL,
  `file_hash` varchar(64) DEFAULT NULL,
  `original_uploader_id` int(11) NOT NULL,
  `current_owner_id` int(11) NOT NULL,
  `transfer_count` int(11) DEFAULT 0,
  `uploaded_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `files`
--

INSERT INTO `files` (`id`, `filename_original`, `filename_stored`, `file_type`, `file_size`, `file_hash`, `original_uploader_id`, `current_owner_id`, `transfer_count`, `uploaded_at`) VALUES
(1, 'database.sql', 'f_6a2d4181437667.68706515.sql', 'text/plain', 4276, 'e5f2d876b1cc7ec54c486f40e283e7d8fc2d33e20ac4e96d086657bf9f662744', 1, 1, 0, '2026-06-13 12:39:45');

-- --------------------------------------------------------

--
-- Structure de la table `friends`
--

CREATE TABLE `friends` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `friend_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `friend_requests`
--

CREATE TABLE `friend_requests` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `status` enum('pending','accepted','declined') DEFAULT 'pending',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `friend_requests`
--

INSERT INTO `friend_requests` (`id`, `sender_id`, `receiver_id`, `status`, `created_at`) VALUES
(1, 3, 4, 'pending', '2026-06-15 13:25:59');

-- --------------------------------------------------------

--
-- Structure de la table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `conversation_id` int(11) NOT NULL,
  `content` text DEFAULT NULL,
  `original_sender_id` int(11) NOT NULL,
  `current_sender_id` int(11) NOT NULL,
  `is_transferred` tinyint(1) DEFAULT 0,
  `is_deleted` tinyint(1) DEFAULT 0,
  `is_read` tinyint(1) DEFAULT 0,
  `file_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `trace_code` varchar(50) DEFAULT NULL,
  `transfer_count` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `messages`
--

INSERT INTO `messages` (`id`, `conversation_id`, `content`, `original_sender_id`, `current_sender_id`, `is_transferred`, `is_deleted`, `is_read`, `file_id`, `created_at`, `trace_code`, `transfer_count`) VALUES
(1, 4, 'Bonjour', 1, 1, 0, 0, 0, NULL, '2026-06-15 13:19:06', NULL, 0),
(2, 4, 'Bonjour', 1, 1, 1, 0, 0, NULL, '2026-06-15 13:22:10', NULL, 0),
(3, 6, 'Bonjour', 1, 3, 1, 0, 0, NULL, '2026-06-15 13:25:01', NULL, 0),
(4, 6, 'Bonjour', 1, 3, 1, 0, 0, NULL, '2026-06-15 13:25:18', NULL, 0),
(5, 4, 'bg', 1, 1, 0, 1, 0, NULL, '2026-06-15 13:46:07', NULL, 0),
(6, 4, 'Mary', 1, 1, 0, 0, 0, NULL, '2026-06-15 16:05:12', NULL, 0),
(7, 9, 'Tonton Ben', 1, 1, 0, 0, 0, NULL, '2026-06-15 16:27:32', NULL, 0),
(8, 4, 'Tonton Ben', 1, 1, 1, 0, 0, NULL, '2026-06-15 16:27:41', NULL, 0),
(9, 10, 'Tonton Ben', 1, 1, 1, 0, 0, NULL, '2026-06-15 16:27:47', NULL, 0),
(10, 11, 'Tonton Ben', 1, 1, 1, 0, 0, NULL, '2026-06-15 16:27:52', NULL, 0);

-- --------------------------------------------------------

--
-- Structure de la table `transfer_history`
--

CREATE TABLE `transfer_history` (
  `id` int(11) NOT NULL,
  `content_type` enum('message','file') NOT NULL,
  `content_id` int(11) NOT NULL,
  `from_user_id` int(11) NOT NULL,
  `to_user_id` int(11) NOT NULL,
  `transferred_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `transfer_history`
--

INSERT INTO `transfer_history` (`id`, `content_type`, `content_id`, `from_user_id`, `to_user_id`, `transferred_at`) VALUES
(1, 'message', 2, 1, 3, '2026-06-15 13:22:10'),
(2, 'message', 3, 3, 4, '2026-06-15 13:25:01'),
(3, 'message', 4, 3, 4, '2026-06-15 13:25:18'),
(4, 'message', 8, 1, 3, '2026-06-15 16:27:41'),
(5, 'message', 9, 1, 4, '2026-06-15 16:27:47'),
(6, 'message', 10, 1, 5, '2026-06-15 16:27:52');

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `phone` varchar(20) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `status` enum('active','blocked') DEFAULT 'active',
  `last_seen` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `created_at`, `phone`, `avatar`, `status`, `last_seen`) VALUES
(1, 'Manu', 'emmanuellubanzadio1@gmail.com', '$2y$10$I3//D8xJC5gazI5Lgj8c7O8DLlyoKKUwy0PoiLUhu8BKrNPETAuqC', '2026-06-06 00:07:54', NULL, NULL, 'active', '2026-06-15 16:04:11'),
(3, 'Benjamin', 'benjamin@gamil.com', '$2y$10$2x2KgOcZrVLBMXrKCeA96OTBeFBbPh0Hf7rgCeB1R6uLrg0Yi1R.e', '2026-06-06 06:47:11', '0811767856', NULL, 'active', '2026-06-15 13:20:50'),
(4, 'Meda', 'meda@gmail.com', '$2y$10$ZIKwI40qft3Mby9IeGEBY.6c/N0bFeuR3NFDmPQdlXtjv5.fH7xye', '2026-06-15 12:24:23', '0982820528', NULL, 'active', '2026-06-15 13:24:23'),
(5, 'Rilord', 'rilord@gmail.com', '$2y$10$0Ojb6co5Dii8G.PYLySU2evWd5ytvZrW13opsKLLKjk0UyHkACvWG', '2026-06-15 12:27:46', '0971025902', NULL, 'active', '2026-06-15 13:27:46');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Index pour la table `conversations`
--
ALTER TABLE `conversations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Index pour la table `conversation_members`
--
ALTER TABLE `conversation_members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_member` (`conversation_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Index pour la table `files`
--
ALTER TABLE `files`
  ADD PRIMARY KEY (`id`),
  ADD KEY `original_uploader_id` (`original_uploader_id`),
  ADD KEY `current_owner_id` (`current_owner_id`);

--
-- Index pour la table `friends`
--
ALTER TABLE `friends`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_friendship` (`user_id`,`friend_id`),
  ADD KEY `friend_id` (`friend_id`);

--
-- Index pour la table `friend_requests`
--
ALTER TABLE `friend_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_request` (`sender_id`,`receiver_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Index pour la table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `conversation_id` (`conversation_id`),
  ADD KEY `original_sender_id` (`original_sender_id`),
  ADD KEY `current_sender_id` (`current_sender_id`);

--
-- Index pour la table `transfer_history`
--
ALTER TABLE `transfer_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `from_user_id` (`from_user_id`),
  ADD KEY `to_user_id` (`to_user_id`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `phone` (`phone`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `conversations`
--
ALTER TABLE `conversations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `conversation_members`
--
ALTER TABLE `conversation_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT pour la table `files`
--
ALTER TABLE `files`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `friends`
--
ALTER TABLE `friends`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `friend_requests`
--
ALTER TABLE `friend_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `transfer_history`
--
ALTER TABLE `transfer_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `conversations`
--
ALTER TABLE `conversations`
  ADD CONSTRAINT `conversations_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Contraintes pour la table `conversation_members`
--
ALTER TABLE `conversation_members`
  ADD CONSTRAINT `conversation_members_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `conversation_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `files`
--
ALTER TABLE `files`
  ADD CONSTRAINT `files_ibfk_1` FOREIGN KEY (`original_uploader_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `files_ibfk_2` FOREIGN KEY (`current_owner_id`) REFERENCES `users` (`id`);

--
-- Contraintes pour la table `friends`
--
ALTER TABLE `friends`
  ADD CONSTRAINT `friends_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `friends_ibfk_2` FOREIGN KEY (`friend_id`) REFERENCES `users` (`id`);

--
-- Contraintes pour la table `friend_requests`
--
ALTER TABLE `friend_requests`
  ADD CONSTRAINT `friend_requests_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `friend_requests_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`);

--
-- Contraintes pour la table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`original_sender_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `messages_ibfk_3` FOREIGN KEY (`current_sender_id`) REFERENCES `users` (`id`);

--
-- Contraintes pour la table `transfer_history`
--
ALTER TABLE `transfer_history`
  ADD CONSTRAINT `transfer_history_ibfk_1` FOREIGN KEY (`from_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `transfer_history_ibfk_2` FOREIGN KEY (`to_user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
