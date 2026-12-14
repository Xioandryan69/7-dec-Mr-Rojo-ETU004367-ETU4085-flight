# 📋 To-Do List : Avancement 3 - Partie 1 (Travail en Parallèle)

**Objectif :** Répartir efficacement les tâches de la Partie 1 de l'Avancement 3 entre deux développeurs (**Dev A** et **Dev B**) afin d'avancer en parallèle sans bloquer le flux de travail ni créer de conflits de fusion (merge conflicts).

---

## 🤝 Phase 0 : Synchronisation Initiale (15-30 min - Ensemble)

Avant de coder séparément, validez ces points ensemble :

- [ ] **Git & Branches :** Créer une branche dédiée pour chacun à partir de `develop` (ex: `feature/av3-p1-devA` et `feature/av3-p1-devB`).
- [ ] **Contrat d'interface / Modèles de données :** Définir ensemble la structure des données (JSON, schémas BDD, props ou signatures de fonctions) pour que les deux parties s'emboîtent parfaitement.
- [ ] **Fichiers partagés :** Identifier les fichiers communs (ex: routes, configuration) pour éviter de les modifier simultanément.

---

## 👨‍💻 Développeur A (Focus : Logique Métier / Backend / Données)

**Affectation dans ce dépôt :** Développeur A correspond au développeur 1 (ETU004367), conformément aux suivis d'avancement du projet. L'avancement visible dans le dépôt est résumé ci-dessous; cela ne certifie pas les revues ou validations qui nécessitent la participation du binôme.

*Responsable du traitement des données, de l'API ou des services principaux.*

1.  **Architecture & Setup :** Initialiser les fichiers de service/contrôleur nécessaires pour cette partie.
2.  **Gestion des données :** Implémenter les modèles, requêtes ou fonctions de manipulation des données.
3.  **Logique principale (Partie 1) :** Développer les règles métier et le traitement central.
4.  **Gestion des erreurs & Validation :** Ajouter les vérifications d'entrées et le renvoi de codes d'erreur clairs.
5.  **Tests unitaires / Mock :** Tester les endpoints ou fonctions indépendamment (ex: Postman, Jest, Pytest) et fournir un exemple de réponse (mock) au Dev B.

**État constaté pour le développeur 1 :** Architecture MVC, modèles SQLite et règles métier sont implémentés. La Partie 1 comprend les jetons de réinitialisation/vérification e-mail, l'audit, les transitions et l'historique de statut des commandes. Le dépôt valide les entrées de commande (client actif, produit et quantité entiers positifs, au moins une ligne), regroupe les lignes par produit, met à jour le stock et annule toute l'opération sur erreur. Le test ciblé est `tests/security_part1_test.php`; il couvre les jetons expirés, consommés et remplacés, la rédaction des secrets de l'audit, la validation du formulaire, les droits de transition et le rollback de commande/stock. Vérifications locales réussies avec PHP 8.3. Les essais navigateur et la revue d'intégration avec le développeur B restent à faire dans le cadre du binôme.

**Contrat de données à l'intégration :** le formulaire POST `/commandes` envoie `client_id` et deux tableaux indexés `produit_id[]`, `quantite[]`. Le dépôt renvoie `['commande_id' => int, 'numero' => string, 'total_ttc' => float]`; en cas d'entrée incorrecte, il lève `InvalidArgumentException`, et en cas de client/produit/stock manquant, `RuntimeException`. Le contrôleur transforme le succès en flash puis redirection vers `/commandes`; il réaffiche le formulaire avec un message en cas d'erreur.

**Exemples de réponse et contrat UI :** voir [`documentation/contrat-backend-dev-a.md`](../documentation/contrat-backend-dev-a.md). Le test crée également une commande réussie dans une base SQLite en mémoire, vérifie son total et son stock, puis construit un exemple à partir du résultat réel du dépôt.

---

## 👩‍💻 Développeur B (Focus : Interface / Frontend / Intégration)

*Responsable de l'affichage, de l'expérience utilisateur et de la liaison avec les services.*

- [x] **Structure UI / Composants :** Vues des parcours inscription, mot de passe oublié/réinitialisé, vérification e-mail, journal d'audit et commandes intégrées aux layouts existants.
- [x] **Intégration Visuelle :** Parcours commandes harmonisé avec le thème Kibo; navigation, panier et formulaires adaptés aux petits écrans.
- [x] **Gestion d'état & Formulaires :** Validation client des commandes et du nouveau mot de passe; validation serveur AJAX d'inscription avec retours accessibles.
- [x] **Connexion aux données (Mock -> Réel) :** Catalogue, journal et commandes reliés aux données réelles via les routes et réponses existantes.
- [x] **Gestion des états UI :** Chargement, panier vide, erreurs réseau/métier, succès et absence de clients/produits explicités dans l'interface.

**État constaté pour le développeur B :** Le développeur B a intégré et complété les parcours UI de la Partie 1 (formulaires, états accessibles, responsive et liaison aux données réelles). Les essais E2E dans un navigateur et la revue croisée avec le développeur A restent à faire ensemble.

---

## 🔄 Phase Finale : Intégration & Revue (Ensemble)

Une fois les tâches individuelles terminées :

- [ ] **Pull Requests (PR) :** Ouvrir les PR respectives et faire une revue de code croisée (Dev A relit Dev B, et vice-versa).
- [ ] **Résolution des conflits :** Fusionner les deux branches dans `develop` (ou branche d'intégration `feature/avancement-3`).
- [ ] **Tests de bout en bout (E2E) :** Vérifier ensemble que le parcours complet de la Partie 1 fonctionne sans bug.
- [ ] **Mise à jour du suivi :** Cocher les éléments terminés et préparer le découpage de la **Partie 2**.

---

### 💡 Notes / Blocages éventuels

*Notez ici les dépendances critiques ou les points à clarifier rapidement :*

- *Note 1 : ...*
- *Note 2 : ...*

**Vérification technique locale :** `php -d zend.assertions=1 -d assert.exception=1 tests/security_part1_test.php`, vérifications de syntaxe PHP/JavaScript et `git diff --check` passent. Les branches visibles sont `dev`, `dev-Ny-Avo` et `main`; les changements préexistants non commités ont été conservés et aucun changement n'a été commité dans le cadre de cette complétion. Les essais E2E et la revue croisée restent en attente du binôme.
