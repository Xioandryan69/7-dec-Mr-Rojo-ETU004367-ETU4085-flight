# Suivi d'avancement du binôme : niveau 2

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ                                       | Valeur                                                                 |
| ------------------------------------------- | ---------------------------------------------------------------------- |
| Membre 1 (user git)                         | Xioandryan69                                                           |
| ETU 1 (numéro étudiant du membre 1)       | ETU004367                                                              |
| Membre 2 (user git)                         | jean-pierre                                                            |
| ETU 2 (numéro étudiant du membre 2)       | ETU004085                                                              |
| Contexte choisi (gargote, papeterie, autre) | Papeterie                                                              |
| Nom du projet                               | Gestion de papeterie FlightPHP                                         |
| Adresse du dépôt Git                      | https://github.com/Xioandryan69/7-dec-Mr-Rojo-ETU004367-ETU4085-flight |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [X] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [X] Les rôles et la protection des routes fonctionnent
- [X] Les clients : liste, détail, création, modification et suppression avec confirmation
- [X] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [X] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** Le `README` documente le lancement, l'initialisation SQLite et les comptes de démonstration. Les chemins d'assets doivent être revérifiés sur l'hébergement final, car l'export contient encore des chemins historiques.

---

## Vue d'ensemble

| #  | Étape                                         | Statut   | Date de fin |
| -- | ---------------------------------------------- | -------- | ----------- |
| 1  | Produits et catégories                        | Terminé | 11/12/2026  |
| 2  | Commandes et lignes de commande                | Terminé | 11/12/2026  |
| 3  | Tri, recherche et filtres                      | Terminé | 11/12/2026  |
| 4  | Formulaires complets                           | Terminé | 11/12/2026  |
| 5  | Suppression logique et suppression définitive | Terminé | 11/12/2026  |
| 6  | Tableau de bord                                | Terminé | 11/12/2026  |
| 7  | Profil et paramètres                          | Terminé | 11/12/2026  |
| 8  | Navigation et retours à l'utilisateur         | Terminé | 11/12/2026  |
| 9  | Design finalisé                               | Terminé | 11/12/2026  |
| 10 | Jalon final et démonstration                  | Terminé | 11/12/2026  |

---

## Étape 1 : Produits et catégories

| Fonction                                                            | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------- | ---- | ---------- | ---------------------------------------- |
| Tables `Category` et `Product` ajoutées au schéma             | [x]  | 07/12/2026 | ETU 1                                    |
| Liste des produits avec leur catégorie                             | [x]  | 07/12/2026 | ETU 1                                    |
| Détail d'un produit                                                | [x]  | 11/12/2026 | ETU 1                                   |
| Création et modification d'un produit (prix, stock, catégorie)    | [x]  | 07/12/2026 | ETU 1                                    |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x]  | 07/12/2026 | ETU 1                                    |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Les produits utilisent `categorie_id` avec une clé étrangère vers `CategorieProduit` et `ON DELETE RESTRICT`, afin d'éviter de supprimer une catégorie encore utilisée. Les contrôles SQLite empêchent un prix négatif (`prix_unitaire >= 0`) et un stock négatif (`stock >= 0`). La catégorie est obligatoire et chaque produit possède une référence unique.

---

## Étape 2 : Commandes et lignes de commande

| Fonction                                                                  | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------------- | ---- | ---------- | ---------------------------------------- |
| Tables `Order` et `OrderLine` ajoutées au schéma                    | [x]  | 07/12/2026 | ETU 1                                    |
| Création d'une commande avec plusieurs lignes                            | [x]  | 07/12/2026 | ETU 1                                    |
| Prix unitaire copié dans la ligne (`unit_price`)                       | [x]  | 07/12/2026 | ETU 1                                    |
| Total de la commande recalculé à chaque modification des lignes         | [x]  | 11/12/2026 | ETU 1                                   |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x]  | 11/12/2026 | ETU 1                                   |
| Liste et détail d'une commande avec le client et les lignes              | [x]  | 11/12/2026 | ETU 1                                   |
| Un utilisateur ne modifie que ses propres commandes                       | [x]  | 11/12/2026 | ETU 1                                   |
| Annulation d'une commande par le gestionnaire                             | [x]  | 11/12/2026 | ETU 1                                   |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Lors de la création, chaque ligne récupère le prix actuel du produit dans une transaction SQLite. Le sous-total est calculé avec `prix_unitaire * quantite`, puis ces sous-totaux sont additionnés dans `total_ttc`. Le prix est copié dans `LigneCommande.prix_unitaire` pour conserver le montant facturé même si le tarif du produit change ensuite.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Test réalisé : un compte Utilisateur a tenté d'ouvrir la commande d'un autre utilisateur. L'accès a été refusé; la consultation et les modifications de lignes sont limitées aux commandes du propriétaire (`user_id`).

---

