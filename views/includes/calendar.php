<?php

$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
$calendarMonth = preg_match('/^\d{4}-\d{2}$/', (string) ($calendarMonth ?? '')) ? (string) $calendarMonth : date('Y-m');
$calendarAction = (string) ($calendarAction ?? 'user_space');
$calendarRole = (string) ($calendarRole ?? 'patient');

$firstDayTs = strtotime($calendarMonth . '-01');
$daysInMonth = (int) date('t', $firstDayTs);
$startWeekday = (int) date('N', $firstDayTs); 
$prevMonth = date('Y-m', strtotime('-1 month', $firstDayTs));
$nextMonth = date('Y-m', strtotime('+1 month', $firstDayTs));
$today = date('Y-m-d');

$monthsFr = [
    '01' => 'Janvier', '02' => 'Février', '03' => 'Mars', '04' => 'Avril',
    '05' => 'Mai', '06' => 'Juin', '07' => 'Juillet', '08' => 'Août',
    '09' => 'Septembre', '10' => 'Octobre', '11' => 'Novembre', '12' => 'Décembre',
];
$monthLabel = ($monthsFr[date('m', $firstDayTs)] ?? date('F', $firstDayTs)) . ' ' . date('Y', $firstDayTs);

$eventsByDate = [];
foreach (($appointments ?? []) as $rdv) {
    $d = $rdv->getAppointmentDate();
    if (!isset($eventsByDate[$d])) {
        $eventsByDate[$d] = [];
    }
    $eventsByDate[$d][] = $rdv;
}
?>
<section class="card mb-24">
    <div class="calendar-header">
        <div>
            <h2 style="margin:0;">Calendrier — <?= $e($monthLabel) ?></h2>
            <small class="muted">
                <?= $calendarRole === 'doctor' ? 'Vos patients planifiés sur le mois' : 'Vos rendez-vous médicaux planifiés' ?>
            </small>
        </div>
        <div class="calendar-nav">
            <a href="index.php?action=<?= $e($calendarAction) ?>&month=<?= $e($prevMonth) ?>" class="btn btn-outline btn-sm">&larr; Précédent</a>
            <a href="index.php?action=<?= $e($calendarAction) ?>&month=<?= date('Y-m') ?>" class="btn btn-outline btn-sm">Aujourd'hui</a>
            <a href="index.php?action=<?= $e($calendarAction) ?>&month=<?= $e($nextMonth) ?>" class="btn btn-outline btn-sm">Suivant &rarr;</a>
        </div>
    </div>

    <div class="calendar-grid">
        <?php foreach (['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $dayName): ?>
            <div class="calendar-weekday"><?= $dayName ?></div>
        <?php endforeach; ?>

        <?php for ($blank = 1; $blank < $startWeekday; $blank++): ?>
            <div class="calendar-day calendar-day--empty"></div>
        <?php endfor; ?>

        <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
            <?php
            $dateStr = $calendarMonth . '-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
            $dayEvents = $eventsByDate[$dateStr] ?? [];
            $isToday = ($dateStr === $today);
            ?>
            <div class="calendar-day <?= $isToday ? 'is-today' : '' ?>">
                <div class="calendar-day-num"><?= $day ?></div>
                <?php foreach ($dayEvents as $ev): ?>
                    <?php
                    $who = $calendarRole === 'doctor' ? $ev->getPatientName() : $ev->getDoctorName();
                    $status = $ev->getStatus();
                    ?>
                    <div class="cal-event cal-event--<?= $e($status) ?>" title="<?= $e($ev->getAppointmentTime() . ' — ' . $who . ' (' . $ev->getVisitReason() . ')') ?>">
                        <strong><?= $e($ev->getAppointmentTime()) ?></strong> <?= $e($who) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endfor; ?>
    </div>
</section>
