
-- ============================================================
-- BASE DE DONNEES : PAPETERIE
-- SGBD : SQLite
-- Fichier : schema.sql
-- ============================================================

PRAGMA foreign_keys = ON;

-- ============================================================
-- 1. ROLES
-- ============================================================

CREATE TABLE IF NOT EXISTS Role (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE
        CHECK (length(trim(libelle)) >= 2)
);

-- ============================================================
-- 2. UTILISATEURS
-- ============================================================

CREATE TABLE IF NOT EXISTS Users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    nom TEXT NOT NULL
        CHECK (length(trim(nom)) >= 2),

    prenom TEXT NOT NULL
        CHECK (length(trim(prenom)) >= 2),

    email TEXT NOT NULL UNIQUE,

    password_hash TEXT NOT NULL,

    telephone TEXT NOT NULL
        CHECK (length(telephone) BETWEEN 8 AND 15),

    role_id INTEGER NOT NULL DEFAULT 2,

    actif INTEGER NOT NULL DEFAULT 1
        CHECK (actif IN (0, 1)),

    email_verified_at TEXT DEFAULT NULL,

    pending_email TEXT DEFAULT NULL,

    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (role_id)
        REFERENCES Role(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- ============================================================
-- 3. TYPES DE CLIENTS
-- ============================================================

CREATE TABLE IF NOT EXISTS TypeClient (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    libelle TEXT NOT NULL UNIQUE
        CHECK (length(trim(libelle)) >= 2)
);

-- ============================================================
-- 4. CLIENTS
-- ============================================================

CREATE TABLE IF NOT EXISTS Client (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    nom TEXT NOT NULL
        CHECK (length(trim(nom)) >= 2),

    prenom TEXT,

    email TEXT UNIQUE,

    telephone TEXT
        CHECK (
            telephone IS NULL
            OR length(telephone) BETWEEN 8 AND 15
        ),

    adresse TEXT,

    type_client_id INTEGER NOT NULL,

    deleted_at TEXT DEFAULT NULL,

    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (type_client_id)
        REFERENCES TypeClient(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- ============================================================
-- 5. CATEGORIES DE PRODUITS
-- ============================================================

CREATE TABLE IF NOT EXISTS CategorieProduit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    libelle TEXT NOT NULL UNIQUE
        CHECK (length(trim(libelle)) >= 2),

    description TEXT
);

-- ============================================================
-- 6. PRODUITS
-- ============================================================

CREATE TABLE IF NOT EXISTS Produit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    reference TEXT NOT NULL UNIQUE,

    libelle TEXT NOT NULL
        CHECK (length(trim(libelle)) >= 2),

    description TEXT,

    prix_unitaire REAL NOT NULL
        CHECK (prix_unitaire >= 0),

    stock INTEGER NOT NULL DEFAULT 0
        CHECK (stock >= 0),

    categorie_id INTEGER NOT NULL,

    deleted_at TEXT DEFAULT NULL,

    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (categorie_id)
        REFERENCES CategorieProduit(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- ============================================================
-- 7. HISTORIQUE DES PRIX
-- ============================================================

CREATE TABLE IF NOT EXISTS HistoriqueProduit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    produit_id INTEGER NOT NULL,

    ancien_prix REAL NOT NULL
        CHECK (ancien_prix >= 0),

    nouveau_prix REAL NOT NULL
        CHECK (nouveau_prix >= 0),

    date_changement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    modifie_par_user_id INTEGER,

    FOREIGN KEY (produit_id)
        REFERENCES Produit(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    FOREIGN KEY (modifie_par_user_id)
        REFERENCES Users(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
);

-- ============================================================
-- 8. COMMANDES
-- ============================================================

CREATE TABLE IF NOT EXISTS Commande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    numero_commande TEXT NOT NULL UNIQUE,

    client_id INTEGER NOT NULL,

    user_id INTEGER,

    statut TEXT NOT NULL DEFAULT 'EN_COURS'
        CHECK (
            statut IN (
                'EN_COURS',
                'VALIDEE',
                'LIVREE',
                'ANNULEE'
            )
        ),

    total_ttc REAL NOT NULL DEFAULT 0
        CHECK (total_ttc >= 0),

    date_commande TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    deleted_at TEXT DEFAULT NULL,

    FOREIGN KEY (client_id)
        REFERENCES Client(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    FOREIGN KEY (user_id)
        REFERENCES Users(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
);

-- ============================================================
-- 9. LIGNES DE COMMANDES
-- ============================================================

CREATE TABLE IF NOT EXISTS LigneCommande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    commande_id INTEGER NOT NULL,

    produit_id INTEGER NOT NULL,

    quantite INTEGER NOT NULL
        CHECK (quantite > 0),

    prix_unitaire REAL NOT NULL
        CHECK (prix_unitaire >= 0),

    sous_total REAL NOT NULL
        CHECK (
            sous_total >= 0
            AND abs(sous_total - (quantite * prix_unitaire)) < 0.000001
        ),

    FOREIGN KEY (commande_id)
        REFERENCES Commande(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    FOREIGN KEY (produit_id)
        REFERENCES Produit(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    UNIQUE (commande_id, produit_id)
);

-- ============================================================
-- 10. JETONS UTILISATEURS
-- Réinitialisation du mot de passe et vérification email
-- ============================================================

CREATE TABLE IF NOT EXISTS user_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    user_id INTEGER NOT NULL,

    token_hash TEXT NOT NULL UNIQUE,

    type TEXT NOT NULL
        CHECK (
            type IN (
                'reset_password',
                'verify_email'
            )
        ),

    expires_at TEXT NOT NULL,

    used_at TEXT DEFAULT NULL,

    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES Users(id)
        ON DELETE CASCADE
);

-- ============================================================
-- 11. JOURNAL DES ACTIONS (AUDIT LOG)
-- ============================================================

CREATE TABLE IF NOT EXISTS AuditLog (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    user_id INTEGER DEFAULT NULL,

    action TEXT NOT NULL,

    target_type TEXT DEFAULT NULL,

    target_id TEXT DEFAULT NULL,

    details TEXT DEFAULT NULL,

    ip_address TEXT DEFAULT NULL,

    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id)
        REFERENCES Users(id)
        ON DELETE SET NULL
);

-- ============================================================
-- 12. HISTORIQUE DES STATUTS DE COMMANDES
-- ============================================================

CREATE TABLE IF NOT EXISTS order_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    order_id INTEGER NOT NULL,

    old_status TEXT NOT NULL
        CHECK (
            old_status IN (
                'EN_COURS',
                'VALIDEE',
                'LIVREE',
                'ANNULEE'
            )
        ),

    new_status TEXT NOT NULL
        CHECK (
            new_status IN (
                'EN_COURS',
                'VALIDEE',
                'LIVREE',
                'ANNULEE'
            )
        ),

    changed_by INTEGER NOT NULL,

    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (order_id)
        REFERENCES Commande(id)
        ON DELETE CASCADE,

    FOREIGN KEY (changed_by)
        REFERENCES Users(id)
        ON DELETE RESTRICT
);

-- ============================================================
-- 13. IMAGES DES PRODUITS
-- ============================================================

CREATE TABLE IF NOT EXISTS images_produit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    produit_id INTEGER NOT NULL,

    chemin_image TEXT NOT NULL,

    est_principale INTEGER NOT NULL DEFAULT 0
        CHECK (est_principale IN (0, 1)),

    ordre INTEGER NOT NULL DEFAULT 1
        CHECK (ordre >= 1),

    alt_texte TEXT DEFAULT NULL,

    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (produit_id)
        REFERENCES Produit(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

-- ============================================================
-- 14. INDEX
-- ============================================================

-- Utilisateurs
CREATE INDEX IF NOT EXISTS idx_users_role
ON Users(role_id);

CREATE INDEX IF NOT EXISTS idx_users_actif
ON Users(actif);

-- Clients
CREATE INDEX IF NOT EXISTS idx_client_nom
ON Client(nom);

CREATE INDEX IF NOT EXISTS idx_client_type
ON Client(type_client_id);

-- Produits
CREATE INDEX IF NOT EXISTS idx_produit_categorie
ON Produit(categorie_id);

CREATE INDEX IF NOT EXISTS idx_produit_libelle
ON Produit(libelle);

-- Commandes
CREATE INDEX IF NOT EXISTS idx_commande_client
ON Commande(client_id);

CREATE INDEX IF NOT EXISTS idx_commande_user
ON Commande(user_id);

CREATE INDEX IF NOT EXISTS idx_commande_date
ON Commande(date_commande);

CREATE INDEX IF NOT EXISTS idx_commande_statut
ON Commande(statut);

-- Lignes de commandes
CREATE INDEX IF NOT EXISTS idx_ligne_commande
ON LigneCommande(commande_id);

CREATE INDEX IF NOT EXISTS idx_ligne_produit
ON LigneCommande(produit_id);

-- Jetons
CREATE INDEX IF NOT EXISTS idx_user_tokens_lookup
ON user_tokens(token_hash, type, used_at, expires_at);

CREATE INDEX IF NOT EXISTS idx_user_tokens_rate_limit
ON user_tokens(user_id, type, created_at);

-- Audit
CREATE INDEX IF NOT EXISTS idx_audit_log_filters
ON AuditLog(action, user_id, created_at);

-- Historique commandes
CREATE INDEX IF NOT EXISTS idx_order_status_history_order
ON order_status_history(order_id, created_at);

-- Images
CREATE INDEX IF NOT EXISTS idx_images_produit_pid
ON images_produit(produit_id);

-- Une seule image principale par produit
CREATE UNIQUE INDEX IF NOT EXISTS idx_image_principale_unique
ON images_produit(produit_id)
WHERE est_principale = 1;

-- Historique des prix
CREATE INDEX IF NOT EXISTS idx_historique_produit
ON HistoriqueProduit(produit_id, date_changement);

-- ============================================================
-- FIN DU SCHEMA
-- ============================================================```