# projet Mr Rojo

## Initialiser projet Mr Rojo

+ [X] ok

## contexte

[X]  contexte :magasin de  papeterie (commerce)
    + [ ] Commerce
    + [ ] But :vente prodiots (pour ecrire ,dessiner ,organuser )
        + [ ]  **Exemples :** Papier (A4, A3), stylos, crayons, gélules, cahiers, carnets de
dessin, classeurs, règles, scotch, ciseaux, post-it, marqueurs...
        + [ ] produits reutilisables ,accessoires pour ordinateurs

    + [ ] cibles :eleves(scolarites) ,etudiants(universite ) entreprisers (administratifs),particuliers (bricolage et loisirs )

+ [ ] magasin papeterie  :
  + [ ] gestion stock produits services commandes
  + [ ] gestion client

## conception de la base de donnée

## concept entre jeton et session

Imaginez deux types de "passeports" pour entrer dans un bâtiment sécurisé.

### 1. Le Session (La "Mémoire du Gardien")

* **Comment ça marche ?** Imaginez un gardien qui **se souvient** de vous. Il ne vous
  demande pas votre nom, mais il a une **liste** de tout le monde chez lui sur son
  ordinateur ou dans sa base de données.
* **L'astuce :** Le serveur (le gardien) vous donne un ticket (`session id`) quand
  vous arrivez. Ce ticket est stocké par vous (dans un cookie), mais la **vérité**, c'est
  que le gardien garde en tête qui êtes-vous à chaque fois.
* **Problème :** Si le serveur doit vérifier votre identité, il doit regarder dans sa
  base de données pour savoir si ce ticket est toujours actif. C'est une gestion "active"
  par le serveur (C'est du **Stateful**).

### 2. Le Jeton (La "Clé Autodocumentée")

* **Comment ça marche ?** Imaginez que le gardien ne se souvient de personne. Il vous
  donne juste une **clé digitale** (`token`). Cette clé contient toute l'information :
  "C'est un utilisateur valid, c'est lui".
* **L'astuce :** À chaque fois que vous entrez, vous montrez la clé au gardien. Il ne
  regarde pas sa base de données pour vérifier qui vous êtes. Il vérifie juste la clé
  qu'il vous a donnée (qu'elle n'a pas été cassée).
* **Avantage :** C'est plus rapide car le serveur ne doit rien chercher en interne.
  C'est une gestion "sans mémoire" par le serveur (C'est du **Stateless**).

---

### Résumé des différences clées

