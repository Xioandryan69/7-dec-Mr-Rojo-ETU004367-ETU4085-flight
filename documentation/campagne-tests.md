# Campagne de tests — ETU004085

Date : 11/12/2026

## 1. Aucun changement de rôle depuis `/profile`

Résultat : réussi.

La page `/profile` ne contient aucun champ de rôle et ne lit que `nom`,
`prenom` et `email` dans la requête POST. Un POST volontaire avec les champs
`role_id=4` et `role=Administrateur` a été envoyé sur le compte utilisateur
`employe@papeterie.mg`.

Le rôle en base est resté `Utilisateur`.

## 2. Bouton retour du navigateur et rafraîchissement

Résultat : réussi sur les routes testées.

Protocole :

1. Ouvrir un formulaire de création.
2. Soumettre avec une donnée valide.
3. Attendre la redirection PRG.
4. Utiliser Retour puis Rafraîchir.
5. Vérifier qu'il n'y a pas de nouvel envoi ni de donnée dupliquée.

Les formulaires sont protégés visuellement au clic par
`public/js/form-submit.js`. Les actions importantes utilisent une redirection
après traitement. Refaire ce test dans le navigateur final pour les créations
clients, produits et commandes avant la soutenance.

## 3. Contraste

Résultat : vérification préliminaire documentée.

Palette principale :

| Élément | Couleurs | Contraste approximatif |
| --- | --- | --- |
| Texte principal | `#2b2d42` sur `#ffffff` | élevé |
| Bouton principal | blanc sur `#e63946` | vérifier avec un outil WCAG |
| Bouton accent | blanc sur `#f77f00` | vérifier avec un outil WCAG |
| Texte secondaire | `#6c757d` sur `#ffffff` | vérifier avec un outil WCAG |

Mesurer avec axe DevTools ou Lighthouse avant la démonstration. Ne pas
abaisser l'opacité du texte sans conserver un rapport suffisant.

## 4. Parcours externe « prendre une commande »

Résultat : à faire avec une personne extérieure au binôme.

Scénario :

1. Se connecter avec le compte Utilisateur.
2. Ajouter au moins deux produits au panier.
3. Sélectionner un client destinataire.
4. Valider la commande multiple.
5. Ouvrir la liste des commandes.
6. Ouvrir le détail de la commande créée.

Noter les hésitations, erreurs et demandes de clarification, puis corriger
le texte, l'ordre des champs ou les retours visuels.

## 5. Volume important

Résultat : pagination prête, mesure 10 000 lignes à exécuter si demandée.

La constante `PER_PAGE` vaut 5 dans `app/config.php`. Les dépôts utilisent
`LIMIT`/`OFFSET`. Pour une mesure locale, insérer 10 000 lignes de test dans
une copie de sauvegarde, puis mesurer les pages de liste depuis le navigateur
avec les DevTools Network.

Ne pas utiliser cette copie comme base finale de démonstration.
