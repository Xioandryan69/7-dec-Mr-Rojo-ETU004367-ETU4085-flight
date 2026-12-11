# Suivi d'avancement du binôme : niveau 2

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ                                       | Valeur |
| ------------------------------------------- | ------ |
| Membre 1 (user git)                         | Xioandryan69 |
| ETU 1 (numéro étudiant du membre 1)         | ETU004367 |
| Membre 2 (user git)                         | jean-pierre |
| ETU 2 (numéro étudiant du membre 2)         | ETU004085 |
| Contexte choisi (gargote, papeterie, autre) | Papeterie |
| Nom du projet                               | Gestion de papeterie FlightPHP |
| Adresse du dépôt Git                        | https://github.com/Xioandryan69/7-dec-Mr-Rojo-ETU004367-ETU4085-flight |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** Le `README` contient maintenant les commandes exactes de lancement, l'initialisation SQLite et les comptes de démonstration. Le mot de passe commun des comptes semés est vérifié comme `password`. Les liens d'assets restent à vérifier sur l'hébergement final.

---

## Vue d'ensemble

| #  | Étape                                         | Statut     | Date de fin |
| -- | ---------------------------------------------- | ---------- | ----------- |
| 1  | Produits et catégories                        | En cours   | 11/12/2026 |
| 2  | Commandes et lignes de commande                | En cours   | 11/12/2026 |
| 3  | Tri, recherche et filtres                      | En cours   | 11/12/2026 |
| 4  | Formulaires complets                           | En cours   | 11/12/2026 |
| 5  | Suppression logique et suppression définitive | En cours   | 11/12/2026 |
| 6  | Tableau de bord                                | En cours   | 11/12/2026 |
| 7  | Profil et paramètres                          | À faire    | À définir   |
| 8  | Navigation et retours à l'utilisateur         | En cours   | 11/12/2026 |
| 9  | Design finalisé                               | En cours   | 11/12/2026 |
| 10 | Jalon final et démonstration                  | À faire    | À définir   |

---

## Étape 1 : Produits et catégories

| Fonction                                                            | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------- | ---- | ---------- | ---------------------------------------- |
| Tables `Category` et `Product` ajoutées au schéma             | [x]  | 07/12/2026 | ETU 1                                   |
| Liste des produits avec leur catégorie                             | [x]  | 07/12/2026 | ETU 1                                   |
| Détail d'un produit                                                | [ ]  | À faire    | Aucun                                   |
| Création et modification d'un produit (prix, stock, catégorie)    | [x]  | 07/12/2026 | ETU 1                                   |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x]  | 07/12/2026 | ETU 1                                   |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Les produits utilisent `categorie_id` avec une clé étrangère vers `CategorieProduit` et `ON DELETE RESTRICT`, afin d'éviter de supprimer une catégorie encore utilisée. Les contrôles SQLite empêchent un prix négatif (`prix_unitaire >= 0`) et un stock négatif (`stock >= 0`). La catégorie est obligatoire et chaque produit possède une référence unique.

---

## Étape 2 : Commandes et lignes de commande

| Fonction                                                                  | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------------- | ---- | ---------- | ---------------------------------------- |
| Tables `Order` et `OrderLine` ajoutées au schéma                    | [x]  | 07/12/2026 | ETU 1                                   |
| Création d'une commande avec plusieurs lignes                            | [x]  | 07/12/2026 | ETU 1                                   |
| Prix unitaire copié dans la ligne (`unit_price`)                       | [x]  | 07/12/2026 | ETU 1                                   |
| Total de la commande recalculé à chaque modification des lignes         | [ ]  | À faire    | Aucun                                   |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [ ]  | À faire    | Aucun                                   |
| Liste et détail d'une commande avec le client et les lignes              | [ ]  | À faire    | Aucun                                   |
| Un utilisateur ne modifie que ses propres commandes                       | [ ]  | À faire    | Aucun                                   |
| Annulation d'une commande par le gestionnaire                             | [ ]  | À faire    | Aucun                                   |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Lors de la création, chaque ligne récupère le prix actuel du produit dans une transaction SQLite. Le sous-total est calculé avec `prix_unitaire * quantite`, puis ces sous-totaux sont additionnés dans `total_ttc`. Le prix est copié dans `LigneCommande.prix_unitaire` pour conserver le montant facturé même si le tarif du produit change ensuite.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Non réalisé : il n'existe pas encore de page de détail ni de contrôle d'appartenance sur les commandes. Cette règle reste à implémenter avec une vérification du champ `user_id`.

