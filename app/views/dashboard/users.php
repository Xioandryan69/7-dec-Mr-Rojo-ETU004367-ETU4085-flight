<?php require __DIR__ . '/../layout/header.php'; ?>

<h1 style="font-size:1.35rem; margin-bottom:1rem;">📊 Dashboard Administrateur — Comptes, Droits & Activité</h1>

<?php if (!empty($flash)): ?>
  <div class="kibo-card" style="background:#def7ec; color:#03543f;"><?= e($flash['message']) ?></div>
<?php endif; ?>

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:1rem; margin-bottom:1.25rem;">
  <div class="kibo-card"><small>Articles actifs</small><div style="font-size:1.6rem; font-weight:800;"><?= $stats['produits'] ?></div></div>
  <div class="kibo-card"><small>Clients enregistrés</small><div style="font-size:1.6rem; font-weight:800;"><?= $stats['clients'] ?></div></div>
  <div class="kibo-card"><small>Commandes validées</small><div style="font-size:1.6rem; font-weight:800;"><?= $stats['commandes'] ?></div></div>
  <div class="kibo-card"><small>Chiffre d'affaires</small><div style="font-size:1.6rem; font-weight:800; color:var(--kibo-primary);"><?= number_format($stats['ca_total'], 0, ',', ' ') ?> Ar</div></div>
</div>

<!-- Création compte Gestionnaire / Utilisateur par Admin -->
<div class="kibo-card" id="users">
  <h2 style="font-size:1.05rem; margin-bottom:0.85rem;">➕ Créer un compte Gestionnaire / Employé</h2>
  <form method="post" action="/dashboard/users/create" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:0.75rem;">
    <input name="nom" class="form-control-kibo" placeholder="Nom *" required>
    <input name="prenom" class="form-control-kibo" placeholder="Prénom *" required>
    <input type="email" name="email" class="form-control-kibo" placeholder="Email *" required>
    <input name="telephone" class="form-control-kibo" placeholder="Téléphone (034...) *" required>
    <input type="password" name="password" class="form-control-kibo" placeholder="Mot de passe *" required>
    <select name="role_id" class="form-control-kibo">
      <?php foreach ($roles as $r): ?>
        <option value="<?= (int)$r['id'] ?>" <?= (int)$r['id'] === 3 ? 'selected' : '' ?>><?= e($r['libelle']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn-kibo btn-kibo-primary">Créer le compte</button>
  </form>
</div>

<!-- Attribution des rôles et activation -->
<div class="kibo-card" style="overflow-x:auto;">
  <h2 style="font-size:1.05rem; margin-bottom:0.85rem;">🛡️ Gestion des comptes et droits</h2>
  <table class="kibo-table">
    <thead>
      <tr><th>ID</th><th>Nom & Prénom</th><th>Email</th><th>Rôle</th><th>Actif</th><th>Action</th></tr>
    </thead>
    <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td>#<?= (int)$u['id'] ?></td>
          <td><?= e($u['nom'] . ' ' . $u['prenom']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td>
            <form method="post" action="/dashboard/users/<?= (int)$u['id'] ?>/role" style="display:flex; gap:0.5rem; align-items:center;">
              <select name="role_id" class="form-control-kibo" style="width:auto;">
                <?php foreach ($roles as $r): ?>
                  <option value="<?= (int)$r['id'] ?>" <?= ((int)$u['role_id'] === (int)$r['id']) ? 'selected' : '' ?>>
                    <?= e($r['libelle']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
          </td>
          <td>
              <input type="checkbox" name="actif" value="1" <?= ((int)$u['actif'] === 1) ? 'checked' : '' ?>>
          </td>
          <td>
              <button type="submit" class="btn-kibo btn-kibo-success">Appliquer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>