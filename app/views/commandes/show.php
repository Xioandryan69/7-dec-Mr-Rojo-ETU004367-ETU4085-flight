<?php require __DIR__ . '/../layout/header.php'; ?>

<nav aria-label="Fil d'Ariane" style="margin-bottom:0.85rem; font-size:0.88rem; color:var(--kibo-muted);">
  <a href="/">Accueil</a> &rsaquo;
  <a href="/commandes">Commandes</a> &rsaquo;
  <span><?= e($commande['numero_commande']) ?></span>
</nav>

<div class="kibo-toolbar">
  <div>
    <h1 style="font-size:1.35rem; margin:0;">Commande <?= e($commande['numero_commande']) ?></h1>
    <small>Créée le <?= e($commande['date_commande']) ?> · Statut : <?= e($commande['statut']) ?></small>
  </div>
  <a href="/commandes" class="btn-kibo btn-kibo-outline">Retour aux commandes</a>
</div>

<?php if (!empty($flash)): ?>
  <?php $isErr = ($flash['type'] ?? '') === 'danger'; ?>
  <div class="kibo-card" role="status" style="background:<?= $isErr ? '#fee2e2' : '#def7ec' ?>; color:<?= $isErr ? '#991b1b' : '#03543f' ?>; border-color:<?= $isErr ? '#fca5a5' : '#84e1bc' ?>;">
    <?= e($flash['message']) ?>
  </div>
<?php endif; ?>

