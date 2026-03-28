SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

CREATE DATABASE IF NOT EXISTS lomami_tourisme CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lomami_tourisme;

-- =============================================
-- CATEGORIES
-- =============================================
CREATE TABLE IF NOT EXISTS categories (
    id    INT AUTO_INCREMENT PRIMARY KEY,
    nom   VARCHAR(100) NOT NULL UNIQUE,
    icone VARCHAR(50)  DEFAULT '',
    ordre INT          DEFAULT 0
);

TRUNCATE TABLE categories;

INSERT INTO categories (nom, icone, ordre) VALUES
('Ville',            '🏙️', 1),
('Culture',          '🎭', 2),
('Vie quotidienne',  '🌍', 3),
('Nature et Forêts', '🌿', 4),
('Gastronomie',      '🍽️', 5),
('Artisanat',        '🎨', 6),
('Événements',       '🎉', 7);

-- =============================================
-- UTILISATEURS
-- =============================================
CREATE TABLE IF NOT EXISTS utilisateurs (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    nom              VARCHAR(100) NOT NULL,
    email            VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe     VARCHAR(255) NOT NULL,
    role             ENUM('user','admin') DEFAULT 'user',
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- CONTENUS (lieux touristiques)
-- =============================================
CREATE TABLE IF NOT EXISTS contenus (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    titre             VARCHAR(200) NOT NULL,
    description       TEXT         NOT NULL,
    categorie_id      INT          NOT NULL,
    image             VARCHAR(255) DEFAULT '',
    acces             VARCHAR(255) DEFAULT '',
    meilleure_periode VARCHAR(100) DEFAULT '',
    prix              VARCHAR(100) DEFAULT '',
    latitude          DECIMAL(10,7) DEFAULT NULL,
    longitude         DECIMAL(10,7) DEFAULT NULL,
    vues              INT           DEFAULT 0,
    date_ajout        DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE RESTRICT
);

-- =============================================
-- GALERIE PHOTOS
-- =============================================
CREATE TABLE IF NOT EXISTS galerie (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    contenu_id  INT          NOT NULL,
    image       VARCHAR(255) NOT NULL,
    FOREIGN KEY (contenu_id) REFERENCES contenus(id) ON DELETE CASCADE
);

-- =============================================
-- COMMENTAIRES
-- =============================================
CREATE TABLE IF NOT EXISTS commentaires (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id   INT  NOT NULL,
    contenu_id       INT  NOT NULL,
    message          TEXT NOT NULL,
    approuve         TINYINT(1) DEFAULT 0,
    date_commentaire DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (contenu_id)     REFERENCES contenus(id)     ON DELETE CASCADE
);

-- =============================================
-- NOTES
-- =============================================
CREATE TABLE IF NOT EXISTS notes (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT    NOT NULL,
    contenu_id     INT    NOT NULL,
    note           TINYINT NOT NULL CHECK (note BETWEEN 1 AND 5),
    UNIQUE KEY unique_note (utilisateur_id, contenu_id),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (contenu_id)     REFERENCES contenus(id)     ON DELETE CASCADE
);

-- =============================================
-- FAVORIS
-- =============================================
CREATE TABLE IF NOT EXISTS favoris (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    contenu_id     INT NOT NULL,
    UNIQUE KEY unique_favori (utilisateur_id, contenu_id),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (contenu_id)     REFERENCES contenus(id)     ON DELETE CASCADE
);

-- =============================================
-- ITINÉRAIRES
-- =============================================
CREATE TABLE IF NOT EXISTS itineraires (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    contenu_id     INT NOT NULL,
    ordre          INT DEFAULT 0,
    UNIQUE KEY unique_itin (utilisateur_id, contenu_id),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (contenu_id)     REFERENCES contenus(id)     ON DELETE CASCADE
);

-- =============================================
-- QUESTIONS / RÉPONSES
-- =============================================
CREATE TABLE IF NOT EXISTS questions (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT  NOT NULL,
    contenu_id     INT  NOT NULL,
    question       TEXT NOT NULL,
    reponse        TEXT DEFAULT NULL,
    date_question  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (contenu_id)     REFERENCES contenus(id)     ON DELETE CASCADE
);

-- =============================================
-- MESSAGES DE CONTACT
-- =============================================
CREATE TABLE IF NOT EXISTS messages_contact (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nom        VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL,
    sujet      VARCHAR(200) NOT NULL,
    contenu    TEXT         NOT NULL,
    lu         TINYINT(1) DEFAULT 0,
    date_envoi DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- TOKENS RÉINITIALISATION MOT DE PASSE
-- =============================================
CREATE TABLE IF NOT EXISTS reset_tokens (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT          NOT NULL UNIQUE,
    token          VARCHAR(64)  NOT NULL,
    expiry         DATETIME     NOT NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- =============================================
-- COMPTE ADMIN PAR DÉFAUT
-- Mot de passe : Admin1234! (à changer immédiatement)
-- =============================================
INSERT IGNORE INTO utilisateurs (nom, email, mot_de_passe, role)
VALUES (
    'Administrateur',
    'admin@lomami-tourisme.cd',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: password (CHANGER!)
    'admin'
);
