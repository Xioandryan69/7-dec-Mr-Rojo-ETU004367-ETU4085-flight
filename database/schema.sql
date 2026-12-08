PRAGMA foreign_keys = ON;

-- 1. Rôles applicatifs
CREATE TABLE IF NOT EXISTS Role (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE CHECK (length(trim(libelle)) >= 2)
);

-- 2. Utilisateurs de l'application (employés, gestionnaires, admins)
CREATE TABLE IF NOT EXISTS Users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL CHECK (length(trim(nom)) >= 2),
    prenom TEXT NOT NULL CHECK (length(trim(prenom)) >= 2),
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    telephone TEXT NOT NULL CHECK (length(telephone) BETWEEN 8 AND 15),
    role_id INTEGER NOT NULL DEFAULT 2,
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES Role(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- 3. Types de clients (contexte papeterie)
CREATE TABLE IF NOT EXISTS TypeClient (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE CHECK (length(trim(libelle)) >= 2)
);

-- 4. Clients de la papeterie
CREATE TABLE IF NOT EXISTS Client (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL CHECK (length(trim(nom)) >= 2),
    prenom TEXT,
    email TEXT UNIQUE,
    telephone TEXT CHECK (telephone IS NULL OR length(telephone) BETWEEN 8 AND 15),
    adresse TEXT,
    type_client_id INTEGER NOT NULL,
    deleted_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (type_client_id) REFERENCES TypeClient(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- 5. Catégories de produits (fournitures scolaires, bureau, dessin, etc.)
CREATE TABLE IF NOT EXISTS CategorieProduit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle TEXT NOT NULL UNIQUE CHECK (length(trim(libelle)) >= 2),
    description TEXT
);

-- 6. Produits / articles de papeterie
CREATE TABLE IF NOT EXISTS Produit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reference TEXT NOT NULL UNIQUE,
    libelle TEXT NOT NULL CHECK (length(trim(libelle)) >= 2),
    description TEXT,
    prix_unitaire REAL NOT NULL CHECK (prix_unitaire >= 0),
    stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    categorie_id INTEGER NOT NULL,
    deleted_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES CategorieProduit(id) ON UPDATE CASCADE ON DELETE RESTRICT
);

-- 7. Historique des tarifs produit
CREATE TABLE IF NOT EXISTS HistoriqueProduit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    produit_id INTEGER NOT NULL,
    ancien_prix REAL NOT NULL CHECK (ancien_prix >= 0),
    nouveau_prix REAL NOT NULL CHECK (nouveau_prix >= 0),
    date_changement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    modifie_par_user_id INTEGER,
    FOREIGN KEY (produit_id) REFERENCES Produit(id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (modifie_par_user_id) REFERENCES Users(id) ON UPDATE CASCADE ON DELETE SET NULL
);

-- 8. Commandes
CREATE TABLE IF NOT EXISTS Commande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    numero_commande TEXT NOT NULL UNIQUE,
    client_id INTEGER NOT NULL,
    user_id INTEGER,
    statut TEXT NOT NULL DEFAULT 'EN_COURS' CHECK (statut IN ('EN_COURS', 'VALIDEE', 'LIVREE', 'ANNULEE')),
    total_ttc REAL NOT NULL DEFAULT 0 CHECK (total_ttc >= 0),
    date_commande TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT DEFAULT NULL,
    FOREIGN KEY (client_id) REFERENCES Client(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES Users(id) ON UPDATE CASCADE ON DELETE SET NULL
);

-- 9. Lignes de commande
CREATE TABLE IF NOT EXISTS LigneCommande (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    produit_id INTEGER NOT NULL,
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire REAL NOT NULL CHECK (prix_unitaire >= 0),
    sous_total REAL NOT NULL CHECK (sous_total >= 0),
    FOREIGN KEY (commande_id) REFERENCES Commande(id) ON UPDATE CASCADE ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES Produit(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    UNIQUE (commande_id, produit_id)
);

-- 10. Journal d'audit (niveau avancé)
CREATE TABLE IF NOT EXISTS AuditLog (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    action TEXT NOT NULL,
    entite TEXT NOT NULL,
    entite_id INTEGER,
    details TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(id) ON UPDATE CASCADE ON DELETE SET NULL
);

-- Table images_produit (1 produit peut avoir plusieurs images)
CREATE TABLE IF NOT EXISTS images_produit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    produit_id INTEGER NOT NULL,
    chemin_image TEXT NOT NULL,
    est_principale INTEGER NOT NULL DEFAULT 0 CHECK (est_principale IN (0, 1)),
    ordre INTEGER NOT NULL DEFAULT 1,
    alt_texte TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (produit_id) REFERENCES Produit(id) ON UPDATE CASCADE ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_images_produit_pid ON images_produit(produit_id);

-- Index utiles pour la recherche, le tri et les jointures
CREATE INDEX IF NOT EXISTS idx_client_nom ON Client(nom);
CREATE INDEX IF NOT EXISTS idx_client_type ON Client(type_client_id);
CREATE INDEX IF NOT EXISTS idx_produit_categorie ON Produit(categorie_id);
CREATE INDEX IF NOT EXISTS idx_commande_client ON Commande(client_id);
CREATE INDEX IF NOT EXISTS idx_commande_date ON Commande(date_commande);
CREATE INDEX IF NOT EXISTS idx_ligne_commande ON LigneCommande(commande_id);