
-- ============================================================
-- DONNEES DE DEMONSTRATION : PAPETERIE
-- SGBD : SQLite
-- Fichier : seed.sql
-- Necessite schema.sql
-- ============================================================

PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- ============================================================
-- 1. ROLES
-- ============================================================

INSERT OR IGNORE INTO Role (id, libelle) VALUES
    (1, 'Visiteur'),
    (2, 'Utilisateur'),
    (3, 'Gestionnaire'),
    (4, 'Administrateur');


-- ============================================================
-- 2. UTILISATEURS
-- Mot de passe de démonstration : à remplacer en production.
-- Les hash doivent être générés avec password_hash() en PHP.
-- ============================================================

INSERT OR IGNORE INTO Users
(nom, prenom, email, password_hash, telephone, role_id, actif, email_verified_at)
VALUES
(
    'Rakoto',
    'Aina',
    'admin@papeterie.mg',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    '0341234567',
    4,
    1,
    '2026-12-01 09:00:00'
),
(
    'Rabe',
    'Soa',
    'gestionnaire@papeterie.mg',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    '0331234567',
    3,
    1,
    '2026-12-01 09:00:00'
),
(
    'Andria',
    'Tiana',
    'employe@papeterie.mg',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    '0321234567',
    2,
    1,
    '2026-12-01 09:00:00'
);

-- Utilisateur de démonstration non vérifié

INSERT OR IGNORE INTO Users
(
    id,
    nom,
    prenom,
    email,
    password_hash,
    telephone,
    role_id,
    actif,
    email_verified_at,
    pending_email
)
VALUES
(
    99,
    'Utilisateur',
    'Test',
    'nonverifie@example.com',
    '$2y$10$exempleHashNonUtiliseEnProd1234567890123456789012345',
    '0340000000',
    2,
    1,
    NULL,
    NULL
);


-- ============================================================
-- 3. TYPES DE CLIENTS
-- ============================================================

INSERT OR IGNORE INTO TypeClient (id, libelle) VALUES
    (1, 'Élèves'),
    (2, 'Universitaires'),
    (3, 'Entreprises'),
    (4, 'Particuliers');


-- ============================================================
-- 4. CLIENTS
-- ============================================================

INSERT OR IGNORE INTO Client
(nom, prenom, email, telephone, adresse, type_client_id)
VALUES
(
    'Randria',
    'Hery',
    'hery.randria@mail.mg',
    '0340011223',
    'Analakely, Antananarivo',
    2
),
(
    'Cabinet Horizon',
    NULL,
    'contact@horizon.mg',
    '0202244556',
    'Behoririka, Antananarivo',
    3
),
(
    'Rasoa',
    'Mialy',
    'mialy.rasoa@mail.mg',
    '0381122334',
    'Ambohijatovo, Antananarivo',
    1
);


-- ============================================================
-- 5. CATEGORIES DE PRODUITS
-- ============================================================

INSERT OR IGNORE INTO CategorieProduit
(id, libelle, description)
VALUES
(
    1,
    'Fournitures scolaires',
    'Cahiers, stylos, crayons, règles, gommes'
),
(
    2,
    'Papier & impression',
    'Ramettes A4/A3, chemises, registres'
),
(
    3,
    'Dessin & beaux-arts',
    'Carnets de croquis, feutres, peinture'
);


-- ============================================================
-- 6. PRODUITS
-- ============================================================

INSERT OR IGNORE INTO Produit
(reference, libelle, description, prix_unitaire, stock, categorie_id)
VALUES
(
    'PAP-001',
    'Cahier 200 pages grands carreaux',
    'Couverture cartonnée résistante',
    4500,
    120,
    1
),
(
    'PAP-002',
    'Ramette papier A4 80g (500 feuilles)',
    'Papier blanc multi-usage',
    28000,
    65,
    2
),
(
    'PAP-003',
    'Stylo bille bleu pointe moyenne',
    'Encre fluide séchage rapide',
    1200,
    300,
    1
),
(
    'PAP-004',
    'Carnet de dessin A4 120g',
    '70 feuilles grain fin',
    15000,
    40,
    3
);


-- ============================================================
-- 7. IMAGES DES PRODUITS
-- ============================================================

INSERT OR IGNORE INTO images_produit
(id, produit_id, chemin_image, est_principale, ordre, alt_texte)
VALUES
(
    1,
    1,
    '/uploads/produits/defaults/cahier-1.svg',
    1,
    1,
    'Cahier 200 pages vue face'
),
(
    2,
    1,
    '/uploads/produits/defaults/cahier-2.svg',
    0,
    2,
    'Cahier 200 pages grands carreaux intérieur'
),
(
    3,
    2,
    '/uploads/produits/defaults/ramette-a4.svg',
    1,
    1,
    'Ramette papier A4 80g'
),
(
    4,
    3,
    '/uploads/produits/defaults/stylo-bleu.svg',
    1,
    1,
    'Stylo bille bleu pointe moyenne'
),
(
    5,
    4,
    '/uploads/produits/defaults/carnet-dessin.svg',
    1,
    1,
    'Carnet de dessin A4 120g'
);


-- ============================================================
-- 8. COMMANDES
-- ============================================================

INSERT OR IGNORE INTO Commande
(numero_commande, client_id, user_id, statut, total_ttc)
VALUES
(
    'CMD-2026-0001',
    1,
    3,
    'VALIDEE',
    13500
),
(
    'CMD-2026-0002',
    2,
    2,
    'LIVREE',
    140000
);


-- ============================================================
-- 9. LIGNES DE COMMANDES
-- ============================================================

INSERT OR IGNORE INTO LigneCommande
(commande_id, produit_id, quantite, prix_unitaire, sous_total)
VALUES
(
    1,
    1,
    2,
    4500,
    9000
),
(
    1,
    3,
    3,
    1500,
    4500
),
(
    2,
    2,
    5,
    28000,
    140000
);


-- ============================================================
-- 10. JOURNAL DES ACTIONS
-- ============================================================

INSERT OR IGNORE INTO AuditLog
(id, user_id, action, target_type, target_id, details, ip_address, created_at)
VALUES
(
    1,
    NULL,
    'LOGIN_FAILED',
    'user',
    'nonverifie@example.com',
    '{"reason":"invalid_password"}',
    '127.0.0.1',
    '2026-12-10 14:10:00'
),
(
    2,
    1,
    'ROLE_CHANGE',
    'user',
    '2',
    '{"from":"user","to":"manager"}',
    '127.0.0.1',
    '2026-12-10 15:00:00'
),
(
    3,
    1,
    'SOFT_DELETE',
    'product',
    '12',
    '{"entity":"product"}',
    '127.0.0.1',
    '2026-12-11 08:30:00'
);


-- ============================================================
-- 11. HISTORIQUE DES STATUTS DES COMMANDES
-- ============================================================

INSERT OR IGNORE INTO order_status_history
(id, order_id, old_status, new_status, changed_by, created_at)
VALUES
(
    1,
    1,
    'EN_COURS',
    'VALIDEE',
    1,
    '2026-12-11 09:15:00'
);


-- ============================================================
-- FIN DES DONNEES DE DEMONSTRATION
-- ============================================================

COMMIT;

-- rm -rf papeterie.sqlite && sqlite3 papeterie.sqlite ".read schema.sql" ".read seed.sql"