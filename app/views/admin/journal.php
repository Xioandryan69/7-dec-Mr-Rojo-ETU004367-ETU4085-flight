<?php
require __DIR__ . '/../layout/header.php';

function auditPageUrl(int $p, array $filters): string {
    $params = array_filter([
        'page'      => $p,
        'action'    => $filters['action'] ?? '',
        'user_id'   => $filters['user_id'] ?? '',
        'date_from' => $filters['date_from'] ?? '',
        'date_to'   => $filters['date_to'] ?? '',
    ], fn($v) => $v !== '' && $v !== null);
    return '/admin/journal' . ($params ? '?' . http_build_query($params) : '');
}
?>

<div class="kibo-toolbar">
  <div>
    <h1 style="font-size:1.35rem; margin:0; color:var(--kibo-dark);">📜 Journal des actions sensibles (<?= (int) $pagination['total_items'] ?>)</h1>
    <small style="color:var(--kibo-muted);">Traçabilité des connexions échouées, changements de rôles, suppressions et statuts.</small>
  </div>
  <a href="/dashboard" class="btn-kibo btn-kibo-outline">Retour Dashboard</a>
</div>

<div class="kibo-card">
  <form method="get" action="/admin/journal" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:0.75rem; align-items:end;">
    <div>
      <label style="font-size:0.8rem; font-weight:700; display:block; margin-bottom:0.25rem;">Action</label>
      <select name="action" class="form-control-kibo">
        <option value="">Toutes les actions</option>
        <?php foreach ($actions as $act): ?>
          <option value="<?= e($act) ?>" <?= ($filters['action'] ?? '') === $act ? 'selected' : '' ?>><?= e($act) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label style="font-size:0.8rem; font-weight:700; display:block; margin-bottom:0.25rem;">Utilisateur</label>
      <select name="user_id" class="form-control-kibo">
        <option value="">Tous les utilisateurs</option>
        <?php foreach ($actors as $actor): ?>
          <option value="<?= (int) $actor['id'] ?>" <?= ((string) ($filters['user_id'] ?? '') === (string) $actor['id']) ? 'selected' : '' ?>>
            #<?= (int) $actor['id'] ?> — <?= e($actor['email']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label style="font-size:0.8rem; font-weight:700; display:block; margin-bottom:0.25rem;">Date début</label>
      <input type="date" name="date_from" class="form-control-kibo" value="<?= e($filters['date_from'] ?? '') ?>">
    </div>

    <div>
      <label style="font-size:0.8rem; font-weight:700; display:block; margin-bottom:0.25rem;">Date fin</label>
      <input type="date" name="date_to" class="form-control-kibo" value="<?= e($filters['date_to'] ?? '') ?>">
    </div>

    <div style="display:flex; gap:0.45rem;">
      <button type="submit" class="btn-kibo btn-kibo-primary">Filtrer</button>
      <a href="/admin/journal" class="btn-kibo btn-kibo-outline">Réinitialiser</a>
    </div>
  </form>
</div>

<?php if (empty($logs)): ?>
  <div class="kibo-card" style="text-align:center; padding:2rem; color:var(--kibo-muted);">
    Aucune entrée trouvée dans le journal pour ces critères.
  </div>
<?php else: ?>
  <div class="kibo-card" style="overflow-x:auto; padding:0;">
    <table class="kibo-table">
      <thead>
        <tr>
          <th>Date / Heure</th>
          <th>Action</th>
          <th>Auteur</th>
          <th>Cible</th>
          <th>Détails</th>
          <th>IP</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($logs as $log): ?>
          <tr>
            <td style="white-space:nowrap; font-size:0.85rem;"><?= e($log['created_at']) ?></td>
            <td><span class="role-pill"><?= e($log['action']) ?></span></td>
            <td style="font-size:0.88rem;">
              <?= $log['user_email'] ? e($log['user_email']) . ' (#' . (int) $log['user_id'] . ')' : '<em>Anonyme / Système</em>' ?>
            </td>
            <td style="font-size:0.88rem;">
              <?= e(($log['target_type'] ?? '—') . ($log['target_id'] ? ' #' . $log['target_id'] : '')) ?>
            </td>
            <td style="font-size:0.82rem; font-family:monospace;"><?= e($log['details'] ?? '—') ?></td>
            <td style="font-size:0.82rem;"><?= e($log['ip_address'] ?? '—') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($pagination['total_pages'] > 1): ?>
    <div style="display:flex; justify-content:center; gap:0.4rem; margin-top:1rem; flex-wrap:wrap;">
      <?php for ($p = 1; $p <= $pagination['total_pages']; $p++): ?>
        <a href="<?= e(auditPageUrl($p, $filters)) ?>"
           class="btn-kibo <?= $p === $pagination['current_page'] ? 'btn-kibo-primary' : 'btn-kibo-outline' ?>"
           style="padding:0.35rem 0.7rem; font-size:0.85rem;">
          <?= $p ?>
        </a>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>