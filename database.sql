-- =============================================
-- BASE DE DONNÉES MICROFINANCE (PROJET N°9)
-- =============================================

-- Supprimer les tables si elles existent (pour réinstallation)
DROP TABLE IF EXISTS logs_audit;
DROP TABLE IF EXISTS paiements;
DROP TABLE IF EXISTS relances;
DROP TABLE IF EXISTS classification_creances;
DROP TABLE IF EXISTS echeances;
DROP TABLE IF EXISTS prets;
DROP TABLE IF EXISTS clients;
DROP TABLE IF EXISTS utilisateurs;

-- =============================================
-- 1. TABLE DES UTILISATEURS (Authentification)
-- =============================================
CREATE TABLE utilisateurs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    role ENUM('admin', 'agent_credit', 'agent_recouvrement', 'client') DEFAULT 'client',
    statut ENUM('actif', 'inactif') DEFAULT 'actif',
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    derniere_connexion DATETIME,
    INDEX idx_email (email)
);

-- =============================================
-- 2. TABLE DES CLIENTS (KYC)
-- =============================================
CREATE TABLE clients (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    nom_complet VARCHAR(150) NOT NULL,
    date_naissance DATE,
    lieu_naissance VARCHAR(100),
    nationalite VARCHAR(50) DEFAULT 'Sénégalaise',
    sexe ENUM('M', 'F') DEFAULT 'M',
    profession VARCHAR(100),
    secteur_activite VARCHAR(100),
    adresse VARCHAR(255),
    telephone VARCHAR(20) NOT NULL,
    email VARCHAR(150),
    nin VARCHAR(50) UNIQUE,
    piece_identite ENUM('CNI', 'Passeport', 'Permis') DEFAULT 'CNI',
    numero_piece VARCHAR(50),
    revenu_mensuel DECIMAL(15,2) DEFAULT 0,
    garanties TEXT,
    statut ENUM('actif', 'inactif', 'blacklist') DEFAULT 'actif',
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
    INDEX idx_telephone (telephone),
    INDEX idx_nin (nin)
);

-- =============================================
-- 3. TABLE DES PRÊTS
-- =============================================
CREATE TABLE prets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    agent_id INT NULL,
    montant_demande DECIMAL(15,2) NOT NULL,
    montant_accorde DECIMAL(15,2) NULL,
    duree_mois INT NOT NULL,
    taux_interet_annuel DECIMAL(5,2) DEFAULT 18.00,
    finalite VARCHAR(200),
    type_amortissement ENUM('constant', 'degressif') DEFAULT 'constant',
    date_demande DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_octroi DATETIME NULL,
    date_premiere_echeance DATE,
    date_derniere_echeance DATE,
    statut ENUM('en_attente', 'approuve', 'rejete', 'actif', 'termine', 'impaye') DEFAULT 'en_attente',
    score_credit VARCHAR(2) NULL,
    probabilite_defaut DECIMAL(5,2) NULL,
    motif_rejet TEXT,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (agent_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
    INDEX idx_statut (statut),
    INDEX idx_client (client_id)
);

-- =============================================
-- 4. TABLE DES ÉCHÉANCES
-- =============================================
CREATE TABLE echeances (
    id INT PRIMARY KEY AUTO_INCREMENT,
    pret_id INT NOT NULL,
    numero_echeance INT NOT NULL,
    date_echeance DATE NOT NULL,
    montant_capital DECIMAL(15,2) NOT NULL,
    montant_interets DECIMAL(15,2) NOT NULL,
    montant_assurance DECIMAL(15,2) DEFAULT 0,
    montant_total DECIMAL(15,2) NOT NULL,
    capital_restant DECIMAL(15,2) NOT NULL,
    statut ENUM('a_payer', 'paye', 'impaye', 'partiel') DEFAULT 'a_payer',
    date_paiement DATE NULL,
    montant_paye DECIMAL(15,2) DEFAULT 0,
    retard_jours INT DEFAULT 0,
    FOREIGN KEY (pret_id) REFERENCES prets(id) ON DELETE CASCADE,
    INDEX idx_statut_echeance (statut),
    INDEX idx_date_echeance (date_echeance)
);

