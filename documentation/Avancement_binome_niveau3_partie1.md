# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ                                       | Valeur |
| ------------------------------------------- | ------ |
| Membre 1 (user git)                         | Xioandryan69 |
| ETU 1 (numéro étudiant du membre 1)       | ETU004367 |
| Membre 2 (user git)                         | jean-pierre |
| ETU 2 (numéro étudiant du membre 2)       | ETU004085 |
| Contexte choisi (gargote, papeterie, autre) | Papeterie |
| Nom du projet                               | Gestion de papeterie FlightPHP |
| Adresse du dépôt Git                      | https://github.com/Xioandryan69/7-dec-Mr-Rojo-ETU004367-ETU4085-flight |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** Le suivi précédent déclare les vérifications de niveau 2 terminées, mais ne consigne pas les mesures exactes du test de volume ni du contraste. Les essais E2E de la présente partie restent à réaliser avec les deux membres.

---

## Vue d'ensemble

| # | Étape                                             | Statut   | Date de fin |
| - | -------------------------------------------------- | -------- | ----------- |
| 1 | Mot de passe oublié                               | Terminé | 14/12/2026 |
| 2 | Vérification de l'adresse e-mail                  | Terminé | 14/12/2026 |
| 3 | Journal des actions sensibles                      | En cours | — |
| 4 | Historique des changements de statut des commandes | Terminé | 14/12/2026 |
| 5 | Tests de sécurité de la partie 1                 | En cours | — |
| 6 | Jalon de la partie 1                               | En cours | — |

---

## Étape 1 : Mot de passe oublié

| Fonction                                                   | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ---------------------------------------------------------- | ---- | ---- | ---------------------------------------- |
| Page de demande de réinitialisation                       | [x]  | 14/12/2026 | ETU 2 |
| Jeton aléatoire stocké avec une date d'expiration        | [x]  | 14/12/2026 | ETU 1 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x]  | 14/12/2026 | ETU 1 |
| Page de saisie du nouveau mot de passe                     | [x]  | 14/12/2026 | les deux |
| Jeton à usage unique, invalidé après emploi             | [x]  | 14/12/2026 | ETU 1 |
| Message identique que le compte existe ou non              | [x]  | 14/12/2026 | ETU 1 |
| Limite du nombre de demandes par adresse ou par période   | [x]  | 14/12/2026 | ETU 1 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 1 heure, pour limiter la période d'utilisation d'un lien compromis tout en laissant le temps à l'utilisateur de consulter son e-mail.
- Jeton stocké en clair ou haché, avec la raison : haché en SHA-256; une fuite de la base ne révèle donc pas directement le jeton utilisable.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi simulé; les liens sont écrits dans `storage/logs/mails.log`.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

- Un jeton expire pour réduire le temps pendant lequel un lien intercepté reste utilisable.
- Il est à usage unique afin qu'un lien ne puisse pas resservir après le changement du mot de passe.
- La base ne conserve que son empreinte, ce qui évite d'exposer le jeton brut en cas de fuite.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction                                                               | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ---------------------------------------------------------------------- | ---- | ---- | ---------------------------------------- |
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x]  | 14/12/2026 | ETU 1 |
| Lien de vérification envoyé à l'inscription                         | [x]  | 14/12/2026 | ETU 1 |
| Renvoi possible du lien                                                | [x]  | 14/12/2026 | les deux |
| Accès limité tant que l'adresse n'est pas vérifiée                 | [x]  | 14/12/2026 | ETU 1 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement  | [x]  | 14/12/2026 | ETU 1 |
| Ancienne adresse conservée jusqu'à la confirmation                   | [x]  | 14/12/2026 | ETU 1 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

La consultation du catalogue et du profil reste possible, mais la création et la validation d'une commande sont bloquées tant que l'adresse n'est pas vérifiée. Pour un changement d'adresse, la nouvelle adresse reste en attente et l'ancienne demeure active jusqu'à la confirmation du lien envoyé à la nouvelle adresse.

---

## Étape 3 : Journal des actions sensibles

