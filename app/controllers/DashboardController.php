<?php
class DashboardController
{
    public static function index(): void
    {
        $pdo = Flight::db();

        $nbClients = (int)$pdo->query("SELECT COUNT(*) FROM Client WHERE deleted_at IS NULL")->fetchColumn();
        $nbProduits = (int)$pdo->query("SELECT COUNT(*) FROM Produit WHERE deleted_at IS NULL")->fetchColumn();
        $nbCommandes = (int)$pdo->query("SELECT COUNT(*) FROM Commande WHERE deleted_at IS NULL AND statut != 'ANNULEE'")->fetchColumn();
        $caTotal = (float)$pdo->query("SELECT COALESCE(SUM(total_ttc), 0) FROM Commande WHERE deleted_at IS NULL AND statut != 'ANNULEE'")->fetchColumn();

        $parTypeClient = $pdo->query("
            SELECT t.libelle, COALESCE(SUM(cmd.total_ttc), 0) AS montant
            FROM TypeClient t
            LEFT JOIN Client c ON c.type_client_id = t.id AND c.deleted_at IS NULL
            LEFT JOIN Commande cmd ON cmd.client_id = c.id AND cmd.deleted_at IS NULL AND cmd.statut != 'ANNULEE'
            GROUP BY t.id, t.libelle
            ORDER BY t.id ASC
        ")->fetchAll();

        Flight::render('dashboard/index', [
            'nbClients' => $nbClients,
            'nbProduits' => $nbProduits,
            'nbCommandes' => $nbCommandes,
            'caTotal' => $caTotal,
            'parTypeClient' => $parTypeClient,
            'user' => AuthService::currentUser(),
        ]);
    }
}