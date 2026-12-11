# Sources de recherche

## Documentation officielle utilisée

- PHP : https://www.php.net/manual/fr/
- PHP PDO SQLite : https://www.php.net/manual/fr/ref.pdo-sqlite.php
- Password Hashing PHP : https://www.php.net/manual/fr/function.password-hash.php
- FlightPHP : https://flightphp.com/
- SQLite : https://www.sqlite.org/docs.html
- SQLite Foreign Keys : https://www.sqlite.org/foreignkeys.html
- Bootstrap : https://getbootstrap.com/docs/
- MDN HTTP, formulaires et navigation : https://developer.mozilla.org/fr/docs/Web/HTTP
- WCAG / Contrast : https://www.w3.org/WAI/WCAG22/Understanding/

## Notions mises en œuvre

- Sessions PHP pour conserver l'identité serveur après connexion.
- Hachage et vérification des mots de passe avec `password_hash()` et
  `password_verify()`.
- Autorisation par rôle sur les routes FlightPHP.
- Requêtes préparées PDO pour éviter les injections SQL.
- `PRAGMA foreign_keys` pour appliquer les relations SQLite.
- Transactions SQLite pour créer une commande et ses lignes atomiquement.
- Pagination `LIMIT`/`OFFSET` pour limiter les données envoyées.
- Redirection après traitement (PRG) pour éviter les doubles soumissions
  liées à Rafraîchir.