| Fonction                                                                | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ----------------------------------------------------------------------- | ---- | ---- | ---------------------------------------- |
| Table `AuditLog` ajoutée au schéma                                  | [x]  | 14/12/2026 | ETU 1 |
| Connexions échouées enregistrées                                     | [x]  | 14/12/2026 | ETU 1 |
| Suppressions (logiques et définitives) enregistrées                   | [ ]  | — | ETU 1 |
| Changements de rôle enregistrés                                       | [ ]  | — | ETU 1 |
| Écran `/admin/journal` réservé à l'administrateur                 | [x]  | 14/12/2026 | les deux |
| Liste paginée avec filtre par action, utilisateur et date              | [x]  | 14/12/2026 | les deux |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x]  | 14/12/2026 | ETU 1 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
| ------ | ------------------------ |
| `LOGIN_FAILED` | Repérer les tentatives de connexion échouées et leur motif sans journaliser le mot de passe. |
| `PASSWORD_RESET` | Garder une trace de la réinitialisation d'un mot de passe. |
| `EMAIL_VERIFIED` | Confirmer la vérification de l'adresse du compte. |
| `ORDER_STATUS_CHANGE` | Tracer les changements de statut d'une commande. |
| `SOFT_DELETE` (client) | Tracer l'archivage logique d'un client. |
| `HARD_DELETE` (client) | Tracer la suppression définitive d'un client. |

**Éléments restant à journaliser :** les suppressions de produits (logiques et définitives) et les changements de rôle ne déclenchent pas actuellement d'entrée d'audit. Le jeu de données contient des exemples de ces actions, mais cela ne remplace pas leur journalisation dans les contrôleurs.

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction                                                                        | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------------------- | ---- | ---- | ---------------------------------------- |
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x]  | 14/12/2026 | ETU 1 |
| Enregistrement automatique à chaque changement de statut                       | [x]  | 14/12/2026 | ETU 1 |
| Affichage chronologique dans le détail d'une commande                          | [x]  | 14/12/2026 | les deux |
| Transitions de statut autorisées définies et contrôlées côté serveur      | [x]  | 14/12/2026 | ETU 1 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
| ----------------- | ------------------------- | --------------- |
| `EN_COURS` | `VALIDEE` | Gestionnaire ou Administrateur |
| `EN_COURS` | `ANNULEE` | Propriétaire (Utilisateur), Gestionnaire ou Administrateur |
| `VALIDEE` | `LIVREE` | Gestionnaire ou Administrateur |
| `VALIDEE` | `ANNULEE` | Gestionnaire ou Administrateur |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test                                                   | Résultat attendu                         | Résultat constaté |
| ------------------------------------------------------ | ----------------------------------------- | ------------------- |
| Jeton de réinitialisation expiré                     | Refusé avec un message clair             | Refus du jeton vérifié par `security_part1_test.php`; le texte du message n'est pas vérifié par ce test. |
| Jeton de réinitialisation déjà utilisé             | Refusé                                   | Réussi : le test ciblé vérifie qu'un jeton consommé ne peut plus être utilisé. |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Message générique prévu dans le contrôleur; test dédié non exécuté. |
| Plusieurs demandes rapprochées                        | Limite appliquée                         | Limite de 3 demandes sur 15 minutes présente dans le code; test dédié non exécuté. |
| Accès au journal avec un compte non administrateur    | Refus (403)                               | Route protégée par rôle; test HTTP confirmant le 403 non exécuté. |
| Changement de statut non autorisé par un utilisateur  | Refus                                     | Réussi : refus de transition vérifié par `security_part1_test.php`. |