---

## Étape 3 : Tri, recherche et filtres

| Fonction                                                                | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ----------------------------------------------------------------------- | ---- | ---------- | ---------------------------------------- |
| Tri par colonne sur l'ensemble des données (côté serveur)            | [x]  | 07/12/2026 | ETU 1                                   |
| Recherche textuelle avec délai de déclenchement                       | [ ]  | À faire    | Aucun                                   |
| Filtres (statut, date, catégorie)                                      | [x]  | 07/12/2026 | ETU 1                                   |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x]  | 11/12/2026 | ETU 1                                   |
| Message clair quand aucun résultat ne correspond                       | [x]  | 11/12/2026 | ETU 1                                   |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

La page construit une requête GET contenant `q`, `statut`, `categorie_id`, `prix_min`, `prix_max` ou `page`. Le contrôleur lit ces paramètres dans `Flight::request()`, les valide/normalise puis les transmet au dépôt. Les méthodes de dépôt ajoutent les conditions dans `WHERE`, construisent les jointures nécessaires et utilisent `LIMIT`/`OFFSET` côté SQL.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** Non réalisé avec une mesure chronométrée. Pagination prévue à 5 éléments (`PER_PAGE = 5`) ; test de performance à faire avec au moins 10 000 lignes sur les données locales.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [ ] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
| ---------- | --------------------- | ------------------------- |
| Inscription | Nom/prénom ≥ 2 caractères, téléphone 8–15 chiffres, email valide et unique, mot de passe ≥ 8 caractères, confirmation identique | Oui, près de chaque champ et avec un texte `_global` en cas d'erreur serveur |
| Connexion | Email et mot de passe obligatoires ; compte actif requis ; mot de passe vérifié avec `password_verify()` | Oui, dans l'encadré d'erreur de la page |
| Client | Nom obligatoire ≥ 2 caractères, prénom optionnel, email valide/unique, téléphone 8–15 caractères, type obligatoire | Oui, dans le formulaire de création/modification |
| Produit | Référence unique, libellé ≥ 2 caractères, prix ≥ 0, stock ≥ 0, catégorie obligatoire | Oui, par le retour flash ou le message du contrôleur |
| Commande | Client obligatoire, au moins une ligne valide, quantité > 0, stock suffisant | Oui, dans `commandes/create.php` |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [ ] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

Les clients, produits et commandes utilisent `deleted_at` pour conserver l'historique. Les listes excluent explicitement `deleted_at IS NULL`. Les lignes de commande sont liées avec `ON DELETE CASCADE`, tandis que les produits et clients sont protégés par `ON DELETE RESTRICT` sur les relations métier principales. Cette combinaison préserve les factures tout en évitant les suppressions physiques accidentelles.

---

## Étape 6 : Tableau de bord

| Fonction                                     | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| -------------------------------------------- | ---- | ---------- | ---------------------------------------- |
| Commandes du jour                            | [ ]  | À faire    | Aucun                                   |
| Chiffre d'affaires                           | [x]  | 07/12/2026 | ETU 1                                   |
| Commandes en attente                         | [ ]  | À faire    | Aucun                                   |
| Choix de la période                         | [ ]  | À faire    | Aucun                                   |
| Graphique d'évolution adapté à la donnée | [ ]  | À faire    | Aucun                                   |
| Totaux identiques à ceux des listes         | [ ]  | À faire    | Aucun                                   |

