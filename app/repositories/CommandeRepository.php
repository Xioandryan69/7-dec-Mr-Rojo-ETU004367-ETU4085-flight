<?php
class CommandeRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function createMultipleOrder(int $clientId, ?int $userId, array $items): array
    {
        if (empty($items)) {
            throw new RuntimeException("Le panier est vide.");
        }

        $this->pdo->beginTransaction();
        try {
            $numero = 'CMD-' . date('Y') . '-' . str_pad((string)random_int(1, 99999), 5, '0', STR_PAD_LEFT);
            $stmtCmd = $this->pdo->prepare("
                INSERT INTO Commande (numero_commande, client_id, user_id, statut, total_ttc)
                VALUES (:num, :cid, :uid, 'VALIDEE', 0)
            ");
            $stmtCmd->execute([
                ':num' => $numero,
                ':cid' => $clientId,
                ':uid' => $userId,
            ]);
            $commandeId = (int)$this->pdo->lastInsertId();

            $totalTtc = 0.0;
            $stmtProd = $this->pdo->prepare("SELECT id, libelle, prix_unitaire, stock FROM Produit WHERE id = :id AND deleted_at IS NULL");
            $stmtLigne = $this->pdo->prepare("
                INSERT INTO LigneCommande (commande_id, produit_id, quantite, prix_unitaire, sous_total)
                VALUES (:cid, :pid, :qte, :pu, :st)
            ");
            $stmtStock = $this->pdo->prepare("UPDATE Produit SET stock = stock - :qte WHERE id = :pid");

            foreach ($items as $item) {
                $pid = (int)$item['produit_id'];
                $qte = (int)$item['quantite'];
                if ($qte <= 0) continue;

                $stmtProd->execute([':id' => $pid]);
                $prod = $stmtProd->fetch();
                if (!$prod) {
                    throw new RuntimeException("Produit #{$pid} introuvable.");
                }
                if ((int)$prod['stock'] < $qte) {
                    throw new RuntimeException("Stock insuffisant pour « {$prod['libelle']} » (disponible : {$prod['stock']}).");
                }

                $pu = (float)$prod['prix_unitaire'];
                $sousTotal = $pu * $qte;
                $totalTtc += $sousTotal;

                $stmtLigne->execute([
                    ':cid' => $commandeId,
                    ':pid' => $pid,
                    ':qte' => $qte,
                    ':pu' => $pu,
                    ':st' => $sousTotal,
                ]);

                $stmtStock->execute([':qte' => $qte, ':pid' => $pid]);
            }

            $this->pdo->prepare("UPDATE Commande SET total_ttc = :tot WHERE id = :id")
                      ->execute([':tot' => $totalTtc, ':id' => $commandeId]);

            $this->pdo->commit();
            return ['commande_id' => $commandeId, 'numero' => $numero, 'total_ttc' => $totalTtc];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function getRecentOrders(int $limit = 10): array
    {
        $sql = "
            SELECT c.*, cl.nom AS client_nom, cl.prenom AS client_prenom
            FROM Commande c
            INNER JOIN Client cl ON cl.id = c.client_id
            WHERE c.deleted_at IS NULL
            ORDER BY c.date_commande DESC
            LIMIT :lim
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    public function getActiveClients(): array
    {
        return $this->pdo->query("
            SELECT id, nom, prenom
            FROM Client
            WHERE deleted_at IS NULL
            ORDER BY nom ASC, prenom ASC
        ")->fetchAll();
    }

    public function getActiveProduits(): array
    {
        return $this->pdo->query("
            SELECT id, reference, libelle, prix_unitaire, stock
            FROM Produit
            WHERE deleted_at IS NULL
            ORDER BY libelle ASC
        ")->fetchAll();
    }

    public function countFiltered(string $search = '', string $statut = ''): int
    {
        [$whereSql, $params] = $this->buildOrderWhere($search, $statut);
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM Commande cmd
            INNER JOIN Client c ON c.id = cmd.client_id
            {$whereSql}
        ");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function findPaginated(int $limit, int $offset, string $search = '', string $statut = ''): array
    {
        [$whereSql, $params] = $this->buildOrderWhere($search, $statut);
        $sql = "
            SELECT
                cmd.id,
                cmd.numero_commande,
                cmd.client_id,
                c.nom AS client_nom,
                c.prenom AS client_prenom,
                cmd.statut,
                cmd.total_ttc,
                cmd.date_commande,
                COUNT(lc.id) AS nb_lignes
            FROM Commande cmd
            INNER JOIN Client c ON c.id = cmd.client_id
            LEFT JOIN LigneCommande lc ON lc.commande_id = cmd.id
            {$whereSql}
            GROUP BY cmd.id
            ORDER BY cmd.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function createOrderWithLines(int $clientId, ?int $userId, array $items): array
    {
        $lines = [];
        foreach ($items as $item) {
            $lines[] = [
                'produit_id' => (int)($item['produit_id'] ?? 0),
                'quantite' => (int)($item['quantite'] ?? 0),
            ];
        }
        return $this->createMultipleOrder($clientId, $userId, $lines);
    }

    private function buildOrderWhere(string $search, string $statut): array
    {
        $where = ["cmd.deleted_at IS NULL"];
        $params = [];

        if ($search !== '') {
            $where[] = "(cmd.numero_commande LIKE :q OR c.nom LIKE :q OR c.prenom LIKE :q)";
            $params[':q'] = '%' . $search . '%';
        }
        if ($statut !== '') {
            $where[] = "cmd.statut = :statut";
            $params[':statut'] = $statut;
        }

        return ['WHERE ' . implode(' AND ', $where), $params];
    }
}