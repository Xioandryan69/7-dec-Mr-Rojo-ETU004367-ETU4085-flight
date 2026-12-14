# Gestion de papeterie — FlightPHP

Application MVC FlightPHP de gestion d'une papeterie : catalogue, clients,
produits, paniers, commandes, rôles et tableau de bord. Les données sont
stockées dans SQLite.

## Prérequis

- PHP 8.1 ou supérieur avec les extensions `pdo_sqlite`, `mbstring` et
  `session`
- Composer
- SQLite 3 (facultatif pour l'administration directe de la base)

## Installation

Depuis la racine du dépôt :

```bash
composer install
```

Si les dossiers de données ne sont pas présents, créer puis initialiser la
base SQLite :

```bash
mkdir -p database
touch database/papeterie.sqlite
sqlite3 database/papeterie.sqlite < database/schema.sql
sqlite3 database/papeterie.sqlite < database/seed.sql
```

Alternative sans l'utilitaire `sqlite3` :

```bash
php -r '$db = new PDO("sqlite:database/papeterie.sqlite"); $db->exec(file_get_contents("database/schema.sql")); $db->exec(file_get_contents("database/seed.sql"));'
```

L'application utilise `database/papeterie.sqlite` via
`app/config.php` et `app/bootstrap.php`. Ne supprimez pas ce fichier pendant
une démonstration en cours.

## Lancement

### Serveur PHP intégré

```bash
php -S 127.0.0.1:8000 -t public public/index.php
```

Puis ouvrir <http://127.0.0.1:8000/>.

### Apache

Pointez le `DocumentRoot` vers `public/` et activez les réécritures si Apache
est configuré avec un VirtualHost. Exemple minimal :

```apache
<VirtualHost *:80>
    DocumentRoot "/chemin/vers/projet/public"

    <Directory "/chemin/vers/projet/public">
        AllowOverride All
        Require all granted
        RewriteEngine On
        RewriteCond %{REQUEST_FILENAME} !-f
        RewriteCond %{REQUEST_FILENAME} !-d
        RewriteRule ^ index.php [QSA,L]
    </Directory>
</VirtualHost>
```

Si la sous-route est préfixée par un dossier, ajuster dans `app/views/layout/header.php`
la variable `$baseUrl` ou utiliser un VirtualHost dont la racine est
`public/`.

## Comptes de démonstration

Tous les comptes semés utilisent le mot de passe `password`.

| Rôle | Adresse e-mail | Mot de passe |
| --- | --- | --- |
| Administrateur | `admin@papeterie.mg` | `password` |
| Gestionnaire | `gestionnaire@papeterie.mg` | `password` |
| Utilisateur | `employe@papeterie.mg` | `password` |

Pour créer un visiteur, utiliser la page `/register`. L'inscription crée un
compte avec le rôle utilisateur.

## Envoi des e-mails en développement

L'application n'envoie pas de courriels par SMTP en mode local. Le service
`MailerService` écrit les liens de réinitialisation du mot de passe et de
vérification d'adresse dans `storage/logs/mails.log`. Après avoir déclenché
l'action correspondante dans l'application, consulter ce fichier localement
pour récupérer le lien et poursuivre le parcours dans le navigateur.

Ces liens contiennent des jetons temporaires utilisables une seule fois.
Ne partagez pas et ne publiez pas le journal; il est ignoré par Git via
`storage/logs/*.log`. Pour un déploiement, remplacer l'envoi simulé par un
transport e-mail adapté et ne pas journaliser les liens contenant les jetons.

## Structure utile

```text
app/controllers/    contrôleurs FlightPHP
app/services/       validation, authentification et logique applicative
app/repositories/   accès SQLite
app/views/          vues PHP
public/css/         feuilles de style
public/js/          scripts navigateur
database/schema.sql schéma SQLite
database/seed.sql   données de démonstration
documentation/      suivi, maquettes et rapports de tests
```

## Vérifications rapides

```bash
php -l public/index.php
php -l app/routes.php
php -r '$db=new PDO("sqlite:database/papeterie.sqlite"); echo $db->query("PRAGMA integrity_check")->fetchColumn();'
```

Consulter [la campagne de tests](documentation/campagne-tests.md) avant la
démonstration finale.