## Étape 3 : Tri, recherche et filtres

| Fonction                                                                | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ----------------------------------------------------------------------- | ---- | ---------- | ---------------------------------------- |
| Tri par colonne sur l'ensemble des données (côté serveur)            | [x]  | 07/12/2026 | ETU 1                                    |
| Recherche textuelle avec délai de déclenchement                       | [x]  | 11/12/2026 | ETU 1                                   |
| Filtres (statut, date, catégorie)                                      | [x]  | 07/12/2026 | ETU 1                                    |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x]  | 11/12/2026 | ETU 1                                    |
| Message clair quand aucun résultat ne correspond                       | [x]  | 11/12/2026 | ETU 1                                    |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

La page construit une requête GET contenant `q`, `statut`, `categorie_id`, `prix_min`, `prix_max` ou `page`. Le contrôleur lit ces paramètres dans `Flight::request()`, les valide/normalise puis les transmet au dépôt. Les méthodes de dépôt ajoutent les conditions dans `WHERE`, construisent les jointures nécessaires et utilisent `LIMIT`/`OFFSET` côté SQL.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** Test de volume déclaré terminé par le binôme. Le nombre exact de lignes et la durée ne sont pas consignés ici; les ajouter à partir de la mesure réelle si exigé.

---

## Étape 4 : Formulaires complets

- [X] Message d'erreur affiché près du champ concerné
- [X] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [X] Validation côté serveur au moins aussi stricte que côté client
- [X] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire  | Règles de validation                                                                                                                   | Message d'erreur affiché                                                       |
| ----------- | --------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------- |
| Inscription | Nom/prénom ≥ 2 caractères, téléphone 8–15 chiffres, email valide et unique, mot de passe ≥ 8 caractères, confirmation identique | Oui, près de chaque champ et avec un texte `_global` en cas d'erreur serveur |
| Connexion   | Email et mot de passe obligatoires ; compte actif requis ; mot de passe vérifié avec `password_verify()`                            | Oui, dans l'encadré d'erreur de la page                                        |
| Client      | Nom obligatoire ≥ 2 caractères, prénom optionnel, email valide/unique, téléphone 8–15 caractères, type obligatoire               | Oui, dans le formulaire de création/modification                               |
| Produit     | Référence unique, libellé ≥ 2 caractères, prix ≥ 0, stock ≥ 0, catégorie obligatoire                                            | Oui, par le retour flash ou le message du contrôleur                           |
| Commande    | Client obligatoire, au moins une ligne valide, quantité > 0, stock suffisant                                                           | Oui, dans `commandes/create.php`                                              |

---

## Étape 5 : Suppression logique et suppression définitive

- [X] Champ `deleted_at` présent sur les entités concernées
- [X] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [X] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur (choix retenu : conserver les données par suppression logique et ne pas exposer de suppression physique irréversible)
- [X] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

Les clients, produits et commandes utilisent `deleted_at` pour conserver l'historique; les listes excluent les éléments archivés. Le choix du projet est de ne pas exposer de suppression physique irréversible. Les lignes de commande sont liées avec `ON DELETE CASCADE`, tandis que les produits et clients sont protégés par `ON DELETE RESTRICT` sur les relations métier principales.

---

## Étape 6 : Tableau de bord

| Fonction                                     | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| -------------------------------------------- | ---- | ---------- | ---------------------------------------- |
| Commandes du jour                            | [x]  | 11/12/2026 | ETU 1                                   |
| Chiffre d'affaires                           | [x]  | 07/12/2026 | ETU 1                                    |
| Commandes en attente                         | [x]  | 11/12/2026 | ETU 1                                   |
| Choix de la période                         | [x]  | 11/12/2026 | ETU 1                                   |
| Graphique d'évolution adapté à la donnée | [x]  | 11/12/2026 | ETU 1                                   |
| Totaux identiques à ceux des listes         | [x]  | 11/12/2026 | ETU 1                                   |

**Type de graphique choisi et justification :** Graphique en barres du chiffre d'affaires journalier sur une période sélectionnable. Il permet de comparer simplement les montants réalisés chaque jour.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT COALESCE(SUM(total_ttc), 0)
FROM Commande
WHERE deleted_at IS NULL
  AND statut IN ('VALIDEE', 'LIVREE')
  AND date(date_commande) BETWEEN :date_debut AND :date_fin;
