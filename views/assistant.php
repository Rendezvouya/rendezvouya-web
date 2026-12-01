<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
$aiResult = $aiResult ?? null;
$recentConsultations = $recentConsultations ?? [];
$errors = $errors ?? [];
?>
<div class="page-header">
    <div>
        <h1>Assistant Symptômes &amp; Secrétaire IA</h1>
        <p>Décrivez vos symptômes pour être orienté(e) vers la bonne spécialité médicale.</p>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" role="alert">
        <?php foreach ($errors as $err): ?>
            <div><?= $e($err) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="grid-2 mb-24">
    <section class="card">
        <h2>Analyser mes symptômes</h2>
        <form method="POST" action="index.php?action=assistant" class="form-stack" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">

            <div class="form-group">
                <label for="ai_age">Tranche d'âge</label>
                <select id="ai_age" name="age_group">
                    <option value="adult">Adulte</option>
                    <option value="child">Enfant / Bébé</option>
                    <option value="senior">Senior</option>
                </select>
            </div>

            <div class="form-group">
                <label for="ai_symptoms">Symptômes *</label>
                <textarea id="ai_symptoms" name="symptoms" rows="4" placeholder="Ex: palpitations, fièvre enfant, douleur oreille, éruption cutanée..." required data-validate-minlen="4"></textarea>
                <small class="field-error" aria-live="polite"></small>
            </div>

            <button type="submit" class="btn btn-primary">Analyser &amp; Orienter</button>
        </form>
    </section>

    <section class="card">
        <h2>Résultat de l'orientation</h2>
        <?php if (is_array($aiResult) && !empty($aiResult['success'])): ?>
            <div class="alert <?= !empty($aiResult['is_emergency']) ? 'alert-danger' : 'alert-info' ?>">
                <strong><?= $e($aiResult['urgency_badge'] ?? '') ?></strong>
            </div>
            <p>
                <span class="badge <?= ($aiResult['ai_source'] ?? '') === 'gemini' ? 'badge-success' : 'badge-info' ?>">
                    <?= ($aiResult['ai_source'] ?? '') === 'gemini' ? 'Propulsé par Gemini IA' : 'Mode hors-ligne (moteur de règles)' ?>
                </span>
            </p>
            <p><strong>Spécialité recommandée :</strong> <?= $e($aiResult['recommended_specialty'] ?? '') ?></p>
            <p><strong>Médecin suggéré :</strong> <?= $e($aiResult['recommended_doctor'] ?? '') ?></p>
            <p class="muted"><?= $e($aiResult['guidance'] ?? '') ?></p>
            <a href="index.php?action=directory&specialty=<?= urlencode((string) ($aiResult['recommended_specialty'] ?? '')) ?>" class="btn btn-primary mt-16">
                Prendre rendez-vous en <?= $e($aiResult['recommended_specialty'] ?? '') ?>
            </a>
        <?php else: ?>
            <p class="muted">Remplissez le formulaire à gauche pour obtenir une recommandation de spécialiste.</p>
        <?php endif; ?>
    </section>
</div>

<section class="card">
    <h2>Historique de mes orientations IA</h2>
    <?php if (empty($recentConsultations)): ?>
        <p class="muted">Aucune orientation enregistrée.</p>
    <?php else: ?>
        <div tabindex="0" role="region" aria-label="Historique des consultations IA" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Symptômes</th>
                        <th scope="col">Spécialité</th>
                        <th scope="col">Médecin suggéré</th>
                        <th scope="col">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentConsultations as $c): ?>
                        <tr>
                            <th scope="row"><?= $e($c['symptoms'] ?? '') ?></th>
                            <td data-label="Spécialité"><span class="badge badge-info"><?= $e($c['recommended_specialty'] ?? '') ?></span></td>
                            <td data-label="Médecin"><?= $e($c['recommended_doctor'] ?? '') ?></td>
                            <td data-label="Date"><?= $e($c['created_at'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
