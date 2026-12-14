<?php

require_once __DIR__ . '/../app/models/UserModel.php';
require_once __DIR__ . '/../app/models/TokenModel.php';
require_once __DIR__ . '/../app/models/AuditLogModel.php';
require_once __DIR__ . '/../app/models/OrderStatusHistoryModel.php';
require_once __DIR__ . '/../app/services/AuditService.php';
require_once __DIR__ . '/../app/services/OrderWorkflowService.php';
require_once __DIR__ . '/../app/repositories/CommandeRepository.php';
require_once __DIR__ . '/../app/services/Validator.php';
require_once __DIR__ . '/../app/repositories/UserRepository.php';

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON;');
$pdo->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$pdo->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));

$tokenModel = new TokenModel($pdo);
$auditModel = new AuditLogModel($pdo);
$auditService = new AuditService($auditModel);
$workflow = new OrderWorkflowService();
$cmdRepo = new CommandeRepository($pdo);

// 1. Jeton expiré refusé
$expiredRaw = bin2hex(random_bytes(16));
$tokenModel->createToken(1, hash('sha256', $expiredRaw), 'reset_password', '2020-01-01 00:00:00');
assert($tokenModel->findValidToken(hash('sha256', $expiredRaw), 'reset_password') === null, 'Jeton expiré doit être refusé');

// 2. Jeton à usage unique : refusé après emploi
$validRaw = bin2hex(random_bytes(16));
$tokenModel->createToken(1, hash('sha256', $validRaw), 'reset_password', '2099-01-01 00:00:00');
$row = $tokenModel->findValidToken(hash('sha256', $validRaw), 'reset_password');
assert($row !== null, 'Jeton valide attendu');
$tokenModel->markAsUsed((int) $row['id']);
assert($tokenModel->findValidToken(hash('sha256', $validRaw), 'reset_password') === null, 'Jeton déjà utilisé doit être refusé');

// 2b. Une nouvelle demande invalide le lien précédent du même type
$oldRaw = bin2hex(random_bytes(16));
$newRaw = bin2hex(random_bytes(16));
$tokenModel->createToken(1, hash('sha256', $oldRaw), 'verify_email', '2099-01-01 00:00:00');
$tokenModel->createToken(1, hash('sha256', $newRaw), 'verify_email', '2099-01-01 00:00:00');
assert($tokenModel->findValidToken(hash('sha256', $oldRaw), 'verify_email') === null, 'Ancien jeton doit être invalidé');
assert($tokenModel->findValidToken(hash('sha256', $newRaw), 'verify_email') !== null, 'Nouveau jeton doit rester valide');

// 2c. L'émission d'une nouvelle demande invalide bien l'ancien jeton reset.
$oldReset = bin2hex(random_bytes(16));
$newReset = bin2hex(random_bytes(16));
$tokenModel->createToken(1, hash('sha256', $oldReset), 'reset_password', '2099-01-01 00:00:00');
$tokenModel->createToken(1, hash('sha256', $newReset), 'reset_password', '2099-01-01 00:00:00');
assert($tokenModel->findValidToken(hash('sha256', $oldReset), 'reset_password') === null, 'Ancien jeton reset doit être invalidé');

// 2d. Les règles de formulaire d'inscription rejettent une adresse invalide.
$validation = Validator::validateRegister([
    'nom' => 'Test', 'prenom' => 'User', 'email' => 'pas-une-adresse',
    'telephone' => '0341234567', 'password' => 'password123', 'confirm_password' => 'password123',
], new UserRepository($pdo));
assert($validation['ok'] === false && $validation['errors']['email'] !== '', 'Email invalide doit être rejeté');