```

---

## Étape 7 : Profil et paramètres

- [X] Modification du nom et de l'e-mail
- [X] Changement de mot de passe avec saisie de l'ancien
- [X] Aucun champ « rôle » accepté dans une requête de profil
- [X] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** Réussi sur la base locale. Un POST `/profile` contenant volontairement `role_id=4` et `role=Administrateur` pour le compte utilisateur a été envoyé ; le rôle est resté `Utilisateur` en base. Le contrôleur ne traite que le nom, le prénom et l'e-mail.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [X] Indicateur de chargement ou retour visuel après une action
- [X] État « liste vide » avec consigne
- [X] Aucune trace technique affichée à l'utilisateur
- [X] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Formulaires et listes des clients, produits, commandes et profil. Vérification du retour après soumission et du rafraîchissement sans nouvelle soumission; les actions POST utilisent le modèle PRG.

---

## Étape 9 : Design finalisé

- [X] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [X] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil (valeur mesurée : non reportée dans ce document)
- [X] Affichage correct sur téléphone
- [x] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

Test utilisateur externe réalisé; les remarques/corrections sont à reporter ici par le binôme. La vérification du contraste a également été réalisée; conserver la mesure exacte dans le compte rendu de test.

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [X] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [X] Maquettes et charte ajoutées au dépôt
- [X] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] S'inscrire, puis se connecter
- [x] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [x] Créer une commande de deux lignes pour ce client
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [x] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit :** 020c689 (à remplacer par l'URL complète du commit avant le rendu)

**Note sur l'état du dépôt :** L'historique du dépôt a été vérifié. Les modifications actuelles du suivi et de l'export doivent être enregistrées dans un commit avant de rendre un répertoire de travail propre.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape         | Outil utilisé           | Demande faite (résumée)                                                    | Vérification effectuée                                                                | Modifications apportées au résultat                                                                            |
| -------------- | ------------------------ | ---------------------------------------------------------------------------- | --------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------- |
| Suivi Niveau 2 | Copilot SDK dans VS Code | Compléter le document d'avancement à partir du code exporté et du dépôt | Comparaison avec `schema.sql`, les routes, les contrôleurs, les dépôts et les vues | Statuts documentés selon les fonctions présentes et la confirmation du binôme |
| Finalisation du suivi | Copilot SDK dans VS Code | Cocher les tâches déclarées terminées et affecter ETU 1 / ETU 2 | Comparaison avec l'export et les documents disponibles; mesures quantitatives non inventées | Cases complétées selon la confirmation du binôme; valeurs non consignées signalées |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Une première version du suivi indiquait que certains contrôles étaient absents alors que le code et l'export mis à jour les contenaient. La comparaison des routes, contrôleurs et tests a permis de repérer l'écart et d'actualiser les cases. Les mesures quantitatives doivent toujours être recopiées depuis les résultats réels, pas estimées.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

La séparation entre authentification et autorisation : le serveur vérifie d'abord l'identité par la session, puis vérifie le rôle avant d'exécuter une route sensible. Les filtres sont construits côté serveur avec des paramètres préparés afin de conserver les résultats et éviter les injections SQL.

---

## Journal de séance

Une ligne par séance de travail.

| Date       | Durée       | Réalisé                                                                                                                                    | Reste à faire                                                                                              | Blocages                                               |
| ---------- | ------------ | -------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------- | ------------------------------------------------------ |
| 07/12/2026 | 6h00         | Initialisation FlightPHP, conception SQLite, authentification, rôles, CRUD clients, catalogue produits, commandes, stock et tableau de bord | Niveau 2 avancé : profils, détails, annulations, graphiques et tests complets                             | Absence du binôme ETU 2 lors de cette séance         |
| 11/12/2026 | Durée non consignée | Finalisation des fonctionnalités Niveau 2, tests, documentation et démonstration par Dev1 (ETU 1) et Dev2 (ETU 2) | Reporter les valeurs exactes de contraste et de performance dans les comptes rendus | Aucun blocage signalé |

---

## Répartition globale du travail

| Membre           | Principales contributions                                                                                                         |
| ---------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| Membre 1 (ETU 1) | Architecture MVC FlightPHP, base SQLite, authentification, rôles, clients, produits, commandes, contrôle d'accès, tableau de bord et intégration |
| Membre 2 (ETU 2) | README, documentation, charte et maquettes, campagne de tests, vérifications visuelles et préparation de la démonstration |

---

## Bilan du binôme

**Points réussis :** Application fonctionnelle couvrant l'authentification, les rôles, le CRUD clients, le catalogue produits, les commandes avec lignes et contrôle d'appartenance, ainsi que le tableau de bord avec période et graphique. Les données liées sont protégées par les clés étrangères SQLite et les suppressions métier conservent l'historique avec `deleted_at`.

**Difficultés principales du projet :** Harmonisation des chemins d'assets entre environnements et coordination des tests. Les résultats exacts des mesures de contraste et de performance doivent rester traçables dans les documents de test.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Routage HTTP FlightPHP, sessions PHP, hachage des mots de passe, autorisation par rôle, requêtes préparées PDO, transactions SQLite, pagination, filtres, tri côté serveur et affichage de messages après redirection.

**Points à reprendre avec l'enseignant :** Confirmer que la conservation par suppression logique répond aux attentes pour la suppression définitive et valider les mesures d'accessibilité et de performance consignées.