<section class="kibo-card" aria-labelledby="order-history-heading">
  <h2 id="order-history-heading">Historique des changements de statut</h2>
  <?php if (empty($statusHistory)): ?>
    <p style="color:var(--kibo-muted); font-size:0.9rem;">Aucun changement de statut enregistré pour cette commande.</p>
  <?php else: ?>
    <div style="overflow-x:auto;">
      <table class="kibo-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Ancien statut</th>
            <th>Nouveau statut</th>
            <th>Modifié par</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($statusHistory as $h): ?>
            <tr>
              <td><?= e($h['created_at']) ?></td>
              <td><?= e($h['old_status']) ?></td>
              <td><strong><?= e($h['new_status']) ?></strong></td>
              <td><?= e(trim(($h['changed_by_prenom'] ?? '') . ' ' . ($h['changed_by_nom'] ?? '')) ?: ($h['changed_by_email'] ?? '#' . (int) $h['changed_by'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section class="kibo-card" aria-labelledby="order-lines-heading">
  <h2 id="order-lines-heading">Articles commandés</h2>
  <?php if (empty($lignes)): ?>
    <p>Aucune ligne n'est associée à cette commande.</p>
  <?php else: ?>
    <div style="overflow-x:auto;">
      <table class="kibo-table">
        <thead>
          <tr>
            <th>Référence</th>
            <th>Article</th>
            <th>Quantité</th>
            <th>Prix unitaire</th>
            <th>Sous-total</th>
            <?php if (!empty($canEditLines)): ?>
              <th>Actions</th>
            <?php endif; ?>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($lignes as $ligne): ?>
          <tr>
            <td><?= e($ligne['reference']) ?></td>
            <td><?= e($ligne['produit_libelle']) ?></td>
            <td>
              <?php if (!empty($canEditLines)): ?>
                <form method="post" action="/commandes/<?= (int)$commande['id'] ?>/lignes/<?= (int)$ligne['id'] ?>"
                      data-disable-on-submit style="display:flex; gap:0.4rem; align-items:center;">
                  <input type="number" name="quantite" min="1" value="<?= (int)$ligne['quantite'] ?>"
                         class="form-control-kibo" style="width:80px; padding:0.35rem 0.5rem;" required>
                  <button type="submit" class="btn-kibo btn-kibo-outline" style="padding:0.35rem 0.65rem; font-size:0.82rem;">
                    Mettre à jour
                  </button>
                </form>
              <?php else: ?>
                <?= (int)$ligne['quantite'] ?>
              <?php endif; ?>
            </td>
            <td><?= number_format((float)$ligne['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
            <td><?= number_format((float)$ligne['sous_total'], 0, ',', ' ') ?> Ar</td>
            <?php if (!empty($canEditLines)): ?>
              <td>
                <form method="post" action="/commandes/<?= (int)$commande['id'] ?>/lignes/<?= (int)$ligne['id'] ?>/delete"
                      data-disable-on-submit
                      onsubmit="return confirm('Supprimer cette ligne de commande ?');">
                  <button type="submit" class="btn-kibo btn-kibo-primary" style="padding:0.35rem 0.65rem; font-size:0.82rem;">
                    Supprimer
                  </button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="4" style="text-align:right;">Total TTC</th>
            <th><?= number_format((float)$commande['total_ttc'], 0, ',', ' ') ?> Ar</th>
            <?php if (!empty($canEditLines)): ?>
              <th></th>
            <?php endif; ?>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php endif; ?>

  <?php if (!empty($canEditLines)): ?>
    <div style="margin-top:1.25rem; padding-top:1rem; border-top:1px solid var(--kibo-border);">
      <h3 style="font-size:1rem; margin-bottom:0.65rem;">➕ Ajouter un article à la commande</h3>
      <form method="post" action="/commandes/<?= (int)$commande['id'] ?>/lignes"
            data-disable-on-submit
            style="display:grid; grid-template-columns:2fr 120px auto; gap:0.65rem; align-items:end;">
        <div>
          <label for="add_produit_id" style="font-size:0.82rem; font-weight:700; display:block; margin-bottom:0.25rem;">Produit *</label>
          <select id="add_produit_id" name="produit_id" class="form-control-kibo" required>
            <option value="">-- Choisir un produit --</option>
            <?php foreach ($produits as $prod): ?>
              <option value="<?= (int)$prod['id'] ?>" <?= (int)$prod['stock'] <= 0 ? 'disabled' : '' ?>>
                [<?= e($prod['reference']) ?>] <?= e($prod['libelle']) ?> — <?= number_format((float)$prod['prix_unitaire'], 0, ',', ' ') ?> Ar (stock : <?= (int)$prod['stock'] ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="add_quantite" style="font-size:0.82rem; font-weight:700; display:block; margin-bottom:0.25rem;">Quantité *</label>
          <input id="add_quantite" type="number" name="quantite" min="1" value="1" class="form-control-kibo" required>
        </div>
        <div>
          <button type="submit" class="btn-kibo btn-kibo-success">Ajouter la ligne</button>
        </div>
      </form>
    </div>
  <?php endif; ?>
</section>

<?php if ($canManage && in_array($commande['statut'], ['EN_COURS', 'VALIDEE'], true)): ?>
  <section class="kibo-card" aria-labelledby="order-status-heading">
    <h2 id="order-status-heading">Mettre à jour le statut</h2>
    <div style="display:flex; gap:0.75rem; flex-wrap:wrap;">
      <?php if ($commande['statut'] === 'EN_COURS'): ?>
        <form method="post" action="/commandes/<?= (int)$commande['id'] ?>/status" data-disable-on-submit>
          <input type="hidden" name="statut" value="VALIDEE">
          <button class="btn-kibo btn-kibo-success" type="submit">Valider la commande</button>
        </form>
      <?php else: ?>
        <form method="post" action="/commandes/<?= (int)$commande['id'] ?>/status" data-disable-on-submit>
          <input type="hidden" name="statut" value="LIVREE">
          <button class="btn-kibo btn-kibo-success" type="submit">Marquer comme livrée</button>
        </form>
      <?php endif; ?>
      <form method="post" action="/commandes/<?= (int)$commande['id'] ?>/status" data-disable-on-submit
            onsubmit="return confirm('Annuler cette commande et remettre les quantités en stock ?');">
        <input type="hidden" name="statut" value="ANNULEE">
        <button class="btn-kibo btn-kibo-warning" type="submit">Annuler et restaurer le stock</button>
      </form>
    </div>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>