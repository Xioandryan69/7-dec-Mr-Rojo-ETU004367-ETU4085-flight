# Contrat backend — Développeur A (ETU004367)

Cette note décrit les formats de requête et de réponse utiles à l'intégration des vues par le développeur B. Les routes de pages utilisent le modèle PRG (POST puis redirection). Les jetons e-mail et mot de passe restent secrets et ne sont jamais inclus dans les détails d'audit.

## Commande interne

`POST /commandes` reçoit `client_id`, `produit_id[]` et `quantite[]` avec des indices concordants. La commande requiert une adresse e-mail vérifiée. Les validations serveur imposent un client actif, au moins une ligne, des identifiants et quantités entiers positifs, des produits actifs et un stock suffisant. Les lignes répétées d'un même produit sont fusionnées. L'écriture de la commande, de ses lignes et du stock est atomique.

Le dépôt `CommandeRepository::createOrderWithLines()` retourne :

```php
[
    'commande_id' => 42,
    'numero' => 'CMD-2026-12345',
    'total_ttc' => 12500.0,
]
```

Le contrôleur redirige vers `/commandes` avec un flash :

```php
['type' => 'success', 'message' => 'Commande enregistrée et stock mis à jour.']
```

En cas d'erreur, il rend `commandes/create` avec `error`, `clients` et `produits`. Exemple :

```php
['error' => 'Stock insuffisant pour « Cahier A4 » (disponible : 3).']
```

## Validation inscription (JSON)

`POST /api/validate/register` reçoit les champs du formulaire. Exemple d'erreur :

```json
{
  "ok": false,
  "errors": {"email": "L'email n'est pas valide (ex: nom@domaine.com)."},
  "values": {"nom": "Ada", "prenom": "Rabe", "email": "invalide", "telephone": "0341234567"}
}
```

Le champ mot de passe n'est jamais renvoyé dans `values`. Pour une requête valide, `ok` vaut `true`, chaque champ de `errors` est vide et `values` contient les valeurs nettoyées.

## États de commande

| Transition | Rôles autorisés |
| --- | --- |
| `EN_COURS` → `VALIDEE` | Gestionnaire, Administrateur |
| `EN_COURS` → `ANNULEE` | Utilisateur propriétaire, Gestionnaire, Administrateur |
| `VALIDEE` → `LIVREE` | Gestionnaire, Administrateur |
| `VALIDEE` → `ANNULEE` | Gestionnaire, Administrateur |

Le détail `GET /commandes/{id}` fournit `commande`, `lignes`, `statusHistory`, `allowedNextStatuses` et les indicateurs `canEditLines`/`canManage`. Une commande d'un autre utilisateur n'est pas révélée à un utilisateur simple.

## Vérification locale

Le test autonome est `php -d zend.assertions=1 -d assert.exception=1 tests/security_part1_test.php`. Il couvre les jetons, la validation, l'audit, les transitions et la création/annulation atomique d'une commande. La livraison d'e-mail locale écrit les liens dans `storage/logs/mails.log`; un transport réel devra être configuré pour la mise en production.
