<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel $doctor */
/** @var AppointmentModel[] $appointments */
$appointments = $appointments ?? [];
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';

$countTotal = count($appointments);
$countConfirmed = 0;
$countPending = 0;
foreach ($appointments as $a) {
    if ($a->getStatus() === 'confirmed') $countConfirmed++;
    if ($a->getStatus() === 'pending') $countPending++;
}
?>
<div class="page-header">
    <div>
        <h1>Mon Agenda Médecin</h1>
        <p>
            <?= $e($doctor->getDisplayName()) ?> &bull;
            <strong><?= $e($doctor->getSpecialty() ?: 'Médecine Générale') ?></strong> &bull;
            <?= $e($doctor->getGovernorate()) ?> (<?= number_format($doctor->getConsultationFee(), 0) ?> TND)
        </p>
    </div>
    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
        <a href="index.php?action=profile" class="btn btn-primary">Modifier mon profil (Dr./Pr.)</a>
        <a href="index.php?action=offers" class="btn btn-outline">Voir les offres cliniques</a>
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

<div class="grid-3 mb-24">
    <div class="card">
        <div class="muted" style="font-size:0.8rem;font-weight:600;">TOTAL RENDEZ-VOUS</div>
        <div style="font-size:1.6rem;font-weight:700;margin-top:0.2rem;"><?= $countTotal ?></div>
    </div>
    <div class="card">
        <div class="muted" style="font-size:0.8rem;font-weight:600;">CONFIRMÉS</div>
        <div style="font-size:1.6rem;font-weight:700;margin-top:0.2rem;color:var(--success);"><?= $countConfirmed ?></div>
    </div>
    <div class="card">
        <div class="muted" style="font-size:0.8rem;font-weight:600;">EN ATTENTE</div>
        <div style="font-size:1.6rem;font-weight:700;margin-top:0.2rem;color:var(--warning);"><?= $countPending ?></div>
    </div>
</div>

<?php
$calendarAction = 'doctor_space';
$calendarRole = 'doctor';
require __DIR__ . '/includes/calendar.php';
?>

<section class="card">
    <h2>Patients ayant réservé un rendez-vous</h2>
    <?php if (empty($appointments)): ?>
        <p class="muted">Aucun patient n'a encore réservé de créneau avec vous.</p>
    <?php else: ?>
        <div tabindex="0" role="region" aria-label="Agenda des rendez-vous patients" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Patient</th>
                        <th scope="col">Date &amp; Heure</th>
                        <th scope="col">Motif</th>
                        <th scope="col">CNAM</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Mettre à jour</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $rdv): ?>
                        <?php
                        $st = $rdv->getStatus();
                        $badgeClass = match ($st) {
                            'confirmed' => 'badge-success',
                            'pending'   => 'badge-warning',
                            'cancelled' => 'badge-danger',
                            default     => 'badge-info',
                        };
                        ?>
                        <tr>
                            <th scope="row"><?= $e($rdv->getPatientName()) ?></th>
                            <td data-label="Date & Heure">
                                <strong><?= $e($rdv->getAppointmentDate()) ?></strong> à <?= $e($rdv->getAppointmentTime()) ?>
                            </td>
                            <td data-label="Motif"><?= $e($rdv->getVisitReason()) ?></td>
                            <td data-label="CNAM"><?= strtoupper($e($rdv->getCnamCardType())) ?></td>
                            <td data-label="Statut"><span class="badge <?= $badgeClass ?>"><?= $e($st) ?></span></td>
                            <td data-label="Mettre à jour">
                                <form method="POST" action="index.php?action=doctor_rdv_status" class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                    <input type="hidden" name="appointment_id" value="<?= $rdv->getId() ?>">
                                    <select name="status" style="width:auto;padding:0.3rem 0.5rem;font-size:0.82rem;">
                                        <option value="confirmed" <?= $st === 'confirmed' ? 'selected' : '' ?>>Confirmé</option>
                                        <option value="pending" <?= $st === 'pending' ? 'selected' : '' ?>>En attente</option>
                                        <option value="completed" <?= $st === 'completed' ? 'selected' : '' ?>>Terminé</option>
                                        <option value="cancelled" <?= $st === 'cancelled' ? 'selected' : '' ?>>Annulé</option>
                                    </select>
                                    <button type="submit" class="btn btn-outline btn-sm">Enregistrer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
