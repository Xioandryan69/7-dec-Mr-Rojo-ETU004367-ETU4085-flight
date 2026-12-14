<?php require __DIR__ . '/../layout/header.php';


?>

<div class="kibo-toolbar">
    <div>
        <h1 style="font-size:1.25rem; margin:0; color:var(--kibo-dark);">Fournitures & Papeterie
            (<?= count($produits) ?> articles)</h1>
        <small style="color:var(--kibo-muted);">Cochez plusieurs articles ou cliquez sur « Commander » sur chaque
            carte.</small>
    </div>

    <div style="display:flex; gap:0.6rem; align-items:center; flex-wrap:wrap;">
        <button type="button" id="bulkAddSelectedBtn" class="btn-kibo btn-kibo-warning" style="display:none;">
            ⚡ Ajouter la sélection (<span id="selectedCardsCount">0</span>) au panier
        </button>

        <form method="get" action="/" style="display:flex; gap:0.4rem;">
            <?php if (!empty($filters['q'])): ?><input type="hidden" name="q"
                    value="<?= e($filters['q']) ?>"><?php endif; ?>
            <?php if (!empty($selectedCat)): ?><input type="hidden" name="categorie_id"
                    value="<?= (int) $selectedCat ?>"><?php endif; ?>
            <select name="sort" class="form-control-kibo" onchange="this.form.submit()" style="width:auto;">
                <option value="">Trier par : Nouveautés</option>
                <option value="prix_asc" <?= ($filters['sort'] ?? '') === 'prix_asc' ? 'selected' : '' ?>>Prix croissant
                </option>
                <option value="prix_desc" <?= ($filters['sort'] ?? '') === 'prix_desc' ? 'selected' : '' ?>>Prix
                    décroissant</option>
            </select>
        </form>
    </div>
</div>

<?php if (empty($produits)): ?>
    <div class="kibo-card" role="status" style="text-align:center; padding:3rem;">
        <p style="font-size:1.1rem; margin-bottom:1rem;">Aucun article ne correspond à votre recherche.</p>
        <a href="/" class="btn-kibo btn-kibo-primary">Afficher tout le catalogue</a>
    </div>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($produits as $p): ?>
            <?php $inStock = (int) $p['stock'] > 0;  
            $imgs = $p['images'] ?? [];
            $mainImg = $imgs[0]['chemin_image'] ?? '/uploads/produits/defaults/default-produit.svg';

            ?>
            <article class="product-card" data-product-id="<?= (int) $p['id'] ?>">
                <div>
                   <div class="product-img-box" style="position:relative; margin-bottom:0.85rem;">
                    <span class="product-ref"><?= e($p['reference']) ?></span>
                    <label style="position:absolute; top:8px; right:8px; cursor:pointer; background:#fff; padding:2px 6px; border-radius:4px; font-size:0.75rem; border:1px solid #cbd5e1; z-index:2;">
                        <input type="checkbox" class="bulk-select-cb" value="<?= (int)$p['id'] ?>" <?= !$inStock ? 'disabled' : '' ?>> Multi
                    </label>

                    <img src="<?= e($mainImg) ?>"
                        alt="<?= e($p['libelle']) ?>"
                        class="main-prod-img"
                        style="width:100%; height:150px; object-fit:contain; border-radius:8px; border:1px solid var(--kibo-border); background:#f8fafc;">

                    <?php if (count($imgs) > 1): ?>
                        <div style="display:flex; gap:0.35rem; margin-top:0.4rem; overflow-x:auto;">
                        <?php foreach ($imgs as $im): ?>
                            <img src="<?= e($im['chemin_image']) ?>"
                                alt="<?= e($im['alt_texte'] ?? $p['libelle']) ?>"
                                class="thumb-prod-img"
                                style="width:38px; height:38px; object-fit:cover; border-radius:4px; cursor:pointer; border:1px solid #cbd5e1;"
                                onclick="this.closest('.product-img-box').querySelector('.main-prod-img').src = this.src;">
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    </div>

                    <div class="product-cat"><?= e($p['categorie_libelle']) ?></div>
                    <h2 class="product-title"><a href="/produits/<?= (int)$p['id'] ?>"><?= e($p['libelle']) ?></a></h2>
                    <p class="product-desc"><?= e($p['description'] ?: 'Article de papeterie standard.') ?></p>
                </div>

                <div>
                    <div class="product-price"><?= number_format((float) $p['prix_unitaire'], 0, ',', ' ') ?> Ar</div>
                    <div class="product-stock <?= $inStock ? '' : 'out' ?>">
                        <?= $inStock ? '✔ En stock (' . (int) $p['stock'] . ' disp.)' : '✖ Rupture de stock' ?>
                    </div>

                    <div class="order-controls">
                        <input type="number" class="qty-input product-qty" value="1" min="1" step="1" required
                            max="<?= max(1, (int) $p['stock']) ?>" <?= !$inStock ? 'disabled' : '' ?>>
                        <button type="button" class="btn-kibo btn-kibo-primary add-single-cart-btn"
                            data-id="<?= (int) $p['id'] ?>" style="flex:1; justify-content:center;" <?= !$inStock ? 'disabled' : '' ?>>
                            + Commander
                        </button>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../layout/footer.php'; ?>