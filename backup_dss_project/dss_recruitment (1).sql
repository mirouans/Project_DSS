-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3304
-- Généré le : dim. 19 oct. 2025 à 17:48
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'candidate') DEFAULT 'candidate',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE `applications` (
  `id_application` int(11) NOT NULL,
  `id_candidate` int(11) NOT NULL,
  `id_position` int(11) NOT NULL,
`applied_on` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `status` enum('submitted','in_review','shortlisted','rejected','hired') NOT NULL DEFAULT 'submitted',
  `total_score` decimal(8,5) DEFAULT NULL,
  `rank` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `applications`
--

INSERT INTO `applications` (`id_application`, `id_candidate`, `id_position`, `applied_on`, `status`, `total_score`, `rank`) VALUES
(1, 7, 1, '2025-10-19', 'submitted', 1.00000, 1),
(2, 1, 1, '2025-10-19', 'submitted', 0.65000, 4),
(3, 9, 1, '2025-10-19', 'submitted', 1.00000, 2),
(4, 8, 1, '2025-10-19', 'submitted', 0.10000, 9),
(5, 4, 1, '2025-10-19', 'submitted', 1.00000, 3),
(6, 6, 1, '2025-10-19', 'submitted', 0.55000, 5),
(7, 5, 1, '2025-10-19', 'submitted', 0.45000, 7),
(8, 2, 1, '2025-10-19', 'submitted', 0.45000, 8),
(9, 10, 1, '2025-10-19', 'submitted', 0.00000, 10),
(10, 3, 1, '2025-10-19', 'submitted', 0.55000, 6);

-- --------------------------------------------------------

--
-- Structure de la table `candidates`
--

CREATE TABLE `candidates` (
  `id_candidate` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `availability` enum('available','unavailable') DEFAULT NULL,
  `degree` enum('Bachelor','Master','PhD','Other') DEFAULT 'Other',
  `years_experience` decimal(4,1) DEFAULT 0.0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `candidates`
--

INSERT INTO `candidates` (`id_candidate`, `first_name`, `last_name`, `date_of_birth`, `email`, `phone`, `address`, `location`, `availability`, `degree`, `years_experience`, `created_at`) VALUES
(1, 'Amir', 'Ansar', NULL, 'amir@example.com', NULL, NULL, 'Khanchela', 'available', 'Master', 3.0, '2025-10-19 13:44:48'),
(2, 'Sara', 'Boukhelfa', NULL, 'sara@example.com', NULL, NULL, 'Blida', 'available', 'Bachelor', 5.0, '2025-10-19 13:44:48'),
(3, 'Yacine', 'Khelifi', NULL, 'yacine@example.com', NULL, NULL, 'Algiers', 'unavailable', 'PhD', 2.0, '2025-10-19 13:44:48'),
(4, 'Lina', 'Benali', NULL, 'lina@example.com', NULL, NULL, 'Setif', 'available', 'Master', 4.0, '2025-10-19 13:44:48'),
(5, 'Rami', 'Mansour', NULL, 'rami@example.com', NULL, NULL, 'Constantine', 'available', 'Bachelor', 6.0, '2025-10-19 13:44:48'),
(6, 'Nour', 'Belhadj', NULL, 'nour@example.com', NULL, NULL, 'Batna', 'unavailable', 'PhD', 1.0, '2025-10-19 13:44:48'),
(7, 'Ahmed', 'Bensalem', NULL, 'ahmed@example.com', NULL, NULL, 'Algiers', 'available', 'Master', 7.0, '2025-10-19 13:44:48'),
(8, 'Khaled', 'Saidi', NULL, 'khaled@example.com', NULL, NULL, 'Bouira', 'available', 'Bachelor', 2.0, '2025-10-19 13:44:48'),
(9, 'Imane', 'Cherif', NULL, 'imane@example.com', NULL, NULL, 'Tizi-Ouzou', 'available', 'Master', 5.0, '2025-10-19 13:44:48'),
(10, 'Walid', 'Zerrouki', NULL, 'walid@example.com', NULL, NULL, 'Algiers', 'unavailable', 'Bachelor', 3.0, '2025-10-19 13:44:48');

-- --------------------------------------------------------

--
-- Structure de la table `candidate_criterion_values`
--

CREATE TABLE `candidate_criterion_values` (
  `id_candidate` int(11) NOT NULL,
  `id_criterion` int(11) NOT NULL,
  `raw_value` varchar(255) NOT NULL,
  `raw_numeric` decimal(14,4) DEFAULT NULL,
  `normalized_value` decimal(6,0) DEFAULT NULL
) ;

--
-- Déchargement des données de la table `candidate_criterion_values`
--

INSERT INTO `candidate_criterion_values` (`id_candidate`, `id_criterion`, `raw_value`, `raw_numeric`, `normalized_value`) VALUES
(1, 1, '3 years', 3.0000, 0),
(1, 2, 'Master', 2.0000, 1),
(1, 3, '78/100', 78.0000, 1),
(1, 4, 'available', 1.0000, 1),
(1, 5, '10 km', 10.0000, 1),
(2, 1, '5 years', 5.0000, 1),
(2, 2, 'Bachelor', 1.0000, 0),
(2, 3, '70/100', 70.0000, 0),
(2, 4, 'available', 1.0000, 1),
(2, 5, '60 km', 60.0000, 0),
(3, 1, '2 years', 2.0000, 0),
(3, 2, 'PhD', 3.0000, 1),
(3, 3, '90/100', 90.0000, 1),
(3, 4, 'unavailable', 0.0000, 0),
(3, 5, '5 km', 5.0000, 1),
(4, 1, '4 years', 4.0000, 1),
(4, 2, 'Master', 2.0000, 1),
(4, 3, '82/100', 82.0000, 1),
(4, 4, 'available', 1.0000, 1),
(4, 5, '30 km', 30.0000, 1),
(5, 1, '6 years', 6.0000, 1),
(5, 2, 'Bachelor', 1.0000, 0),
(5, 3, '75/100', 75.0000, 0),
(5, 4, 'available', 1.0000, 1),
(5, 5, '50 km', 50.0000, 0),
(6, 1, '1 year', 1.0000, 0),
(6, 2, 'PhD', 3.0000, 1),
(6, 3, '88/100', 88.0000, 1),
(6, 4, 'unavailable', 0.0000, 0),
(6, 5, '15 km', 15.0000, 1),
(7, 1, '7 years', 7.0000, 1),
(7, 2, 'Master', 2.0000, 1),
(7, 3, '91/100', 91.0000, 1),
(7, 4, 'available', 1.0000, 1),
(7, 5, '8 km', 8.0000, 1),
(8, 1, '2 years', 2.0000, 0),
(8, 2, 'Bachelor', 1.0000, 0),
(8, 3, '65/100', 65.0000, 0),
(8, 4, 'available', 1.0000, 1),
(8, 5, '70 km', 70.0000, 0),
(9, 1, '5 years', 5.0000, 1),
(9, 2, 'Master', 2.0000, 1),
(9, 3, '80/100', 80.0000, 1),
(9, 4, 'available', 1.0000, 1),
(9, 5, '20 km', 20.0000, 1),
(10, 1, '3 years', 3.0000, 0),
(10, 2, 'Bachelor', 1.0000, 0),
(10, 3, '68/100', 68.0000, 0),
(10, 4, 'unavailable', 0.0000, 0),
(10, 5, '40 km', 40.0000, 0);

-- --------------------------------------------------------

--
-- Structure de la table `criteria`
--

CREATE TABLE `criteria` (
  `id_criterion` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('numeric','categorical','boolean') NOT NULL,
  `scale_min` decimal(14,4) DEFAULT 0.0000,
  `scale_max` decimal(14,4) DEFAULT 1.0000,
  `normalize_method` enum('minmax','zscore','none') NOT NULL DEFAULT 'minmax',
  `is_benefit` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `criteria`
--

INSERT INTO `criteria` (`id_criterion`, `name`, `type`, `scale_min`, `scale_max`, `normalize_method`, `is_benefit`) VALUES
(1, 'Experience', 'numeric', 0.0000, 20.0000, 'minmax', 1),
(2, 'Education', 'categorical', 0.0000, 3.0000, 'minmax', 1),
(3, 'TechSkills', 'numeric', 0.0000, 100.0000, 'minmax', 1),
(4, 'Availability', 'boolean', 0.0000, 1.0000, 'none', 1),
(5, 'Distance', 'numeric', 0.0000, 100.0000, 'minmax', 0);

-- --------------------------------------------------------

--
-- Structure de la table `positions`
--

CREATE TABLE `positions` (
  `id_position` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('open','closed','on_hold') NOT NULL DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `positions`
--

INSERT INTO `positions` (`id_position`, `title`, `department`, `location`, `description`, `status`, `created_at`) VALUES
(1, 'Full-Stack Developer', 'Engineering', 'Algiers', 'PHP/MySQL + JS stack', 'open', '2025-10-19 11:14:26');

-- --------------------------------------------------------

--
-- Structure de la table `position_criteria`
--

CREATE TABLE `position_criteria` (
  `id_position` int(11) NOT NULL,
  `id_criterion` int(11) NOT NULL,
  `weight` decimal(6,5) NOT NULL
) ;

--
-- Déchargement des données de la table `position_criteria`
--

INSERT INTO `position_criteria` (`id_position`, `id_criterion`, `weight`) VALUES
(1, 1, 0.35000),
(1, 2, 0.10000),
(1, 3, 0.40000),
(1, 4, 0.10000),
(1, 5, 0.05000);

-- --------------------------------------------------------

--
-- Doublure de structure pour la vue `v_minmax`
-- (Voir ci-dessous la vue réelle)
--
CREATE TABLE `v_minmax` (
`id_criterion` int(11)
,`min_value` decimal(14,4)
,`max_value` decimal(14,4)
);

-- --------------------------------------------------------

--
-- Structure de la vue `v_minmax`
--
DROP TABLE IF EXISTS `v_minmax`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_minmax`  AS SELECT `candidate_criterion_values`.`id_criterion` AS `id_criterion`, min(`candidate_criterion_values`.`raw_numeric`) AS `min_value`, max(`candidate_criterion_values`.`raw_numeric`) AS `max_value` FROM `candidate_criterion_values` GROUP BY `candidate_criterion_values`.`id_criterion` ;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id_application`),
  ADD UNIQUE KEY `uq_applicant_position` (`id_candidate`,`id_position`),
  ADD KEY `fk_app_position` (`id_position`);

--
-- Index pour la table `candidates`
--
ALTER TABLE `candidates`
  ADD PRIMARY KEY (`id_candidate`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `candidate_criterion_values`
--
ALTER TABLE `candidate_criterion_values`
  ADD PRIMARY KEY (`id_candidate`,`id_criterion`),
  ADD KEY `fk_ccv_criterion` (`id_criterion`);

--
-- Index pour la table `criteria`
--
ALTER TABLE `criteria`
  ADD PRIMARY KEY (`id_criterion`),
  ADD UNIQUE KEY `uq_criteria_name` (`name`);

--
-- Index pour la table `positions`
--
ALTER TABLE `positions`
  ADD PRIMARY KEY (`id_position`);

--
-- Index pour la table `position_criteria`
--
ALTER TABLE `position_criteria`
  ADD PRIMARY KEY (`id_position`,`id_criterion`),
  ADD KEY `fk_pc_criterion` (`id_criterion`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `applications`
--
ALTER TABLE `applications`
  MODIFY `id_application` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `candidates`
--
ALTER TABLE `candidates`
  MODIFY `id_candidate` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `criteria`
--
ALTER TABLE `criteria`
  MODIFY `id_criterion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `positions`
--
ALTER TABLE `positions`
  MODIFY `id_position` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `fk_app_candidate` FOREIGN KEY (`id_candidate`) REFERENCES `candidates` (`id_candidate`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_app_position` FOREIGN KEY (`id_position`) REFERENCES `positions` (`id_position`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `candidate_criterion_values`
--
ALTER TABLE `candidate_criterion_values`
  ADD CONSTRAINT `fk_ccv_candidate` FOREIGN KEY (`id_candidate`) REFERENCES `candidates` (`id_candidate`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ccv_criterion` FOREIGN KEY (`id_criterion`) REFERENCES `criteria` (`id_criterion`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `position_criteria`
--
ALTER TABLE `position_criteria`
  ADD CONSTRAINT `fk_pc_criterion` FOREIGN KEY (`id_criterion`) REFERENCES `criteria` (`id_criterion`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pc_position` FOREIGN KEY (`id_position`) REFERENCES `positions` (`id_position`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
