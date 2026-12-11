# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ                                       | Valeur                                                                                                                                   |
| ------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| Membre 1 (nom, prénom)                      | ANDRIANANDRAINY Ny Avo                                                                                                                   |
| ETU 1 (numéro étudiant du membre 1)         | ETU004367                                                                                                                                |
| Membre 2 (nom, prénom)                      | RANDRIAMAHEFA Jean Pierre                                                                                                                |
| ETU 2 (numéro étudiant du membre 2)         | ETU004085                                                                                                                                |
| Contexte choisi (gargote, papeterie, autre) | papeterie                                                                                                                                |
| Nom du projet                               | [7-dec-Mr-Rojo-ETU004367-ETU4085-flight](https://github.com/Xioandryan69/7-dec-Mr-Rojo-ETU004367-ETU4085-flight)                         |
| Adresse du dépôt Git                        | [github.com/Xioandryan69/7-dec-Mr-Rojo-ETU004367-ETU4085-flight](https://github.com/Xioandryan69/7-dec-Mr-Rojo-ETU004367-ETU4085-flight) |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape                                                | Statut   | Date de fin |
| - | ----------------------------------------------------- | -------- | ----------- |
| 1 | Organisation du binôme                               | Terminé | 14:30       |
| 2 | Environnement installé                               | Terminé | 14:59       |
| 3 | Premier « Hello » avec Flight                       | Terminé | 15:33       |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 15:33       |
| 5 | Modèle de données et base SQLite                    | Terminé | 16:19       |
| 6 | Première entité de bout en bout (clients)           | Terminé | 07/12/2026  |
| 7 | Authentification et rôles                            | Terminé | 07/12/2026  |
| 8 | Maquettes et retours visuels                          | Terminé | 07/12/2026  |
| 9 | Jalon de fin de séance                               | Terminé | 07/12/2026  |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** …

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [x] PHP installé (version : PHP 8.3.)
- [x] Composer installé (version : 2.7.1)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

- lien (par la methode post ou get) via le client -> public/.htaccess -> public/index.php
- index.php (Charge le autoloader Composer) -> app/bootstrap.php (Connexion PDO SQLITE + Chemin des vues) -> app/route.php
- Route (Verification les droits : AutService) -> execute Controller -> Renvoie la vue (Page) et la redirection vers cette page

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action                                                | Visiteur | Utilisateur         | Gestionnaire        | Administrateur      |
| ----------------------------------------------------- | -------- | ------------------- | ------------------- | ------------------- |
| S'inscrire                                            | Oui      | Non (déjà connecté) | Non (déjà connecté) | Non (déjà connecté) |
| Se connecter                                          | Oui      | Oui                 | Oui                 | Oui                 |
| Consulter / créer / modifier les clients              | Non      | Oui                 | Oui                 | Oui                 |
| Supprimer un client                                   | Non      | Non                 | Oui                 | Oui                 |
| Consulter / filtrer / trier le catalogue produits     | Non      | Oui                 | Oui                 | Oui                 |
| Saisir et consulter les commandes                     | Non      | Oui                 | Oui                 | Oui                 |
| Consulter le tableau de bord (indicateurs papeterie)  | Non      | Non                 | Oui                 | Oui                 |
| Gérer les comptes utilisateurs et attribuer les rôles | Non      | Non                 | Non                 | Oui                 |

**Pistes de recherche traitées :**

**Pistes de recherche traitées :**

| Piste                                                                                 | Réponse en 3 à 5 lignes                                                                                                                                                                                                                                                                                                                                | Source consultée                                                                                                   |
| ------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------ |
| Comment stocker un mot de passe en sécurité ?                                         | Un mot de passe ne doit jamais être stocké en clair ni haché avec MD5/SHA-1. On utilise un algorithme lent avec sel aléatoire intégré via `password_hash($pwd, PASSWORD_DEFAULT)` (Bcrypt/Argon2id) et on vérifie à la connexion avec `password_verify()`. Cela protège contre les attaques par force brute et tables arc-en-ciel.                     | Documentation officielle PHP (`php.net/manual/fr/function.password-hash.php`) & OWASP Password Storage Cheat Sheet |
| Session ou jeton : quelle différence ?                                                | Une session est *stateful* : le serveur conserve l'identité en mémoire/base et ne transmet qu'un identifiant (`session_id`) via cookie. Un jeton (ex. JWT) est *stateless* : les revendications d'identité et de rôle sont signées dans le jeton côté client. Nous avons retenu les sessions PHP natives adaptées à une application web MVC classique. | MDN Web Docs — HTTP cookies & RFC 7519                                                                             |
| Authentification et autorisation : quelle différence ? Où vérifier les droits ?       | L'authentification vérifie l'identité (« qui êtes-vous ? ») tandis que l'autorisation vérifie les permissions (« avez-vous le droit d'agir ? »). Les autorisations doivent être vérifiées côté serveur avant chaque route sensible (`AuthService::requireRoles`) et non uniquement en masquant des boutons dans l'interface.                           | OWASP Top 10 (A01:2021 – Broken Access Control)                                                                    |
| Pagination côté client ou côté serveur ? Comment trier et filtrer sans tout charger ? | Pour éviter de saturer la mémoire et le réseau lorsque le volume de clients ou produits augmente, la pagination, le tri et les filtres doivent être exécutés côté serveur directement en SQL (`WHERE`, `ORDER BY`, `LIMIT`, `OFFSET`).                                                                                                                 | Documentation SQLite (`SELECT` / `LIMIT` & `OFFSET`)                                                               |
| Suppression logique ou définitive ? Que devient une donnée liée ?                     | La suppression logique (`deleted_at = CURRENT_TIMESTAMP`) masque l'enregistrement dans l'application tout en conservant l'intégrité référentielle et l'historique des commandes passées, contrairement à une suppression physique bloquée par `ON DELETE RESTRICT` ou destructrice.                                                                    | Documentation SQLite (`FOREIGN KEY` & contraintes d'intégrité)                                                     |

---

- [X] Attributs, types, clés et contraintes définis pour chaque entité
- [X] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [X] Fichier `schema.sql` écrit
- [X] Fichier `seed.sql` avec des données de démonstration
- [X] Base SQLite créée à partir des scripts
- [X] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

…

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction                                               | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------ | ---- | ---------- | ---------------------------------------- |
| Liste                                                  | [x]  | 07/12/2026 | ETU 1                                    |
| Pagination                                             | [x]  | 07/12/2026 | ETU 1                                    |
| Détail                                                | [x]  | 07/12/2026 | ETU 1                                    |
| Page 404 pour un identifiant inexistant                | [x]  | 07/12/2026 | ETU 1                                    |
| Formulaire de création avec validation côté serveur | [x]  | 07/12/2026 | ETU 1                                    |
| Modification                                           | [x]  | 07/12/2026 | ETU 1                                    |
| Suppression avec confirmation                          | [x]  | 07/12/2026 | ETU 1                                    |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Séparation stricte en couches : `ClientController` (orchestration HTTP et redirection PRG), `ClientRepository` (requêtes préparées PDO, filtrage multi-critères, `LIMIT`/`OFFSET`), `ClientValidator` (validation serveur centralisée) et vues dédiées (`clients/index`, `show`, `form`, `delete`, `errors/404`).

…

---

---

## Étape 7 : Authentification et rôles

| Fonction                              | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------- | ---- | ---------- | ---------------------------------------- |
| Inscription                           | [x]  | 07/12/2026 | ETU 1                                    |
| Connexion avec mot de passe haché    | [x]  | 07/12/2026 | ETU 1                                    |
| Déconnexion                          | [x]  | 07/12/2026 | ETU 1                                    |
| Protection des pages selon le rôle   | [x]  | 07/12/2026 | ETU 1                                    |
| Contrôle des droits sur chaque route | [x]  | 07/12/2026 | ETU 1                                    |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

1. Navigation vers `/clients/9999` (identifiant inexistant) : déclenche `Flight::notFound()` et renvoie un statut HTTP **404**.
2. Accès direct à `/clients/1/delete` ou `/dashboard` en étant connecté avec le compte `employe@papeterie.mg` (rôle `Utilisateur`) : bloqué côté serveur par `AuthService::requireRoles` avec une réponse HTTP **403 (Accès refusé)**.

---

## Étape 8 : Maquettes et retours visuels

- [X] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [X] Messages de succès et d'erreur présents
- [X] État « liste vide » présent
- [X] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date       | Durée | Réalisé                                                                                                                                                                                                                                                                                                                                                                    | Reste à faire                                                                                                                                                     | Blocages                                         |
| ---------- | ------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------ |
| 07/12/2026 | 6h00   | Initialisation FlightPHP, conception SQLite (`schema.sql` + `seed.sql`), authentification complète (`register`, `login`, `logout`, rôles `403`), CRUD complet Clients (`404`, pagination, filtres), catalogue Produits (tri, filtres, pagination), saisie/liste des Commandes avec décrémentation transactionnelle du stock, et Tableau de bord papeterie. | Fonctionnalités avancées Niveau 3 (réinitialisation de mot de passe par e-mail, interface de consultation de `AuditLog` et restauration depuis la corbeille). | Absence du binôme (ETU 2) sur toute la séance. |

---

## Répartition globale du travail

| Membre               | Principales contributions                                                                                                                                                            |
| -------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Membre 1 (ETU004367) | Conception de la base SQLite, architecture MVC FlightPHP, authentification et contrôle des rôles, modules Clients, Produits, Commandes et Tableau de bord, documentation et suivi. |
| Membre 2 (ETU004085) | Absent lors de la séance (synchronisation prévue pour la présentation orale et les fonctionnalités avancées Niveau 3).                                                          |

---


## Bilan du binôme

**Points réussis :** Application fonctionnelle couvrant le socle Niveau 1 et les modules principaux du Niveau 2 (Clients, Produits, Commandes, Tableau de bord), base SQLite relationnelle avec contraintes actives, gestion propre des erreurs HTTP (403/404) et transactions SQL lors de la validation des commandes.

**Difficultés principales du projet :** Réalisation de l'ensemble du développement en solo suite à l'absence du binôme, et adaptation initiale de la configuration MySQL vers SQLite.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Routage HTTP avec FlightPHP, pattern PRG (*Post/Redirect/Get*), requêtes préparées PDO et transactions SQLite, pagination/filtrage côté serveur, hachage sécurisé des mots de passe et séparation entre authentification et autorisation.

**Points à reprendre avec l'enseignant :** Validation des choix d'architecture pour la gestion transactionnelle des commandes/stocks et pistes d'évolution vers le Niveau 3 (journal d'audit `AuditLog` et corbeille).
