<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var ProductModel[] $products */
/** @var OrderModel[] $orders */
$categories = $categories ?? [];
$products = $products ?? [];
$selectedCategory = (int) ($selectedCategory ?? 0);
$cart = $cart ?? ['items' => [], 'total' => 0.0];
$orders = $orders ?? [];
$govs = $governorates ?? [];
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';
?>
<div class="page-header">
    <div>
        <h1>Parapharmacie &amp; Commandes</h1>
        <p>Produits médicaux par catégorie, panier en session et paiement sécurisé.</p>
    </div>
</div>

<?php if ($flashSuccess !== ''): ?>
    <div class="alert alert-success"><?= $e($flashSuccess) ?></div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" role="alert">
        <?php foreach ($errors as $err): ?>
            <div><?= $e($err) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card mb-24">
    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
        <a href="index.php?action=store" class="btn btn-sm <?= $selectedCategory === 0 ? 'btn-primary' : 'btn-outline' ?>">Toutes les catégories</a>
        <?php foreach ($categories as $cat): ?>
            <a href="index.php?action=store&category_id=<?= (int) $cat['id'] ?>" class="btn btn-sm <?= $selectedCategory === (int) $cat['id'] ? 'btn-primary' : 'btn-outline' ?>">
                <?= $e($cat['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="grid-2 mb-24">
    <div>
        <h2 style="margin-top:0;">Catalogue Produits</h2>
        <?php if (empty($products)): ?>
            <div class="card"><p class="muted">Aucun produit dans cette catégorie.</p></div>
        <?php else: ?>
            <div class="form-stack">
                <?php foreach ($products as $prod): ?>
                    <article class="card">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;">
                            <div>
                                <h3 style="margin-bottom:0.25rem;"><?= $e($prod->getName()) ?></h3>
                                <div style="display:flex;gap:0.4rem;flex-wrap:wrap;margin-bottom:0.5rem;">
                                    <span class="badge"><?= $e($prod->getCategoryName()) ?></span>
                                    <span class="badge <?= $prod->getStock() > 0 ? 'badge-success' : 'badge-danger' ?>">
                                        Stock : <?= $prod->getStock() ?>
                                    </span>
                                    <?php if ($prod->isCnamReimbursable()): ?>
                                        <span class="badge badge-info">CNAM</span>
                                    <?php endif; ?>
                                </div>
                                <p class="muted" style="font-size:0.88rem;margin:0;"><?= $e($prod->getDescription()) ?></p>
                            </div>
                            <div class="price-tag"><?= number_format($prod->getPriceTnd(), 2) ?> TND</div>
                        </div>

                        <?php if ($prod->getStock() > 0): ?>
                            <form method="POST" action="index.php?action=cart_add" class="inline-form mt-16" data-validate="true" novalidate>
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                <input type="hidden" name="product_id" value="<?= $prod->getId() ?>">
                                <input type="number" name="qty" value="1" min="1" max="<?= $prod->getStock() ?>" style="width:80px;" required data-validate-type="positive_number">
                                <button type="submit" class="btn btn-primary btn-sm">Ajouter au panier</button>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <aside class="card" style="align-self:start;">
        <h2>Mon Panier &amp; Paiement</h2>
        <?php if (empty($cart['items'])): ?>
            <p class="muted">Votre panier est vide.</p>
        <?php else: ?>
            <div class="form-stack mb-16">
                <?php foreach ($cart['items'] as $item): ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:0.5rem 0;border-bottom:1px solid var(--border);">
                        <div>
                            <strong><?= $e($item['name'] ?? '') ?></strong><br>
                            <small class="muted"><?= (int) ($item['qty'] ?? 1) ?> x <?= number_format((float) ($item['price_tnd'] ?? 0), 2) ?> TND = <strong><?= number_format((float) ($item['line_total'] ?? 0), 2) ?> TND</strong></small>
                        </div>
                        <form method="POST" action="index.php?action=cart_remove" class="inline-form">
                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                            <input type="hidden" name="product_id" value="<?= (int) ($item['id'] ?? 0) ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Retirer</button>
                        </form>
                    </div>
                <?php endforeach; ?>
                <div style="display:flex;justify-content:space-between;font-weight:700;font-size:1.05rem;">
                    <span>Total</span>
                    <span><?= number_format((float) $cart['total'], 2) ?> TND</span>
                </div>
            </div>

            <form method="POST" action="index.php?action=checkout" id="checkout-form" class="form-stack" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">

                <div class="form-group">
                    <label for="chk_name">Nom complet *</label>
                    <input type="text" id="chk_name" name="customer_name" autocomplete="name" required data-validate-minlen="3">
                    <small class="field-error" aria-live="polite"></small>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="chk_phone">Téléphone *</label>
                        <input type="tel" id="chk_phone" name="customer_phone" placeholder="22345678" autocomplete="tel" required data-validate-type="phone">
                        <small class="field-error" aria-live="polite"></small>
                    </div>
                    <div class="form-group">
                        <label for="chk_gov">Gouvernorat *</label>
                        <select id="chk_gov" name="governorate" required>
                            <?php foreach ($govs as $gov): ?>
                                <option value="<?= $e($gov) ?>"><?= $e($gov) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="chk_addr">Adresse de livraison (min. 8 caractères) *</label>
                    <input type="text" id="chk_addr" name="delivery_address" autocomplete="street-address" required data-validate-minlen="8">
                    <small class="field-error" aria-live="polite"></small>
                </div>

                <div class="form-group">
                    <label for="chk_method">Mode de paiement *</label>
                    <select id="chk_method" name="payment_method" required>
                        <option value="card">Carte Bancaire</option>
                        <option value="edinar">Carte e-Dinar</option>
                        <option value="cash_on_delivery">Espèces à la livraison</option>
                    </select>
                </div>

                <div id="card-fields-group" class="form-stack">
                    <div class="form-group">
                        <label for="chk_holder">Titulaire de la carte *</label>
                        <input type="text" id="chk_holder" name="card_holder" autocomplete="cc-name">
                        <small class="field-error" aria-live="polite"></small>
                    </div>
                    <div class="form-group">
                        <label for="chk_number">Numéro de carte *</label>
                        <input type="text" id="chk_number" name="card_number" placeholder="4242 4242 4242 4242" autocomplete="cc-number">
                        <small class="field-error" aria-live="polite"></small>
                    </div>
                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="chk_exp">Expiration (MM/AA) *</label>
                            <input type="text" id="chk_exp" name="card_expiry" placeholder="12/28" autocomplete="cc-exp">
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                        <div class="form-group">
                            <label for="chk_cvv">CVV *</label>
                            <input type="text" id="chk_cvv" name="card_cvv" placeholder="123" autocomplete="cc-csc">
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Valider la commande</button>
            </form>
        <?php endif; ?>
    </aside>
</div>

<section class="card">
    <h2>Mes Commandes</h2>
    <?php if (empty($orders)): ?>
        <p class="muted">Aucune commande passée pour le moment.</p>
    <?php else: ?>
        <div tabindex="0" role="region" aria-label="Historique de mes commandes" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Articles</th>
                        <th scope="col">Paiement</th>
                        <th scope="col">Total</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Date</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $ord): ?>
                        <tr>
                            <th scope="row"><?= $e($ord->getItemsSummary()) ?></th>
                            <td data-label="Paiement"><?= $e($ord->getPaymentMethod()) ?></td>
                            <td data-label="Total"><?= number_format($ord->getTotalTnd(), 2) ?> TND</td>
                            <td data-label="Statut"><span class="badge"><?= $e($ord->getStatus()) ?></span></td>
                            <td data-label="Date"><?= $e($ord->getCreatedAt()) ?></td>
                            <td data-label="Actions">
                                <?php if ($ord->getStatus() === 'pending'): ?>
                                    <div style="display:flex;flex-direction:column;gap:0.4rem;align-items:flex-start;">
                                        <details>
                                            <summary class="btn btn-outline btn-sm" style="cursor:pointer;list-style:none;">Modifier livraison</summary>
                                            <form method="POST" action="index.php?action=order_update" class="form-stack mt-16" style="min-width:220px;" data-validate="true" novalidate>
                                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                                <input type="hidden" name="order_id" value="<?= $ord->getId() ?>">
                                                <div class="form-group">
                                                    <label>Téléphone *</label>
                                                    <input type="tel" name="customer_phone" value="<?= $e($ord->getCustomerPhone()) ?>" required data-validate-type="phone">
                                                    <small class="field-error"></small>
                                                </div>
                                                <div class="form-group">
                                                    <label>Gouvernorat</label>
                                                    <select name="governorate">
                                                        <?php foreach ($govs as $gov): ?>
                                                            <option value="<?= $e($gov) ?>" <?= $ord->getGovernorate() === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="form-group">
                                                    <label>Adresse (min. 8 car.) *</label>
                                                    <input type="text" name="delivery_address" value="<?= $e($ord->getDeliveryAddress()) ?>" required data-validate-minlen="8">
                                                    <small class="field-error"></small>
                                                </div>
                                                <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                            </form>
                                        </details>
                                        <form method="POST" action="index.php?action=order_delete" class="inline-form" data-confirm="Annuler et supprimer cette commande ?">
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                            <input type="hidden" name="order_id" value="<?= $ord->getId() ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Annuler</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
