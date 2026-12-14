<?php
class CommandeRepository
{
    private PDO $pdo;
    private OrderStatusHistoryModel $statusHistory;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->statusHistory = new OrderStatusHistoryModel($pdo);
    }

    public function createMultipleOrder(int $clientId, ?int $userId, array $items): array
    {
        if ($clientId <= 0) {
            throw new InvalidArgumentException('Veuillez sélectionner un client valide.');
        }
        if (empty($items)) {
            throw new InvalidArgumentException('La commande doit contenir au moins une ligne valide.');
        }

        $normalizedItems = [];
        foreach ($items as $item) {
            if (!is_array($item) || !isset($item['produit_id'], $item['quantite'])
                || filter_var($item['produit_id'], FILTER_VALIDATE_INT) === false
                || filter_var($item['quantite'], FILTER_VALIDATE_INT) === false
                || (int) $item['produit_id'] <= 0 || (int) $item['quantite'] <= 0) {
                throw new InvalidArgumentException('Chaque ligne doit contenir un produit et une quantité entière positive.');
            }
            $productId = (int) $item['produit_id'];
            $normalizedItems[$productId] = ($normalizedItems[$productId] ?? 0) + (int) $item['quantite'];
            if ($normalizedItems[$productId] > 2147483647) {
                throw new InvalidArgumentException('La quantité demandée est trop élevée.');
            }
        }
        if ($normalizedItems === []) {
            throw new InvalidArgumentException('La commande doit contenir au moins une ligne valide.');
        }

        $this->pdo->beginTransaction();
        try {
            $clientStmt = $this->pdo->prepare('SELECT 1 FROM Client WHERE id = :id AND deleted_at IS NULL');
            $clientStmt->execute([':id' => $clientId]);
            if (!$clientStmt->fetchColumn()) {
                throw new RuntimeException('Client introuvable ou archivé.');
            }

            $numero = 'CMD-' . date('Y') . '-' . str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT);
            $stmtCmd = $this->pdo->prepare("
                INSERT INTO Commande (numero_commande, client_id, user_id, statut, total_ttc)
                VALUES (:num, :cid, :uid, 'VALIDEE', 0)
            ");
            $stmtCmd->execute([
                ':num' => $numero,
                ':cid' => $clientId,
                ':uid' => $userId,
            ]);
            $commandeId = (int) $this->pdo->lastInsertId();

            $totalTtc = 0.0;
            $stmtProd = $this->pdo->prepare("SELECT id, libelle, prix_unitaire, stock FROM Produit WHERE id = :id AND deleted_at IS NULL");
            $stmtLigne = $this->pdo->prepare("
                INSERT INTO LigneCommande (commande_id, produit_id, quantite, prix_unitaire, sous_total)
                VALUES (:cid, :pid, :qte, :pu, :st)
            ");
            $stmtStock = $this->pdo->prepare("UPDATE Produit SET stock = stock - :qte WHERE id = :pid");

            foreach ($normalizedItems as $pid => $qte) {

                $stmtProd->execute([':id' => $pid]);
                $prod = $stmtProd->fetch();
                if (!$prod) {
                    throw new RuntimeException("Produit #{$pid} introuvable.");
                }
                if ((int) $prod['stock'] < $qte) {
                    throw new RuntimeException("Stock insuffisant pour « {$prod['libelle']} » (disponible : {$prod['stock']}).");
                }

                $pu = (float) $prod['prix_unitaire'];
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
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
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

    public function countFiltered(string $search = '', string $statut = '', ?int $userId = null): int
    {
        [$whereSql, $params] = $this->buildOrderWhere($search, $statut, $userId);
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM Commande cmd
            INNER JOIN Client c ON c.id = cmd.client_id
            {$whereSql}
        ");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function findPaginated(
        int $limit,
        int $offset,
        string $search = '',
        string $statut = '',
        ?int $userId = null
    ): array {
        [$whereSql, $params] = $this->buildOrderWhere($search, $statut, $userId);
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
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function createOrderWithLines(int $clientId, ?int $userId, array $items): array
    {
        $lines = [];
        foreach ($items as $item) {
            $lines[] = [
                'produit_id' => (int) ($item['produit_id'] ?? 0),
                'quantite' => (int) ($item['quantite'] ?? 0),
            ];
        }
        return $this->createMultipleOrder($clientId, $userId, $lines);
    }

    public function findDetailedOrder(int $id, ?int $userId = null): ?array
    {
        $sql = "
            SELECT cmd.*, c.nom AS client_nom, c.prenom AS client_prenom,
                   u.nom AS user_nom, u.prenom AS user_prenom
            FROM Commande cmd
            INNER JOIN Client c ON c.id = cmd.client_id
            LEFT JOIN Users u ON u.id = cmd.user_id
            WHERE cmd.id = :id AND cmd.deleted_at IS NULL
        ";
        $params = [':id' => $id];
        if ($userId !== null) {
            $sql .= " AND cmd.user_id = :user_id";
            $params[':user_id'] = $userId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }

        $linesStmt = $this->pdo->prepare("
            SELECT lc.*, p.reference, p.libelle AS produit_libelle
            FROM LigneCommande lc
            INNER JOIN Produit p ON p.id = lc.produit_id
            WHERE lc.commande_id = :commande_id
            ORDER BY lc.id ASC
        ");
        $linesStmt->execute([':commande_id' => $id]);

        return [
            'commande' => $order,
            'lignes' => $linesStmt->fetchAll(),
        ];
    }

    public function changeStatus(int $id, string $newStatus, ?int $changedByUserId = null, ?string $userRole = null): void
    {
        $validStatuses = ['EN_COURS', 'VALIDEE', 'LIVREE', 'ANNULEE'];
        if (!in_array($newStatus, $validStatuses, true)) {
            throw new InvalidArgumentException('Statut de commande invalide.');
        }

        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("
                SELECT statut
                FROM Commande
                WHERE id = :id AND deleted_at IS NULL
            ");
            $stmt->execute([':id' => $id]);
            $currentStatus = $stmt->fetchColumn();

            if ($currentStatus === false) {
                throw new RuntimeException('Commande introuvable.');
            }

            if ($userRole !== null) {
                (new OrderWorkflowService())->assertTransitionAllowed((string) $currentStatus, $newStatus, $userRole);
            } else {
                $allowedTransitions = [
                    'EN_COURS' => ['VALIDEE', 'ANNULEE'],
                    'VALIDEE' => ['LIVREE', 'ANNULEE'],
                    'LIVREE' => [],
                    'ANNULEE' => [],
                ];
                if (!in_array($newStatus, $allowedTransitions[$currentStatus] ?? [], true)) {
                    throw new DomainException('Cette transition de statut n’est pas autorisée.');
                }
            }

            if ($currentStatus === 'EN_COURS' && $newStatus === 'VALIDEE') {
                $lines = $this->pdo->prepare("
                    SELECT lc.produit_id, lc.quantite, p.libelle, p.stock
                    FROM LigneCommande lc
                    INNER JOIN Produit p ON p.id = lc.produit_id
                    WHERE lc.commande_id = :commande_id
                ");
                $lines->execute([':commande_id' => $id]);
                $orderLines = $lines->fetchAll();
                if ($orderLines === []) {
                    throw new RuntimeException('Une commande sans ligne ne peut pas être validée.');
                }
                $reserveStock = $this->pdo->prepare("
                    UPDATE Produit
                    SET stock = stock - :quantite
                    WHERE id = :produit_id AND stock >= :quantite
                ");
                foreach ($orderLines as $line) {
                    if ((int) $line['stock'] < (int) $line['quantite']) {
                        throw new RuntimeException("Stock insuffisant pour « {$line['libelle']} ».");
                    }
                    $reserveStock->execute([
                        ':quantite' => (int) $line['quantite'],
                        ':produit_id' => (int) $line['produit_id'],
                    ]);
                    if ($reserveStock->rowCount() !== 1) {
                        throw new RuntimeException('Le stock a changé pendant la validation de la commande.');
                    }
                }
            }

            if ($newStatus === 'ANNULEE' && $currentStatus === 'VALIDEE') {
                $restoreStock = $this->pdo->prepare("
                    UPDATE Produit
                    SET stock = stock + :quantite
                    WHERE id = :produit_id
                ");
                $lines = $this->pdo->prepare("
                    SELECT produit_id, quantite
                    FROM LigneCommande
                    WHERE commande_id = :commande_id
                ");
                $lines->execute([':commande_id' => $id]);
                foreach ($lines->fetchAll() as $line) {
                    $restoreStock->execute([
                        ':quantite' => (int) $line['quantite'],
                        ':produit_id' => (int) $line['produit_id'],
                    ]);
                }
            }

            $update = $this->pdo->prepare("
                UPDATE Commande
                SET statut = :statut
                WHERE id = :id AND deleted_at IS NULL
            ");
            $update->execute([':statut' => $newStatus, ':id' => $id]);

            if ($changedByUserId !== null && $changedByUserId > 0) {
                $this->statusHistory->insert(
                    $id,
                    (string) $currentStatus,
                    $newStatus,
                    $changedByUserId
                );
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function buildOrderWhere(string $search, string $statut, ?int $userId = null): array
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
        if ($userId !== null) {
            $where[] = "cmd.user_id = :user_id";
            $params[':user_id'] = $userId;
        }

        return ['WHERE ' . implode(' AND ', $where), $params];
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
        SELECT *
        FROM Commande
        WHERE id = :id AND deleted_at IS NULL
        LIMIT 1
    ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function isOwnedByUser(int $commandeId, int $userId): bool
    {
        $stmt = $this->pdo->prepare("
        SELECT 1
        FROM Commande
        WHERE id = :id AND user_id = :user_id AND deleted_at IS NULL
        LIMIT 1
    ");
        $stmt->execute([
            ':id' => $commandeId,
            ':user_id' => $userId,
        ]);
        return (bool) $stmt->fetchColumn();
    }

    private function assertOrderEditable(int $commandeId, ?int $userId = null): array
    {
        $sql = "SELECT * FROM Commande WHERE id = :id AND deleted_at IS NULL";
        $params = [':id' => $commandeId];
        if ($userId !== null) {
            $sql .= " AND user_id = :user_id";
            $params[':user_id'] = $userId;
        }
        $sql .= " LIMIT 1";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $commande = $stmt->fetch();

        if (!$commande) {
            throw new RuntimeException("Commande introuvable ou accès refusé.");
        }
        if (in_array($commande['statut'], ['LIVREE', 'ANNULEE'], true)) {
            throw new RuntimeException("Impossible de modifier les lignes d'une commande LIVREE ou ANNULEE.");
        }

        return $commande;
    }

    public function recalculateTotalTtc(int $commandeId): float
    {
        $stmt = $this->pdo->prepare("
        SELECT COALESCE(SUM(sous_total), 0)
        FROM LigneCommande
        WHERE commande_id = :commande_id
    ");
        $stmt->execute([':commande_id' => $commandeId]);
        $total = (float) $stmt->fetchColumn();

        $upd = $this->pdo->prepare("
        UPDATE Commande
        SET total_ttc = :total_ttc
        WHERE id = :id AND deleted_at IS NULL
    ");
        $upd->execute([
            ':total_ttc' => $total,
            ':id' => $commandeId,
        ]);

        return $total;
    }

    public function addOrIncrementLine(int $commandeId, int $produitId, int $quantite, ?int $userId = null): float
    {
        if ($quantite <= 0) {
            throw new InvalidArgumentException("La quantité doit être supérieure à 0.");
        }

        $this->pdo->beginTransaction();
        try {
            $commande = $this->assertOrderEditable($commandeId, $userId);

            $prodStmt = $this->pdo->prepare("
            SELECT id, libelle, prix_unitaire, stock
            FROM Produit
            WHERE id = :id AND deleted_at IS NULL
        ");
            $prodStmt->execute([':id' => $produitId]);
            $prod = $prodStmt->fetch();
            if (!$prod) {
                throw new RuntimeException("Produit introuvable.");
            }

            // Si la commande est déjà VALIDEE, le stock a déjà été décrémenté à la validation
            $shouldAdjustStock = ($commande['statut'] === 'VALIDEE');
            if ($shouldAdjustStock && (int) $prod['stock'] < $quantite) {
                throw new RuntimeException("Stock insuffisant pour « {$prod['libelle']} ».");
            }

            $prixUnitaire = (float) $prod['prix_unitaire'];

            $existingStmt = $this->pdo->prepare("
            SELECT id, quantite, prix_unitaire
            FROM LigneCommande
            WHERE commande_id = :commande_id AND produit_id = :produit_id
            LIMIT 1
        ");
            $existingStmt->execute([
                ':commande_id' => $commandeId,
                ':produit_id' => $produitId,
            ]);
            $existing = $existingStmt->fetch();

            if ($existing) {
                $newQty = (int) $existing['quantite'] + $quantite;
                $puLigne = (float) $existing['prix_unitaire'];
                $sousTotal = $newQty * $puLigne;

                $updLigne = $this->pdo->prepare("
                UPDATE LigneCommande
                SET quantite = :quantite, sous_total = :sous_total
                WHERE id = :id AND commande_id = :commande_id
            ");
                $updLigne->execute([
                    ':quantite' => $newQty,
                    ':sous_total' => $sousTotal,
                    ':id' => (int) $existing['id'],
                    ':commande_id' => $commandeId,
                ]);
            } else {
                $sousTotal = $quantite * $prixUnitaire;
                $insLigne = $this->pdo->prepare("
                INSERT INTO LigneCommande (commande_id, produit_id, quantite, prix_unitaire, sous_total)
                VALUES (:commande_id, :produit_id, :quantite, :prix_unitaire, :sous_total)
            ");
                $insLigne->execute([
                    ':commande_id' => $commandeId,
                    ':produit_id' => $produitId,
                    ':quantite' => $quantite,
                    ':prix_unitaire' => $prixUnitaire,
                    ':sous_total' => $sousTotal,
                ]);
            }

            if ($shouldAdjustStock) {
                $this->pdo->prepare("UPDATE Produit SET stock = stock - :qte WHERE id = :pid")
                    ->execute([':qte' => $quantite, ':pid' => $produitId]);
            }

            $total = $this->recalculateTotalTtc($commandeId);
            $this->pdo->commit();
            return $total;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function updateLineQuantity(int $commandeId, int $ligneId, int $newQuantite, ?int $userId = null): float
    {
        if ($newQuantite <= 0) {
            throw new InvalidArgumentException("La quantité doit être supérieure à 0.");
        }

        $this->pdo->beginTransaction();
        try {
            $commande = $this->assertOrderEditable($commandeId, $userId);

            $ligneStmt = $this->pdo->prepare("
            SELECT id, produit_id, quantite, prix_unitaire
            FROM LigneCommande
            WHERE id = :ligne_id AND commande_id = :commande_id
            LIMIT 1
        ");
            $ligneStmt->execute([
                ':ligne_id' => $ligneId,
                ':commande_id' => $commandeId,
            ]);
            $ligne = $ligneStmt->fetch();
            if (!$ligne) {
                throw new RuntimeException("Ligne de commande introuvable pour cette commande.");
            }

            $oldQty = (int) $ligne['quantite'];
            $diff = $newQuantite - $oldQty; // > 0 : besoin de plus de stock ; < 0 : rendu au stock

            if ($commande['statut'] === 'VALIDEE' && $diff > 0) {
                $stockStmt = $this->pdo->prepare("
                UPDATE Produit
                SET stock = stock - :diff
                WHERE id = :pid AND deleted_at IS NULL AND stock >= :diff
            ");
                $stockStmt->execute([
                    ':diff' => $diff,
                    ':pid' => (int) $ligne['produit_id'],
                ]);
                if ($stockStmt->rowCount() !== 1) {
                    throw new RuntimeException("Stock insuffisant pour augmenter la quantité.");
                }
            } elseif ($commande['statut'] === 'VALIDEE' && $diff < 0) {
                $this->pdo->prepare("UPDATE Produit SET stock = stock + :qte WHERE id = :pid")
                    ->execute([':qte' => abs($diff), ':pid' => (int) $ligne['produit_id']]);
            }

            $sousTotal = $newQuantite * (float) $ligne['prix_unitaire'];
            $upd = $this->pdo->prepare("
            UPDATE LigneCommande
            SET quantite = :quantite, sous_total = :sous_total
            WHERE id = :ligne_id AND commande_id = :commande_id
        ");
            $upd->execute([
                ':quantite' => $newQuantite,
                ':sous_total' => $sousTotal,
                ':ligne_id' => $ligneId,
                ':commande_id' => $commandeId,
            ]);

            $total = $this->recalculateTotalTtc($commandeId);
            $this->pdo->commit();
            return $total;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function deleteLine(int $commandeId, int $ligneId, ?int $userId = null): float
    {
        $this->pdo->beginTransaction();
        try {
            $commande = $this->assertOrderEditable($commandeId, $userId);

            $ligneStmt = $this->pdo->prepare("
            SELECT id, produit_id, quantite
            FROM LigneCommande
            WHERE id = :ligne_id AND commande_id = :commande_id
            LIMIT 1
        ");
            $ligneStmt->execute([
                ':ligne_id' => $ligneId,
                ':commande_id' => $commandeId,
            ]);
            $ligne = $ligneStmt->fetch();
            if (!$ligne) {
                throw new RuntimeException("Ligne de commande introuvable pour cette commande.");
            }

            $del = $this->pdo->prepare("
            DELETE FROM LigneCommande
            WHERE id = :ligne_id AND commande_id = :commande_id
        ");
            $del->execute([
                ':ligne_id' => $ligneId,
                ':commande_id' => $commandeId,
            ]);

            if ($commande['statut'] === 'VALIDEE') {
                $this->pdo->prepare("UPDATE Produit SET stock = stock + :qte WHERE id = :pid")
                    ->execute([':qte' => (int) $ligne['quantite'], ':pid' => (int) $ligne['produit_id']]);
            }

            $total = $this->recalculateTotalTtc($commandeId);
            $this->pdo->commit();
            return $total;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }


}
