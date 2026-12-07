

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


``` sql 
-- sqlite  ajouter foreign key et aussi les contraintes et les auto incrementes 
CREATE TABLE Role (
    id INTEGER PRIMARY KEY,
    libelle TEXT UNIQUE NOT NULL
);
INSERT INTO Role (libelle)
VALUES (
        'visiteur'),
        ('Utilisateur'),
        ('Gestionnaire'),
        ('Administrateur');


CREATE TABLE Users (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL,
    firstname TEXT NOT NULL,
    password TEXT NOT NULL,
    email TEXT NOT NULL,
    roleid INTEGER,
    FOREIGN KEY(roleid) REFERENCES Role(id)
);

INSERT INTO Users(name,firstname,password,email,roleid) VALUES 
('test','test','test','test@gmail.com',4);

CREATE  TABLE TypeClient (
    id INTEGER PRIMARY KEY,
    libelle TEXT UNIQUE NOT NULL
);      

INSERT INTO TypeClient(libelle) VALUES('eleves'),('universitaires'),('entreprises'),('particuliers');
CREATE TABLE Client(

        id INTEGER PRIMARY KEY,
    name TEXT NOT NULL,
    firstname TEXT NOT NULL,
    password TEXT NOT NULL,
    email TEXT NOT NULL,
    typeid INTEGER,
    FOREIGN KEY(typeid) REFERENCES TypeClient(id)
);
CREATE TABLE CategorieProduit(
    id INTEGER PRIMARY KEY,
    libelle TEXT UNIQUE NOT NULL
);
INSERT INTO CategorieProduit (libelle) VALUES('scolaires');
CREATE TABLE Produit(
    id INTEGER PRIMARY KEY,
    libelle TEXT UNIQUE NOT NULL,
    categorieProduitId INTEGER ,
    description TEXT NOT NULL,

    FOREIGN KEY(categorieProduitId) REFERENCES CategorieProduit(id)
);
CREATE TABLE HistoriqueProduit (
    id INTEGER PRIMARY KEY,
    libelle TEXT UNIQUE NOT NULL,
    ProduitId  INTEGER,
    dateDebut  TIMESTAMP,
    prixProduit  DECIMAL(10,2),
    FOREIGN KEY(ProduitId) REFERENCES Produit(id)
);

CREATE TABLE Commande(
   id INTEGER PRIMARY KEY,
    date TIMESTAMP,
    clientid INTEGER,
    FOREIGN KEY(clientid) REFERENCES Client(id)
);

CREATE TABLE  LigneCommande(
    id INTEGER PRIMARY KEY,
    idCommande  INTEGER,
    idProduit INTEGER,
    prixProduit DECIMAL(10,2),
    quantite  INTEGER,
    FOREIGN KEY(idCommande) REFERENCES Commande(id),
     FOREIGN KEY(idProduit) REFERENCES Produit(id)
);

```

+ [ ] test ok 
+ [ ] 
