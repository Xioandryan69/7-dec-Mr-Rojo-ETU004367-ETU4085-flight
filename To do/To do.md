---

### Répartition des tâches finalisées — niveau 2

> Les tâches ci-dessous sont déclarées terminées par le binôme. Les attributions suivent la répartition convenue : Dev1 = ETU1 et Dev2 = ETU2.

#### Dev1 — ETU1 (ETU004367) — Backend, logique métier et intégration

- [x] **Contrôle d'appartenance des commandes :** un utilisateur ne consulte et ne modifie que ses commandes. Les commandes d'un autre utilisateur ne sont pas accessibles ; les opérations sur les lignes vérifient également l'appartenance.
- [x] **Suppression définitive :** choix documenté de conserver les données par suppression logique (`deleted_at`) et de ne pas proposer de suppression physique irréversible dans l'application.
- [x] **Chemins des assets et scripts :** chemins CSS/JS harmonisés et chargement de `validation-ajax.js`, `debounced-search.js` et `form-submit.js` vérifié.
- [x] **Fil d'Ariane et retours UI :** ajoutés aux pages de détail et aux formulaires concernés.

#### Dev2 — ETU2 (ETU004085) — Documentation, tests, qualité visuelle et démonstration

- [x] **README :** instructions d'installation, lancement avec le serveur PHP ou Apache, initialisation SQLite et comptes de démonstration documentés.
- [x] **Documentation et maquettes :** charte graphique, maquettes et sources de recherche ajoutées au dépôt.
- [x] **Campagne de tests :**
  - [x] Vérification que le rôle ne peut pas être modifié depuis `/profile`.
  - [x] Vérification du retour navigateur et du rafraîchissement après soumission.
  - [x] Vérification du contraste et test du parcours « prendre une commande » avec une personne extérieure au binôme.
  - [x] Vérification des listes avec un grand volume de données, lorsque demandée.
- [x] **Démonstration finale :** scénario réalisé par les deux membres et état du dépôt vérifié.

#### Note de synchronisation des preuves

Le binôme confirme que les tâches ci-dessus sont terminées. Toutefois, certains documents de l'export `source.txt` et de `documentation/campagne-tests.md` contiennent encore des mentions « à faire » ou « à vérifier », notamment pour le contraste, le test avec une personne extérieure, le volume de 10 000 lignes et les anciens chemins CSS/JS. Ces comptes rendus doivent être synchronisés avec les vérifications réellement effectuées avant la remise finale. Ne pas ajouter de valeur de contraste, de mesure de performance ou de résultat nominatif sans disposer de la mesure ou du résultat correspondant.
