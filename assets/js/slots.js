/**
 * Rendezvouya — Sélecteur dynamique des créneaux disponibles par médecin & spécialité
 * Charge les créneaux réels (libres / occupés) depuis index.php?action=doctor_slots
 */
document.addEventListener('DOMContentLoaded', () => {
    const pickers = document.querySelectorAll('.js-slot-picker[data-doctor-id]');
    if (!pickers.length) return;

    const loadSlots = async (picker) => {
        const doctorId = picker.dataset.doctorId;
        const form = picker.closest('form');
        if (!form || !doctorId) return;

        const dateInput = form.querySelector('input[name="appointment_date"]');
        const timeInput = form.querySelector('input[name="appointment_time"]');
        const durationLabel = picker.querySelector('.js-slot-duration');
        const grid = picker.querySelector('.js-slot-grid');
        if (!dateInput || !timeInput || !grid) return;

        const dateVal = dateInput.value;
        if (!dateVal) return;

        grid.innerHTML = '<span class="muted" style="font-size:0.8rem;">Chargement des créneaux...</span>';
        timeInput.value = '';

        try {
            const resp = await fetch(
                `index.php?action=doctor_slots&doctor_id=${encodeURIComponent(doctorId)}&date=${encodeURIComponent(dateVal)}`,
                { credentials: 'same-origin' }
            );
            const data = await resp.json();
            if (durationLabel && data.duration) {
                durationLabel.textContent = `Séance : ${data.duration} min`;
            }

            const slots = Array.isArray(data.slots) ? data.slots : [];
            grid.innerHTML = '';
            let firstSelected = false;

            slots.forEach((slot) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'slot-chip' + (slot.available ? '' : ' slot-chip--booked');
                btn.textContent = slot.available ? slot.time : `${slot.time} (Occupé)`;
                btn.disabled = !slot.available;

                if (slot.available) {
                    if (!firstSelected) {
                        btn.classList.add('slot-chip--selected');
                        timeInput.value = slot.time;
                        firstSelected = true;
                    }
                    btn.addEventListener('click', () => {
                        grid.querySelectorAll('.slot-chip--selected').forEach((el) => el.classList.remove('slot-chip--selected'));
                        btn.classList.add('slot-chip--selected');
                        timeInput.value = slot.time;
                    });
                }
                grid.appendChild(btn);
            });

            if (!firstSelected) {
                grid.innerHTML = '<span class="muted" style="font-size:0.82rem;">Aucun créneau libre à cette date. Choisissez un autre jour.</span>';
            }
        } catch (err) {
            grid.innerHTML = '<span class="muted" style="font-size:0.82rem;">Impossible de charger les créneaux.</span>';
        }
    };

    pickers.forEach((picker) => {
        const form = picker.closest('form');
        const dateInput = form ? form.querySelector('input[name="appointment_date"]') : null;
        if (dateInput) {
            dateInput.addEventListener('change', () => {
                picker.dataset.loaded = '1';
                loadSlots(picker);
            });
        }
        if (form && !form.hasAttribute('hidden')) {
            picker.dataset.loaded = '1';
            loadSlots(picker);
        }
    });

    document.querySelectorAll('.js-toggle-booking').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.target;
            const panel = targetId ? document.getElementById(targetId) : null;
            if (!panel) return;

            const isHidden = panel.hasAttribute('hidden');
            if (isHidden) {
                panel.removeAttribute('hidden');
                btn.setAttribute('aria-expanded', 'true');
                btn.innerHTML = '<i class="fa-solid fa-chevron-up" aria-hidden="true"></i> Masquer';
                const picker = panel.querySelector('.js-slot-picker[data-doctor-id]');
                if (picker && !picker.dataset.loaded) {
                    picker.dataset.loaded = '1';
                    loadSlots(picker);
                }
            } else {
                panel.setAttribute('hidden', '');
                btn.setAttribute('aria-expanded', 'false');
                btn.innerHTML = '<i class="fa-solid fa-calendar-plus" aria-hidden="true"></i> Prendre rendez-vous';
            }
        });
    });
});
