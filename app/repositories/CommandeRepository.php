<?php
class CommandeRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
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
        [$whereSql, $params] = $this->buildWhere($search, $statut);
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
        [$whereSql, $params] = $this->buildWhere($search, $statut);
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

    public function createOrderWithLines(int $clientId, ?int $userId, array $items): int
    {
        $this->pdo->beginTransaction();
        try {
            $totalTtc = 0.0;
            $preparedLines = [];

            $prodStmt = $this->pdo->prepare("
                SELECT id, libelle, prix_unitaire, stock
                FROM Produit
                WHERE id = :id AND deleted_at IS NULL
                LIMIT 1
            ");

            foreach ($items as $item) {
                $prodId = (int)($item['produit_id'] ?? 0);
                $qty = (int)($item['quantite'] ?? 0);
                if ($prodId <= 0 || $qty <= 0) {
                    continue;
                }

                $prodStmt->execute([':id' => $prodId]);
                $prod = $prodStmt->fetch();
                if (!$prod) {
                    throw new RuntimeException("Produit introuvable (#{$prodId}).");
                }
                if ((int)$prod['stock'] < $qty) {
                    throw new RuntimeException("Stock insuffisant pour « {$prod['libelle']} » (disponible : {$prod['stock']}).");
                }

                $unitPrice = (float)$prod['prix_unitaire'];
                $sousTotal = $unitPrice * $qty;
                $totalTtc += $sousTotal;

                $preparedLines[] = [
                    'produit_id' => $prodId,
                    'quantite' => $qty,
                    'prix_unitaire' => $unitPrice,
                    'sous_total' => $sousTotal,
                ];
            }

            if (empty($preparedLines)) {
                throw new InvalidArgumentException("Ajoutez au moins un article avec une quantité supérieure à 0.");
            }

            $numero = 'CMD-' . date('Ymd-His') . '-' . random_int(10, 99);

            $insCmd = $this->pdo->prepare("
                INSERT INTO Commande (numero_commande, client_id, user_id, statut, total_ttc)
                VALUES (:numero, :client_id, :user_id, 'VALIDEE', :total_ttc)
            ");
            $insCmd->execute([
                ':numero' => $numero,
                ':client_id' => $clientId,
                ':user_id' => $userId,
                ':total_ttc' => $totalTtc,
            ]);
            $commandeId = (int)$this->pdo->lastInsertId();

            $insLine = $this->pdo->prepare("
                INSERT INTO LigneCommande (commande_id, produit_id, quantite, prix_unitaire, sous_total)
                VALUES (:commande_id, :produit_id, :quantite, :prix_unitaire, :sous_total)
            ");

            $updStock = $this->pdo->prepare("
                UPDATE Produit
                SET stock = stock - :qty, updated_at = CURRENT_TIMESTAMP
                WHERE id = :produit_id
            ");

            foreach ($preparedLines as $line) {
                $insLine->execute([
                    ':commande_id' => $commandeId,
                    ':produit_id' => $line['produit_id'],
                    ':quantite' => $line['quantite'],
                    ':prix_unitaire' => $line['prix_unitaire'],
                    ':sous_total' => $line['sous_total'],
                ]);

                $updStock->execute([
                    ':qty' => $line['quantite'],
                    ':produit_id' => $line['produit_id'],
                ]);
            }

            $this->pdo->commit();
            return $commandeId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function buildWhere(string $search, string $statut): array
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