**Autres tests réalisés :** `tests/security_part1_test.php` passe avec les assertions activées. Il couvre aussi les jetons remplacés, la validation des entrées, la rédaction des secrets dans l'audit, le rollback commande/stock et l'historique des statuts. Vérifications de syntaxe PHP/JavaScript, `git diff --check` et vérifications HTTP locales des routes et ressources statiques réussies. Les scénarios E2E navigateur restent à faire avec le binôme.

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit applicatif avant cette mise à jour documentaire :** [99e9f6e26e1c4e6dca0e2c5c30e50ceb3f2587f0](https://github.com/Xioandryan69/7-dec-Mr-Rojo-ETU004367-ETU4085-flight/commit/99e9f6e26e1c4e6dca0e2c5c30e50ceb3f2587f0). La démonstration a été exécutée sur une copie temporaire isolée : réinitialisation et rejet du jeton réutilisé, inscription puis vérification de l'adresse, connexion administrateur et affichage du journal. `schema.sql` et `seed.sql` ont aussi été chargés en SQLite mémoire (`PRAGMA integrity_check` : `ok`). Le commit documentaire de clôture sera distinct.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
| ------ | -------------- | ------------------------- | ------------------------ | ------------------------------------- |
| Partie 1 — interface Dev B | Copilot Chat | Implémenter les tâches UI attribuées à Dev B : parcours d'authentification et de commande, états de formulaire, responsive et liaison aux données. | Tests ciblés, lint PHP/JavaScript, vérifications HTTP locales et revue du diff. | Ajustements visuels et états accessibles; les tests E2E et la revue croisée restent à faire avec Dev A. |
| Rapport d'avancement | Copilot Chat | Compléter ce rapport selon la to-do et les fonctionnalités effectivement présentes. | Relecture des contrôleurs, services, schéma, tests et suivi de tâches; `git diff --check`. | Les limites non testées et les actions d'audit manquantes sont explicitement laissées en cours. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Une première réponse de l'IA avait modifié le contrat backend alors que ce document devait rester intact. Le développeur l'a repéré en vérifiant les changements et a demandé l'annulation de cette modification; le contrat n'est pas modifié dans l'état actuel.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
| ---- | ------ | --------- | -------------- | -------- |
| 14/12/2026 | Non chronométrée | README complété sur l'envoi simulé; parcours de réinitialisation, vérification d'e-mail et journal administrateur vérifiés sur une copie locale isolée; chargement schéma/seed validé en mémoire. | Démonstration et revue croisée avec Dev A; tests dédiés (adresse inconnue, limitation, 403); journalisation des suppressions de produits et changements de rôle. | Aucun blocage technique; revue et validation en binôme restantes. |

---

## Répartition du travail pour la partie 1

| Membre           | Principales contributions |
| ---------------- | ------------------------- |
| Membre 1 (ETU 1) | ETU004367 / Dev A : logique métier et données — jetons, vérification d'e-mail, contrôles d'accès, audit, transitions et historique de commande. À compléter : journalisation des changements de rôle et des suppressions de produits. |
| Membre 2 (ETU 2) | ETU004085 / Dev B : vues et parcours UI, formulaires, états accessibles, affichage responsive et intégration des données; suivi de l'avancement. E2E navigateur et revue croisée avec Dev A restent à réaliser. |

---

## Bilan de la partie 1

**Points réussis :** Les liens de réinitialisation et de vérification expirent et sont stockés sous forme hachée; les commandes sont protégées par des contrôles de statut et leur historique est conservé. Les vues de la partie 1 sont intégrées aux parcours de l'application. Le test ciblé de sécurité et les vérifications locales indiquées ci-dessus passent.

**Difficultés principales :** L'e-mail est simulé en local et nécessite l'ouverture manuelle du journal protégé. La couverture automatisée n'inclut pas encore les demandes inconnues, la limite de requêtes ni le refus HTTP 403. La journalisation des suppressions de produits et des changements de rôle reste à implémenter; les tests navigateur avec le binôme et la revue croisée ne sont pas encore réalisés.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Proposition à valider ensemble : un jeton temporaire et à usage unique limite les conséquences d'un lien intercepté; conserver uniquement son empreinte évite d'exposer directement le secret si la base est divulguée.

**Points à reprendre avec l'enseignant :** Confirmer le périmètre attendu du journal d'audit (changements de rôle et suppressions de produits), les preuves exigées pour la démonstration E2E et la stratégie d'envoi d'e-mails hors environnement local.
