<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="kibo-toolbar">
  <div>
    <h1 style="font-size:1.35rem; margin:0;">Commande <?= e($commande['numero_commande']) ?></h1>
    <small>Créée le <?= e($commande['date_commande']) ?> · Statut : <?= e($commande['statut']) ?></small>
  </div>
  <a href="/commandes" class="btn-kibo btn-kibo-outline">Retour aux commandes</a>
</div>

<?php if (!empty($flash)): ?>
  <div class="kibo-card" role="status"><?= e($flash['message']) ?></div>
<?php endif; ?>

<section class="kibo-card" aria-labelledby="order-customer-heading">
  <h2 id="order-customer-heading">Client</h2>
  <p><?= e(trim($commande['client_prenom'] . ' ' . $commande['client_nom'])) ?></p>
  <?php if (!empty($commande['user_nom'])): ?>
    <p>Commande saisie par <?= e(trim($commande['user_prenom'] . ' ' . $commande['user_nom'])) ?></p>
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
          <tr><th>Référence</th><th>Article</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th></tr>
        </thead>
        <tbody>
        <?php foreach ($lignes as $ligne): ?>
          <tr>
            <td><?= e($ligne['reference']) ?></td>
            <td><?= e($ligne['produit_libelle']) ?></td>
            <td><?= (int)$ligne['quantite'] ?></td>
            <td><?= number_format((float)$ligne['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
            <td><?= number_format((float)$ligne['sous_total'], 0, ',', ' ') ?> Ar</td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><th colspan="4" style="text-align:right;">Total TTC</th><th><?= number_format((float)$commande['total_ttc'], 0, ',', ' ') ?> Ar</th></tr>
        </tfoot>
      </table>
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