| Caractéristique                                | Session                                                 | Jeton (ex: JWT)               |
| :---------------------------------------------- | :------------------------------------------------------ | :---------------------------- |
| **Qui se souvient de vous ?**             | Le **Serveur** (il met tout en base de données). | Pas                           |
| le serveur, c'est le **Jeton lui-même**. |                                                         |                               |
| **Si je perds mon ticket ?**              | La session est gâchée.                                | Il faut juste re-générer le |
| jeton.                                          |                                                         |                               |
| **Vitesse de réponse**                   | Plus lent (il doit chercher dans la DB).                | Plus rapide (le               |
| jeton contient tout l'info).                    |                                                         |                               |
| **D'où vient l'auth ?**                  | Souvent lié à une connexion web classique.            | Souvent utilisé              |
| pour les API et le mobile.                      |                                                         |                               |

### En résumé :

* La **Session** = "Je me souviens de vous grâce au serveur". (Type Web Classique)
* Le **Jeton** = "La preuve que vous êtes autorisé est écrite ici-même". (Type
  API/Cloud)

+ [ ] conception de la base de donnée

```sql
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

-- Index utiles pour la recherche, le tri et les jointures
CREATE INDEX IF NOT EXISTS idx_client_nom ON Client(nom);
CREATE INDEX IF NOT EXISTS idx_client_type ON Client(type_client_id);
CREATE INDEX IF NOT EXISTS idx_produit_categorie ON Produit(categorie_id);
CREATE INDEX IF NOT EXISTS idx_commande_client ON Commande(client_id);
CREATE INDEX IF NOT EXISTS idx_commande_date ON Commande(date_commande);
CREATE INDEX IF NOT EXISTS idx_ligne_commande ON LigneCommande(commande_id);
```

+ [ ] test ok

```SQL
PRAGMA foreign_keys = ON;

INSERT OR IGNORE INTO Role (id, libelle) VALUES
    (1, 'Visiteur'),
    (2, 'Utilisateur'),
    (3, 'Gestionnaire'),
    (4, 'Administrateur');

-- Mot de passe exemple haché (à générer avec password_hash() en PHP)
INSERT OR IGNORE INTO Users (nom, prenom, email, password_hash, telephone, role_id) VALUES
    ('Rakoto', 'Aina', 'admin@papeterie.mg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0341234567', 4),
    ('Rabe', 'Soa', 'gestionnaire@papeterie.mg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0331234567', 3),
    ('Andria', 'Tiana', 'employe@papeterie.mg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0321234567', 2);

INSERT OR IGNORE INTO TypeClient (id, libelle) VALUES
    (1, 'Élèves'),
    (2, 'Universitaires'),
    (3, 'Entreprises'),
    (4, 'Particuliers');

INSERT OR IGNORE INTO Client (nom, prenom, email, telephone, adresse, type_client_id) VALUES
    ('Randria', 'Hery', 'hery.randria@mail.mg', '0340011223', 'Analakely, Antananarivo', 2),
    ('Cabinet Horizon', NULL, 'contact@horizon.mg', '0202244556', 'Behoririka, Antananarivo', 3),
    ('Rasoa', 'Mialy', 'mialy.rasoa@mail.mg', '0381122334', 'Ambohijatovo, Antananarivo', 1);

INSERT OR IGNORE INTO CategorieProduit (id, libelle, description) VALUES
    (1, 'Fournitures scolaires', 'Cahiers, stylos, crayons, règles, gommes'),
    (2, 'Papier & impression', 'Ramettes A4/A3, chemises, registres'),
    (3, 'Dessin & beaux-arts', 'Carnets de croquis, feutres, peinture');

INSERT OR IGNORE INTO Produit (reference, libelle, description, prix_unitaire, stock, categorie_id) VALUES
    ('PAP-001', 'Cahier 200 pages grands carreaux', 'Couverture cartonnée résistante', 4500, 120, 1),
    ('PAP-002', 'Ramette papier A4 80g (500 feuilles)', 'Papier blanc multi-usage', 28000, 65, 2),
    ('PAP-003', 'Stylo bille bleu pointe moyenne', 'Encre fluide séchage rapide', 1200, 300, 1),
    ('PAP-004', 'Carnet de dessin A4 120g', '70 feuilles grain fin', 15000, 40, 3);

INSERT OR IGNORE INTO Commande (numero_commande, client_id, user_id, statut, total_ttc) VALUES
    ('CMD-2026-0001', 1, 3, 'VALIDEE', 13500),
    ('CMD-2026-0002', 2, 2, 'LIVREE', 140000);

INSERT OR IGNORE INTO LigneCommande (commande_id, produit_id, quantite, prix_unitaire, sous_total) VALUES
    (1, 1, 2, 4500, 9000),
    (1, 3, 3, 1500, 4500),
    (2, 2, 5, 28000, 140000);
```






-routes par defaut :"GET:/" en tant que visiteur
visiteur :
	-header :
		-logo (Faculattif )
		-barre recherche
		-bouton vers login

		-panier 0 par defaut visiteur

		-identifiant utilisateur
	body :
		-filtre

		-listes produits :
			produit qunatite et bouton commander chacun
	-

login :
	-tous les utilisateurs mais dans la base il y a deja
	-utilisateur
	administrateur
inscription :
	- visiteur seulement
	-admin cree compte gestionnaire
Gestionnaire :

	-cree acticle modifier
	-crud produit seulement gestionnaire

	-
administrateur ::
	peut tout faire
	** responsable de comptes et droits**
