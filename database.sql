-- ============================================================
--  BASE DE DONNÉES : Gestion Station-Service
--  Université EMIT - Projet ABD
-- ============================================================

CREATE DATABASE IF NOT EXISTS station_service CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE station_service;

-- ============================================================
-- TABLE : FOURNISSEUR
-- ============================================================
CREATE TABLE IF NOT EXISTS fournisseur (
    Idfournisseur    INT AUTO_INCREMENT PRIMARY KEY,
    Nomfournisseur   VARCHAR(100) NOT NULL,
    Ville            VARCHAR(100),
    Pays             VARCHAR(100),
    NumPhone         VARCHAR(20),
    Email            VARCHAR(100),
    Capacitelivraison DECIMAL(10,2) DEFAULT 0,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE : CARBURANT
-- ============================================================
CREATE TABLE IF NOT EXISTS carburant (
    Idcarburant    INT AUTO_INCREMENT PRIMARY KEY,
    Type           VARCHAR(50) NOT NULL,
    Prixunitaire   DECIMAL(10,2) NOT NULL,
    Quantite       DECIMAL(10,2) DEFAULT 0,
    Stock          DECIMAL(10,2) DEFAULT 0,
    Idfournisseur  INT,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (Idfournisseur) REFERENCES fournisseur(Idfournisseur) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- TABLE : POMPISTE
-- ============================================================
CREATE TABLE IF NOT EXISTS pompiste (
    Idpompiste   INT AUTO_INCREMENT PRIMARY KEY,
    Nom          VARCHAR(100) NOT NULL,
    Prenom       VARCHAR(100) NOT NULL,
    CIN          VARCHAR(20) UNIQUE,
    Contact      VARCHAR(20),
    Dateembauche DATE,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE : CLIENT
-- ============================================================
CREATE TABLE IF NOT EXISTS client (
    Idclient    INT AUTO_INCREMENT PRIMARY KEY,
    Nomclient   VARCHAR(100) NOT NULL,
    Prenomclient VARCHAR(100),
    Contact     VARCHAR(20),
    Sexe        ENUM('M','F') DEFAULT 'M',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE : VENTE
-- ============================================================
CREATE TABLE IF NOT EXISTS vente (
    Idvente       INT AUTO_INCREMENT PRIMARY KEY,
    Idcarburant   INT NOT NULL,
    Idpompiste    INT NOT NULL,
    Idclient      INT NOT NULL,
    Quantitevente DECIMAL(10,2) NOT NULL,
    DateHeure     DATETIME DEFAULT CURRENT_TIMESTAMP,
    Montant       DECIMAL(10,2) GENERATED ALWAYS AS (Quantitevente * (SELECT Prixunitaire FROM carburant WHERE Idcarburant = vente.Idcarburant)) VIRTUAL,
    FOREIGN KEY (Idcarburant) REFERENCES carburant(Idcarburant),
    FOREIGN KEY (Idpompiste)  REFERENCES pompiste(Idpompiste),
    FOREIGN KEY (Idclient)    REFERENCES client(Idclient)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE : UTILISATEUR (Login)
-- ============================================================
CREATE TABLE IF NOT EXISTS utilisateur (
    Idutilisateur INT AUTO_INCREMENT PRIMARY KEY,
    Username      VARCHAR(50) UNIQUE NOT NULL,
    Password      VARCHAR(255) NOT NULL,
    Role          ENUM('admin','pompiste') DEFAULT 'admin',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- DONNÉES DE TEST
-- ============================================================

-- Utilisateur admin (mot de passe : admin123)
INSERT INTO utilisateur (Username, Password, Role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Fournisseurs
INSERT INTO fournisseur (Nomfournisseur, Ville, Pays, NumPhone, Email, Capacitelivraison) VALUES
('Total Madagascar',  'Antananarivo', 'Madagascar', '+261 20 22 123 45', 'total@mg.com',  50000),
('Jovenna',           'Fianarantsoa',  'Madagascar', '+261 20 75 456 78', 'jovenna@mg.com', 40000),
('Galana',            'Toamasina',     'Madagascar', '+261 20 53 789 01', 'galana@mg.com',  35000);

-- Carburants
INSERT INTO carburant (Type, Prixunitaire, Quantite, Stock, Idfournisseur) VALUES
('Super Sans Plomb 95', 4800,  10000, 8500, 1),
('Gasoil',              4200,  15000, 12000, 2),
('Essence',             4600,  8000,  6500,  1),
('Pétrole',             3800,  5000,  4200,  3),
('GPL',                 2500,  3000,  2800,  3);

-- Pompistes
INSERT INTO pompiste (Nom, Prenom, CIN, Contact, Dateembauche) VALUES
('RAKOTO',    'Jean',      '101 234 567 890', '+261 34 00 111 22', '2022-01-15'),
('RABE',      'Marie',     '201 345 678 901', '+261 33 00 222 33', '2021-06-01'),
('RASOA',     'Paul',      '301 456 789 012', '+261 32 00 333 44', '2023-03-10'),
('RANDRIA',   'Sophie',    '401 567 890 123', '+261 34 00 444 55', '2020-09-20');

-- Clients
INSERT INTO client (Nomclient, Prenomclient, Contact, Sexe) VALUES
('ANDRIANTSOA', 'Hery',     '+261 34 111 222', 'M'),
('RAZAFY',      'Lalao',    '+261 33 222 333', 'F'),
('RAMAROSON',   'Tiana',    '+261 32 333 444', 'M'),
('RAKOTONDRABE','Noro',     '+261 34 444 555', 'F'),
('ANDRIAMIALY', 'Fidy',     '+261 33 555 666', 'M');

-- Ventes (données historiques sur 3 mois)
INSERT INTO vente (Idcarburant, Idpompiste, Idclient, Quantitevente, DateHeure) VALUES
(1, 1, 1,  30.5,  '2025-03-01 08:30:00'),
(2, 2, 2,  50.0,  '2025-03-02 10:15:00'),
(1, 1, 3,  20.0,  '2025-03-05 09:00:00'),
(3, 3, 4,  40.0,  '2025-03-08 14:30:00'),
(2, 4, 5,  60.0,  '2025-03-10 11:00:00'),
(1, 1, 1,  25.0,  '2025-03-15 08:00:00'),
(4, 2, 2,  35.0,  '2025-03-18 13:45:00'),
(5, 3, 3,  15.0,  '2025-03-20 16:00:00'),
(2, 4, 4,  80.0,  '2025-03-25 09:30:00'),
(1, 1, 5,  45.0,  '2025-04-01 08:00:00'),
(2, 2, 1,  55.0,  '2025-04-03 10:00:00'),
(3, 3, 2,  30.0,  '2025-04-05 12:00:00'),
(1, 4, 3,  60.0,  '2025-04-08 15:00:00'),
(4, 1, 4,  20.0,  '2025-04-10 08:30:00'),
(2, 2, 5,  90.0,  '2025-04-12 11:30:00'),
(5, 3, 1,  10.0,  '2025-04-15 14:00:00'),
(1, 4, 2,  35.0,  '2025-04-18 09:00:00'),
(2, 1, 3,  70.0,  '2025-04-20 10:30:00'),
(3, 2, 4,  25.0,  '2025-04-22 13:00:00'),
(1, 3, 5,  50.0,  '2025-04-25 16:30:00'),
(2, 4, 1,  85.0,  '2025-05-01 08:00:00'),
(1, 1, 2,  40.0,  '2025-05-02 10:00:00'),
(3, 2, 3,  45.0,  '2025-05-03 12:00:00'),
(4, 3, 4,  30.0,  '2025-05-04 14:00:00'),
(2, 4, 5, 100.0,  '2025-05-05 09:00:00'),
(5, 1, 1,  20.0,  '2025-05-06 11:00:00'),
(1, 2, 2,  55.0,  '2025-05-07 13:00:00'),
(2, 3, 3,  65.0,  '2025-05-08 15:00:00');