// 2e. Création commande: ligne invalide rejetée avant écriture, rupture de stock rollback intégral.
$invalidOrderRejected = false;
try {
    $cmdRepo->createOrderWithLines(1, 2, [['produit_id' => 1, 'quantite' => 0]]);
} catch (InvalidArgumentException $e) {
    $invalidOrderRejected = true;
}
assert($invalidOrderRejected, 'Quantité nulle doit être rejetée');
$beforeOrders = (int) $pdo->query('SELECT COUNT(*) FROM Commande')->fetchColumn();
$productBefore = $pdo->query('SELECT id, stock FROM Produit WHERE deleted_at IS NULL ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$rollbackObserved = false;
if ($productBefore) {
    try {
        $cmdRepo->createOrderWithLines(1, 2, [['produit_id' => (int) $productBefore['id'], 'quantite' => (int) $productBefore['stock'] + 100000]]);
    } catch (RuntimeException $e) {
        $rollbackObserved = true;
    }
}
assert($rollbackObserved, 'Stock insuffisant doit être signalé');
assert((int) $pdo->query('SELECT COUNT(*) FROM Commande')->fetchColumn() === $beforeOrders, 'Rollback doit supprimer commande incomplète');
if ($productBefore) {
    $stockAfter = (int) $pdo->query('SELECT stock FROM Produit WHERE id = ' . (int) $productBefore['id'])->fetchColumn();
    assert($stockAfter === (int) $productBefore['stock'], 'Rollback doit préserver le stock');
}

// 2f. Parcours heureux: résultat réel respecte le contrat UI et stock/total sont cohérents.
$successProduct = $pdo->query('SELECT id, prix_unitaire, stock FROM Produit WHERE deleted_at IS NULL AND stock >= 2 ORDER BY id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
if ($successProduct) {
    $stockBeforeOrder = (int) $successProduct['stock'];
    $quantity = 2;
    $orderResult = $cmdRepo->createOrderWithLines(1, 2, [
        ['produit_id' => (int) $successProduct['id'], 'quantite' => 1],
        ['produit_id' => (int) $successProduct['id'], 'quantite' => 1],
    ]);
    assert(isset($orderResult['commande_id'], $orderResult['numero'], $orderResult['total_ttc']), 'Contrat succès doit retourner ID, numéro, total');
    assert((float) $orderResult['total_ttc'] === (float) $successProduct['prix_unitaire'] * $quantity, 'Total commande doit copier le prix et agréger les quantités');
    $savedLines = $pdo->prepare('SELECT COUNT(*), SUM(quantite) FROM LigneCommande WHERE commande_id = :id');
    $savedLines->execute([':id' => $orderResult['commande_id']]);
    $savedLineData = $savedLines->fetch(PDO::FETCH_NUM);
    assert((int) $savedLineData[0] === 1 && (int) $savedLineData[1] === 2, 'Produits répétés doivent être regroupés');
    $stockAfterOrder = (int) $pdo->query('SELECT stock FROM Produit WHERE id = ' . (int) $successProduct['id'])->fetchColumn();
    assert($stockAfterOrder === $stockBeforeOrder - $quantity, 'Stock décrémenté après création validée');
    $mockOrderCreated = [
        'commande_id' => (int) $orderResult['commande_id'],
        'numero' => (string) $orderResult['numero'],
        'total_ttc' => (float) $orderResult['total_ttc'],
    ];
    assert($mockOrderCreated['commande_id'] > 0 && str_starts_with($mockOrderCreated['numero'], 'CMD-'), 'Exemple de réponse UI dérivé du dépôt');
}

$mockValidationError = ['ok' => false, 'errors' => ['email' => "L'email n'est pas valide (ex: nom@domaine.com)."]];
assert($mockValidationError['ok'] === false && isset($mockValidationError['errors']['email']), 'Format mock validation');

// 3. Absence de données sensibles dans AuditLog
$auditService->log('LOGIN_FAILED', 1, 'user', '1', [
    'password' => 'Secret123!',
    'token' => 'tok_secret',
    'reason' => 'bad_password',
]);
$logs = $auditModel->getPaginated(['action' => 'LOGIN_FAILED'], 10, 0);
assert(!str_contains((string) $logs[0]['details'], 'Secret123!'), 'Mot de passe interdit dans AuditLog');
assert(!str_contains((string) $logs[0]['details'], 'tok_secret'), 'Jeton interdit dans AuditLog');

// 4. Transition de statut non autorisée refusée pour Utilisateur
$rejected = false;
try {
    $workflow->assertTransitionAllowed('VALIDEE', 'LIVREE', 'Utilisateur');
} catch (RuntimeException $e) {
    $rejected = ($e->getCode() === 403);
}
assert($rejected, 'Transition VALIDEE -> LIVREE pour Utilisateur doit renvoyer 403');

// 5. Transition autorisée + historique enregistré
$cmdRepo->changeStatus(1, 'LIVREE', 2, 'Gestionnaire');
$history = (new OrderStatusHistoryModel($pdo))->getHistoryByOrderId(1);
assert(count($history) === 2 && end($history)['new_status'] === 'LIVREE', 'Historique statut attendu');

echo "OK - Tous les tests Niveau 3 Partie 1 sont validés.\n";
