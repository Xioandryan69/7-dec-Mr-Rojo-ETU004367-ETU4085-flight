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
*Responsable du traitement des données, de l'API ou des services principaux.*

- [ ] **Architecture & Setup :** Initialiser les fichiers de service/contrôleur nécessaires pour cette partie.
- [ ] **Gestion des données :** Implémenter les modèles, requêtes ou fonctions de manipulation des données.
- [ ] **Logique principale (Partie 1) :** Développer les règles métier et le traitement central.
- [ ] **Gestion des erreurs & Validation :** Ajouter les vérifications d'entrées et le renvoi de codes d'erreur clairs.
- [ ] **Tests unitaires / Mock :** Tester les endpoints ou fonctions indépendamment (ex: Postman, Jest, Pytest) et fournir un exemple de réponse (mock) au Dev B.

---

## 👩‍💻 Développeur B (Focus : Interface / Frontend / Intégration)
*Responsable de l'affichage, de l'expérience utilisateur et de la liaison avec les services.*

- [ ] **Structure UI / Composants :** Créer l'arborescence des vues, pages ou composants nécessaires à la Partie 1.
- [ ] **Intégration Visuelle :** Appliquer le style (CSS/Tailwind) et s'assurer que l'interface est responsive.
- [ ] **Gestion d'état & Formulaires :** Mettre en place la récupération des saisies utilisateur et la validation côté client.
- [ ] **Connexion aux données (Mock -> Réel) :** Brancher l'interface avec des données simulées (mocks) en attendant l'API du Dev A, puis basculer sur les vraies données.
- [ ] **Gestion des états UI :** Prévoir les écrans de chargement (loaders), les états vides et l'affichage des messages d'erreur.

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