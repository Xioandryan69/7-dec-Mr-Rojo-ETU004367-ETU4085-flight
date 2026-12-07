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