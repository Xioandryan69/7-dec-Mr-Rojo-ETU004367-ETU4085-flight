<?php require __DIR__ . '/../layout/header.php'; ?>

<h1 style="font-size:1.35rem; margin-bottom:1rem;">📊 Dashboard Administrateur — Comptes, Droits & Activité</h1>

<?php if (!empty($flash)): ?>
  <div class="kibo-card" style="background:#def7ec; color:#03543f;"><?= e($flash['message']) ?></div>
<?php endif; ?>

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:1rem; margin-bottom:1.25rem;">
  <div class="kibo-card"><small>Articles actifs</small><div style="font-size:1.6rem; font-weight:800;"><?= $stats['produits'] ?></div></div>
  <div class="kibo-card"><small>Clients enregistrés</small><div style="font-size:1.6rem; font-weight:800;"><?= $stats['clients'] ?></div></div>
  <div class="kibo-card"><small>Commandes du jour</small><div style="font-size:1.6rem; font-weight:800;"><?= $stats['commandes_jour'] ?></div></div>
  <div class="kibo-card"><small>Commandes en attente</small><div style="font-size:1.6rem; font-weight:800;"><?= $stats['commandes_attente'] ?></div></div>
  <div class="kibo-card"><small>Commandes validées ou livrées</small><div style="font-size:1.6rem; font-weight:800;"><?= $stats['commandes'] ?></div></div>
  <div class="kibo-card"><small>Chiffre d'affaires</small><div style="font-size:1.6rem; font-weight:800; color:var(--kibo-primary);"><?= number_format($stats['ca_total'], 0, ',', ' ') ?> Ar</div></div>
</div>

<section class="kibo-card" aria-labelledby="revenue-heading">
  <div style="display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap;">
    <div>
      <h2 id="revenue-heading" style="font-size:1.05rem;">Évolution du chiffre d'affaires</h2>
      <p>Sur la période : <strong><?= number_format($stats['ca_periode'], 0, ',', ' ') ?> Ar</strong></p>
    </div>
    <form method="get" action="/dashboard">
      <label for="periode">Période</label>
      <select id="periode" name="periode" class="form-control-kibo" onchange="this.form.submit()">
        <option value="7" <?= $period === 7 ? 'selected' : '' ?>>7 derniers jours</option>
        <option value="30" <?= $period === 30 ? 'selected' : '' ?>>30 derniers jours</option>
        <option value="90" <?= $period === 90 ? 'selected' : '' ?>>90 derniers jours</option>
      </select>
    </form>
  </div>
  <?php $maxRevenue = max(array_column($chart, 'revenue') ?: [0]); ?>
  <div role="img" aria-label="Graphique du chiffre d'affaires par jour"
       style="display:flex; align-items:flex-end; gap:0.35rem; height:180px; overflow-x:auto; padding:1rem 0.25rem 0;">
    <?php foreach ($chart as $point): ?>
      <?php $height = $maxRevenue > 0 ? max(3, (int)round($point['revenue'] / $maxRevenue * 100)) : 0; ?>
      <div title="<?= e($point['date']) ?> : <?= number_format($point['revenue'], 0, ',', ' ') ?> Ar"
           style="min-width:24px; flex:1; height:100%; display:flex; flex-direction:column; justify-content:flex-end; align-items:center;">
        <div style="width:100%; height:<?= $height ?>%; min-height:<?= $point['revenue'] > 0 ? '4px' : '0' ?>; background:var(--kibo-primary); border-radius:4px 4px 0 0;"></div>
        <small style="font-size:0.65rem; margin-top:0.25rem;"><?= e($point['label']) ?></small>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Création compte Gestionnaire / Utilisateur par Admin -->
<div class="kibo-card" id="users">
  <h2 style="font-size:1.05rem; margin-bottom:0.85rem;">➕ Créer un compte Gestionnaire / Employé</h2>
  <form method="post" action="/dashboard/users/create" data-disable-on-submit style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:0.75rem;">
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
            <form method="post" action="/dashboard/users/<?= (int)$u['id'] ?>/role" data-disable-on-submit style="display:flex; gap:0.5rem; align-items:center;">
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