-- =============================================
-- 5. TABLE DES PAIEMENTS
-- =============================================
CREATE TABLE paiements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    echeance_id INT NOT NULL,
    client_id INT NOT NULL,
    montant DECIMAL(15,2) NOT NULL,
    date_paiement DATETIME DEFAULT CURRENT_TIMESTAMP,
    mode_paiement ENUM('Especes', 'Virement', 'MobileMoney', 'Cheque') DEFAULT 'Especes',
    reference VARCHAR(100),
    statut ENUM('valide', 'en_attente', 'rejete') DEFAULT 'valide',
    agent_id INT NULL,
    observations TEXT,
    FOREIGN KEY (echeance_id) REFERENCES echeances(id) ON DELETE CASCADE,
    FOREIGN KEY (client_id) REFERENCES clients(id),
    FOREIGN KEY (agent_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

-- =============================================
-- 6. TABLE DE CLASSIFICATION BCEAO
-- =============================================
CREATE TABLE classification_creances (
    id INT PRIMARY KEY AUTO_INCREMENT,
    pret_id INT NOT NULL,
    date_classification DATE NOT NULL,
    jours_retard INT NOT NULL,
    categorie ENUM('Sain', 'Retard_1_30', 'Retard_31_90', 'Retard_91_180', 'Douteux', 'Compromis') NOT NULL,
    taux_provision DECIMAL(5,2) NOT NULL,
    montant_provision DECIMAL(15,2) NOT NULL,
    FOREIGN KEY (pret_id) REFERENCES prets(id) ON DELETE CASCADE
);

-- =============================================
-- 7. TABLE DES RELANCES
-- =============================================
CREATE TABLE relances (
    id INT PRIMARY KEY AUTO_INCREMENT,
    pret_id INT NOT NULL,
    client_id INT NOT NULL,
    date_relance DATETIME DEFAULT CURRENT_TIMESTAMP,
    type_relance ENUM('SMS', 'Email', 'Appel', 'Courrier') NOT NULL,
    contenu TEXT,
    statut ENUM('envoye', 'recu', 'echec') DEFAULT 'envoye',
    agent_id INT NULL,
    prochaine_relance DATE,
    FOREIGN KEY (pret_id) REFERENCES prets(id) ON DELETE CASCADE,
    FOREIGN KEY (client_id) REFERENCES clients(id),
    FOREIGN KEY (agent_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

-- =============================================
-- 8. TABLE DES LOGS D'AUDIT
-- =============================================
CREATE TABLE logs_audit (
    id INT PRIMARY KEY AUTO_INCREMENT,
    utilisateur_id INT,
    action VARCHAR(100) NOT NULL,
    table_concernee VARCHAR(50),
    id_enregistrement INT,
    anciennes_valeurs TEXT,
    nouvelles_valeurs TEXT,
    ip_adresse VARCHAR(45),
    date_action DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

-- =============================================
-- DONNÉES DE DÉMONSTRATION
-- =============================================

-- Comptes utilisateurs (mot de passe: admin123)
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, telephone, role) VALUES
('Admin', 'Système', 'admin@microfinance.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '771234567', 'admin'),
('Aissatou', 'Diallo', 'aissatou@microfinance.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '772345678', 'agent_credit'),
('Mamadou', 'Sow', 'mamadou@microfinance.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '773456789', 'agent_recouvrement'),
('Fatou', 'Diop', 'fatou@client.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '774567890', 'client');

-- Clients
INSERT INTO clients (user_id, nom_complet, date_naissance, profession, adresse, telephone, email, nin, revenu_mensuel) VALUES
(4, 'Fatou Diop', '1990-05-15', 'Commerçante', 'Dakar Plateau, Rue 10', '774567890', 'fatou@client.com', '123456789', 850000),
(NULL, 'Oumar Ndiaye', '1985-08-22', 'Menuisier', 'Pikine, Cité Fadia', '775678901', 'oumar@email.com', '987654321', 600000),
(NULL, 'Aminata Touré', '1995-03-10', 'Coiffeuse', 'Guédiawaye', '776789012', 'aminata@email.com', '456789123', 450000),
(NULL, 'Ibrahima Fall', '1988-12-01', 'Chauffeur', 'Grand Yoff', '777890123', 'ibrahima@email.com', '789123456', 550000);

-- Prêts
INSERT INTO prets (client_id, agent_id, montant_demande, montant_accorde, duree_mois, taux_interet_annuel, finalite, type_amortissement, date_demande, date_octroi, date_premiere_echeance, date_derniere_echeance, statut, score_credit, probabilite_defaut) VALUES
(1, 2, 1000000, 950000, 12, 18, 'Achat de marchandises', 'constant', '2025-01-15', '2025-01-20', '2025-02-20', '2026-01-20', 'actif', 'B', 15),
(2, 2, 500000, 500000, 6, 18, 'Achat d''outillage', 'constant', '2025-02-01', '2025-02-05', '2025-03-05', '2025-08-05', 'actif', 'C', 25),
(3, 2, 300000, 300000, 3, 20, 'Équipement coiffure', 'constant', '2025-03-01', '2025-03-03', '2025-04-03', '2025-06-03', 'termine', 'A', 5),
(4, 2, 750000, 700000, 8, 18, 'Réparation véhicule', 'constant', '2025-04-01', '2025-04-10', '2025-05-10', '2025-12-10', 'impaye', 'D', 45);

-- Générer quelques échéances pour le prêt n°1
-- (Vous utiliserez un script PHP pour générer toutes les échéances automatiquement)
INSERT INTO echeances (pret_id, numero_echeance, date_echeance, montant_capital, montant_interets, montant_total, capital_restant, statut) VALUES
(1, 1, '2025-02-20', 79166.67, 14250.00, 93416.67, 870833.33, 'paye'),
(1, 2, '2025-03-20', 79166.67, 13062.50, 92229.17, 791666.66, 'paye'),
(1, 3, '2025-04-20', 79166.67, 11875.00, 91041.67, 712500.00, 'paye'),
(1, 4, '2025-05-20', 79166.67, 10687.50, 89854.17, 633333.33, 'a_payer');

-- Quelques paiements
INSERT INTO paiements (echeance_id, client_id, montant, date_paiement, mode_paiement, agent_id) VALUES
(1, 1, 93416.67, '2025-02-20 10:30:00', 'MobileMoney', 2),
(2, 1, 92229.17, '2025-03-20 11:45:00', 'Especes', 2),
(3, 1, 91041.67, '2025-04-20 09:15:00', 'MobileMoney', 2);

-- Quelques relances
INSERT INTO relances (pret_id, client_id, date_relance, type_relance, contenu, statut, agent_id) VALUES
(4, 4, '2025-05-11 08:30:00', 'SMS', 'Madame Diop, votre échéance du 10/05 est impayée. Merci de régulariser.', 'envoye', 3),
(4, 4, '2025-05-14 10:00:00', 'Appel', 'Appel téléphonique pour rappel de l''échéance impayée.', 'recu', 3);

-- Classification
INSERT INTO classification_creances (pret_id, date_classification, jours_retard, categorie, taux_provision, montant_provision) VALUES
(4, '2025-05-15', 5, 'Retard_1_30', 1.00, 7000.00);

-- Logs
INSERT INTO logs_audit (utilisateur_id, action, table_concernee, ip_adresse, date_action) VALUES
(1, 'Connexion', 'utilisateurs', '127.0.0.1', '2025-05-15 08:00:00'),
(2, 'Octroi prêt #1', 'prets', '127.0.0.1', '2025-01-20 09:30:00');

-- Afficher un résumé
SELECT '✅ Base de données créée avec succès !' as Message;
SELECT '📊 Tables créées :' as Info;
SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = 'microfinance_db';