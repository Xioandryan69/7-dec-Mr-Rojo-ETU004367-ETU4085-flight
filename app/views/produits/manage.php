<?php require __DIR__ . '/../layout/header.php'; ?>

<h1 style="font-size:1.35rem; margin-bottom:1rem;">📦 Gestion des Articles & Stocks (CRUD)</h1>

<?php if (!empty($flash)): ?>
    <?php $isErr = ($flash['type'] ?? '') === 'danger'; ?>
    <div class="kibo-card" style="background:<?= $isErr ? '#fee2e2' : '#def7ec' ?>; color:<?= $isErr ? '#991b1b' : '#03543f' ?>; border-color:<?= $isErr ? '#fca5a5' : '#84e1bc' ?>;">
        <?= e($flash['message']) ?>
    </div>
<?php endif; ?>

<div class="kibo-card">
    <h2 style="font-size:1.05rem; margin-bottom:0.85rem;">
        <?= $editProduit ? 'Modifier l’article : ' . e($editProduit['libelle']) : 'Ajouter un nouvel article' ?>
    </h2>
    <form method="post" action="<?= $editProduit ? '/produits/' . (int) $editProduit['id'] : '/produits' ?>"
        data-disable-on-submit
        style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:0.75rem;">
        <div>
            <label style="font-size:0.8rem; font-weight:700;">Référence *</label>
            <input name="reference" class="form-control-kibo" required placeholder="PAP-005"
                value="<?= e($editProduit['reference'] ?? '') ?>">
        </div>
        <div>
            <label style="font-size:0.8rem; font-weight:700;">Libellé *</label>
            <input name="libelle" class="form-control-kibo" required placeholder="Classeur à levier A4"
                value="<?= e($editProduit['libelle'] ?? '') ?>">
        </div>
        <div>
            <label style="font-size:0.8rem; font-weight:700;">Catégorie *</label>
            <select name="categorie_id" class="form-control-kibo" required>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= ((int) ($editProduit['categorie_id'] ?? 0) === (int) $c['id']) ? 'selected' : '' ?>>
                        <?= e($c['libelle']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label style="font-size:0.8rem; font-weight:700;">Prix unitaire (Ar) *</label>
            <input type="number" step="100" name="prix_unitaire" class="form-control-kibo" required
                value="<?= e($editProduit['prix_unitaire'] ?? '1000') ?>">
        </div>
        <div>
            <label style="font-size:0.8rem; font-weight:700;">Stock *</label>
            <input type="number" name="stock" class="form-control-kibo" required
                value="<?= e($editProduit['stock'] ?? '10') ?>">
        </div>
        <div style="grid-column: 1 / -1;">
            <label style="font-size:0.8rem; font-weight:700;">Description</label>
            <input name="description" class="form-control-kibo" value="<?= e($editProduit['description'] ?? '') ?>">
        </div>
        <div style="grid-column: 1 / -1; display:flex; gap:0.5rem;">
            <button type="submit"
                class="btn-kibo btn-kibo-primary"><?= $editProduit ? 'Enregistrer modifications' : 'Créer l’article' ?></button>
            <?php if ($editProduit): ?>
                <a href="/produits/manage" class="btn-kibo btn-kibo-outline">Annuler</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="kibo-card" style="overflow-x:auto;">
    <table class="kibo-table">
        <thead>
            <tr>
                <th>Réf.</th>
                <th>Article</th>
                <th>Catégorie</th>
                <th>Prix</th>
                <th>Stock</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($produits as $p): ?>
                <tr>
                    <td><strong><?= e($p['reference']) ?></strong></td>
                    <td><?= e($p['libelle']) ?></td>
                    <td><?= e($p['categorie_libelle']) ?></td>
                    <td><?= number_format((float) $p['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
                    <td><?= (int) $p['stock'] ?></td>
                    <td style="display:flex; gap:0.4rem;">
                        <a href="/produits/manage?edit=<?= (int) $p['id'] ?>" class="btn-kibo btn-kibo-outline">Modifier</a>
                        <form method="post" action="/produits/<?= (int) $p['id'] ?>/delete"
                            data-disable-on-submit
                            onsubmit="return confirm('Supprimer cet article ?');">
                            <button type="submit" class="btn-kibo btn-kibo-primary">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($editProduit): ?>
    <?php $prodImages = (new ImageProduitRepository(Flight::db()))->findByProduitId((int) $editProduit['id'], $editProduit); ?>
    <div class="kibo-card">
        <h2 style="font-size:1.05rem; margin-bottom:0.85rem;">🖼️ Images de « <?= e($editProduit['libelle']) ?> »</h2>

        <!-- Ajouter plusieurs images -->
        <form method="post" action="/produits/<?= (int) $editProduit['id'] ?>/images" enctype="multipart/form-data"
            data-disable-on-submit
            style="display:flex; flex-wrap:wrap; gap:0.75rem; align-items:end; margin-bottom:1.25rem; padding-bottom:1rem; border-bottom:1px solid var(--kibo-border);">
            <div>
                <label style="font-size:0.8rem; font-weight:700; display:block;">Ajouter plusieurs images</label>
                <input type="file" name="images[]" accept=".jpg,.jpeg,.png,.webp,.svg" multiple required>
            </div>
            <div>
                <label style="font-size:0.8rem; font-weight:700; display:block;">Légende / Alt</label>
                <input type="text" name="alt_texte" class="form-control-kibo" placeholder="Ex: Vue arrière">
            </div>
            <label style="font-size:0.85rem; display:flex; align-items:center; gap:0.35rem;">
                <input type="checkbox" name="set_first_main" value="1"> Définir la 1ère comme principale
            </label>
            <button type="submit" class="btn-kibo btn-kibo-success">+ Ajouter les images</button>
        </form>

        <!-- Liste des images existantes : modifier légende, remplacer fichier ou supprimer -->
        <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(240px, 1fr)); gap:1rem;">
            <?php foreach ($prodImages as $img): ?>
                <div style="border:1px solid var(--kibo-border); border-radius:8px; padding:0.75rem; background:#f8fafc;">
                    <img src="<?= e($img['chemin_image']) ?>" alt="<?= e($img['alt_texte'] ?? '') ?>"
                        style="width:100%; height:130px; object-fit:cover; border-radius:6px; margin-bottom:0.5rem; background:#fff;">
                    <div style="font-size:0.78rem; font-weight:700; margin-bottom:0.4rem;">
                        <?= !empty($img['est_principale']) ? '⭐ Image principale' : 'Image secondaire' ?>
                    </div>

                    <form method="post" action="/produits/<?= (int) $editProduit['id'] ?>/images/<?= (int) $img['id'] ?>/replace"
                        enctype="multipart/form-data" data-disable-on-submit>
                        <input type="file" name="replacement_image" accept=".jpg,.jpeg,.png,.webp,.svg"
                            style="font-size:0.78rem; width:100%; margin-bottom:0.4rem;">
                        <input type="text" name="alt_texte" class="form-control-kibo" value="<?= e($img['alt_texte'] ?? '') ?>"
                            placeholder="Texte alternatif"
                            style="margin-bottom:0.4rem; padding:0.35rem 0.5rem; font-size:0.85rem;">
                        <label style="font-size:0.78rem; display:flex; align-items:center; gap:0.3rem; margin-bottom:0.5rem;">
                            <input type="checkbox" name="est_principale" value="1" <?= !empty($img['est_principale']) ? 'checked' : '' ?>> Image principale
                        </label>
                        <div style="display:flex; gap:0.4rem;">
                            <button type="submit" class="btn-kibo btn-kibo-warning"
                                style="padding:0.35rem 0.65rem; font-size:0.8rem;">Remplacer / Modifier</button>
                        </div>
                    </form>

                    <?php if ((int) $img['id'] > 0): ?>
                        <form method="post" action="/produits/<?= (int) $editProduit['id'] ?>/images/<?= (int) $img['id'] ?>/delete"
                            data-disable-on-submit style="margin-top:0.4rem;" onsubmit="return confirm('Supprimer cette image ?');">
                            <button type="submit" class="btn-kibo btn-kibo-outline"
                                style="padding:0.25rem 0.5rem; font-size:0.75rem; color:#991b1b;">Supprimer</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>