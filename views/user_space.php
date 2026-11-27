<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel $user */
/** @var AppointmentModel[] $appointments */
$history = $history ?? [];
$appointments = $appointments ?? [];
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';
?>
<div class="page-header">
    <div>
        <h1>Mon Calendrier &amp; Historique</h1>
        <p>Consultez vos rendez-vous médicaux planifiés et votre historique d'activité.</p>
    </div>
    <a href="index.php?action=profile" class="btn btn-outline btn-sm">
        <i class="fa-solid fa-user-pen" aria-hidden="true"></i> Modifier mes coordonnées
    </a>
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

<div class="alert alert-info">
    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
    <strong>Confidentialité médicale :</strong> Vos fiches médicales sont tenues directement et de façon confidentielle au sein du cabinet de chaque médecin (et de sa secrétaire médicale).
</div>

<?php
$calendarAction = 'user_space';
$calendarRole = 'patient';
require __DIR__ . '/includes/calendar.php';
?>

<section class="card mb-24">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;flex-wrap:wrap;gap:0.5rem;">
        <h2 style="margin:0;">Mes Rendez-vous Médicaux</h2>
        <a href="index.php?action=directory" class="btn btn-outline btn-sm">Nouveau rendez-vous</a>
    </div>

    <?php if (empty($appointments)): ?>
        <p class="muted">Vous n'avez aucun rendez-vous enregistré.</p>
    <?php else: ?>
        <div tabindex="0" role="region" aria-label="Liste de mes rendez-vous" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Médecin</th>
                        <th scope="col">Date &amp; Heure</th>
                        <th scope="col">Motif</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $rdv): ?>
                        <tr>
                            <th scope="row">
                                <?= $e($rdv->getDoctorName()) ?><br>
                                <small class="muted"><?= $e($rdv->getDoctorSpecialty()) ?></small>
                            </th>
                            <td data-label="Date & Heure"><?= $e($rdv->getAppointmentDate()) ?> à <?= $e($rdv->getAppointmentTime()) ?></td>
                            <td data-label="Motif"><?= $e($rdv->getVisitReason()) ?></td>
                            <td data-label="Statut"><span class="badge"><?= $e($rdv->getStatus()) ?></span></td>
                            <td data-label="Actions">
                                <?php if ($rdv->getStatus() !== 'cancelled'): ?>
                                    <form method="POST" action="index.php?action=cancel_rdv" class="inline-form" data-confirm="Annuler ce rendez-vous ?">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="appointment_id" value="<?= $rdv->getId() ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Annuler</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Historique d'activité</h2>
    <?php if (empty($history)): ?>
        <p class="muted">Aucune activité enregistrée pour le moment.</p>
    <?php else: ?>
        <ul class="history-list">
            <?php foreach ($history as $item): ?>
                <li class="history-item">
                    <div style="display:flex;justify-content:space-between;gap:0.5rem;margin-bottom:0.25rem;">
                        <span class="badge badge-info"><?= $e($item['action_type'] ?? '') ?></span>
                        <small class="muted"><?= $e($item['created_at'] ?? '') ?></small>
                    </div>
                    <div><?= $e($item['description'] ?? '') ?></div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