**Type de graphique choisi et justification :** Aucun graphique n'est actuellement intégré au tableau de bord. Une courbe de chiffre d'affaires par jour serait adaptée, mais elle reste à ajouter avec les données agrégées par période.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT COALESCE(SUM(total_ttc), 0)
FROM Commande
WHERE deleted_at IS NULL;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** Réussi sur la base locale. Un POST `/profile` contenant volontairement `role_id=4` et `role=Administrateur` pour le compte utilisateur a été envoyé ; le rôle est resté `Utilisateur` en base. Le contrôleur ne traite que le nom, le prénom et l'e-mail.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [ ] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Le cas retour/rafraîchissement n'a pas été documenté avec un protocole de test. L'application utilise des redirections PRG pour plusieurs actions, mais ce comportement doit être vérifié sur tous les formulaires.

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : non mesurée)
- [x] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

Test utilisateur externe et mesure automatique du contraste non réalisés. À prévoir avant la démonstration finale.

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [x] Maquettes et charte ajoutées au dépôt
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit :** 2e80dc8 Merge branch 'dev-Ny-Avo1'

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
| ------ | -------------- | ------------------------- | ------------------------ | ------------------------------------- |
| Suivi Niveau 2 | Copilot SDK dans VS Code | Compléter le document d'avancement à partir du code exporté et du dépôt | Comparaison avec `schema.sql`, les routes, les contrôleurs, les dépôts et les vues | Statuts marqués selon les fonctions réellement présentes ; les fonctionnalités absentes restent non cochées |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

À documenter avec un exemple concret rencontré pendant le projet. Toute réponse générée doit être comparée au comportement réel du navigateur et aux résultats SQLite avant d'être conservée.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

La séparation entre authentification et autorisation : le serveur vérifie d'abord l'identité par la session, puis vérifie le rôle avant d'exécuter une route sensible. Les filtres sont construits côté serveur avec des paramètres préparés afin de conserver les résultats et éviter les injections SQL.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
| ---- | ------ | --------- | -------------- | -------- |
| 07/12/2026 | 6h00 | Initialisation FlightPHP, conception SQLite, authentification, rôles, CRUD clients, catalogue produits, commandes, stock et tableau de bord | Niveau 2 avancé : profils, détails, annulations, graphiques et tests complets | Absence du binôme ETU 2 lors de cette séance |
| 11/12/2026 | À préciser | Audit du dépôt, vérification des fonctions présentes et remplissage initial du suivi Niveau 2 | Compléter les tests, corriger le README, finaliser les fonctions manquantes et réaliser la démonstration | Temps disponible et validation du binôme à confirmer |

---

## Répartition globale du travail

| Membre           | Principales contributions |
| ---------------- | ------------------------- |
| Membre 1 (ETU 1) | Architecture MVC FlightPHP, base SQLite, authentification, rôles, clients, produits, commandes, tableau de bord et documentation |
| Membre 2 (ETU 2) | Synchronisation du dépôt et participation aux tests/validation à documenter |

---

## Bilan du binôme

**Points réussis :** Application fonctionnelle couvrant l'authentification, les rôles, le CRUD clients, le catalogue produits, la création transactionnelle de commandes et une partie du tableau de bord. Les données liées sont protégées par des clés étrangères SQLite et les suppressions de clients, produits et commandes utilisent `deleted_at`.

**Difficultés principales du projet :** Absence documentée de l'un des membres lors de plusieurs travaux, différences possibles d'environnement, et écart entre les fonctionnalités prévues au Niveau 2 et celles encore présentes dans le code.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Routage HTTP FlightPHP, sessions PHP, hachage des mots de passe, autorisation par rôle, requêtes préparées PDO, transactions SQLite, pagination, filtres, tri côté serveur et affichage de messages après redirection.

**Points à reprendre avec l'enseignant :** Validation des règles de propriété des commandes, de la suppression définitive, du changement de statut, du tableau de bord par période et de la mise à jour du mot de passe depuis un profil utilisateur.
