---

### Partage des tâches restantes entre les 2 personnes (ETU 1 & ETU 2)

Voici une répartition équilibrée des tâches restantes pour finaliser le projet et réussir l'étape 10 :

#### Membre 1 — ETU004367 (Backend, logique métier & intégration)
* **Contrôle d'appartenance des commandes :** vérifier si un `Utilisateur` peut modifier/consulter uniquement ses commandes (et bloquer toute modification de lignes d'une commande qui ne lui appartient pas).
* **Suppression définitive (si prévue) :** décider et implémenter la suppression définitive réservée à l'`Administrateur` (ou documenter formellement le choix de conservation via `deleted_at` avec l'enseignant).
* **Uniformisation des chemins d'assets & JS :** harmoniser les liens CSS/JS (`/css/...`, `/js/...` vs `/flight-mvc-validation-skeleton/public/...`) dans les vues (`login.php`, `register.php`, `clients/*`, `commandes/*`, `errors/*`) et vérifier l'exécution de `validation-ajax.js` et `form-submit.js`.
* **Fil d'Ariane & retours UI :** ajouter un fil d'Ariane simple sur les écrans de détail et de formulaire (`clients/show`, `clients/form`, `produits/show`, `commandes/show`).

#### Membre 2 — ETU004085 (Documentation, tests, qualité visuelle & démo)
* **Mise à jour du `README.md` :** écrire les instructions d'installation, de lancement (`php -S` ou configuration Apache/`.htaccess`), d'initialisation SQLite (`schema.sql` + `seed.sql`) et la liste des comptes de démonstration.
* **Documentation & maquettes (Étapes 8, 9 et 10) :** ajouter au dépôt les maquettes/captures d'écran, la charte graphique synthétique et compléter la note de recherche avec les sources.
* **Campagne de tests :**
  * Tester la non-modification du rôle depuis `/profile`.
  * Tester le bouton « retour » du navigateur et le rafraîchissement sur les formulaires/listes.
  * Vérifier le contraste des textes et tester le parcours « prendre une commande » avec une personne extérieure au binôme.
  * Mesurer le temps de requête/filtrage sur un volume important de lignes (ex. 10 000 lignes) si demandé.
* **Préparation de la démonstration :** dérouler le scénario complet des 8 étapes de l'Étape 10 à deux et vérifier l'état propre du dépôt Git.