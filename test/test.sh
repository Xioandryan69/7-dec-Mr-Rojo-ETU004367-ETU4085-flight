# 1. Connexion avec employe@papeterie.mg (user_id = 3, mot de passe = password)
curl -i -c cookies_emp.txt -X POST http://localhost:8000/login \
  -d "email=employe@papeterie.mg&password=password"

# Test 1 — Consultation GET /commandes/2 (commande appartenant à user_id = 2)
# Attendu : HTTP/1.1 404 Not Found
curl -i -b cookies_emp.txt http://localhost:8000/commandes/2

# Test 2 — Modification / suppression sur la commande d'un autre utilisateur (id = 2, ligne id = 3)
# Attendu : HTTP/1.1 403 Forbidden
curl -i -b cookies_emp.txt -X POST http://localhost:8000/commandes/2/lignes/3 -d "quantite=10"
curl -i -b cookies_emp.txt -X POST http://localhost:8000/commandes/2/lignes/3/delete

# Vérification SQLite : total_ttc de commande id=2 inchangé (140000) et ligne id=3 intacte (quantite=5)
sqlite3 ../database/papeterie.sqlite "SELECT id, numero_commande, user_id, statut, total_ttc FROM Commande WHERE id = 2;"
sqlite3 ../database/papeterie.sqlite "SELECT id, commande_id, produit_id, quantite, sous_total FROM LigneCommande WHERE id = 3;"

# Test 3 — Modification sur sa propre commande (CMD-2026-0001, id = 1, user_id = 3, ligne id = 1)
# Exemple : passer la quantité de la ligne 1 (PAP-001 à 4500 Ar) de 2 à 4 -> sous_total = 18000, total_ttc = 18000 + 4500 = 22500
curl -i -b cookies_emp.txt -X POST http://localhost:8000/commandes/1/lignes/1 -d "quantite=4"

# Vérification SQLite après Test 3
sqlite3 ../database/papeterie.sqlite "SELECT id, commande_id, produit_id, quantite, sous_total FROM LigneCommande WHERE commande_id = 1;"
sqlite3 ../database/papeterie.sqlite "SELECT id, numero_commande, total_ttc FROM Commande WHERE id = 1;"