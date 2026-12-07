/**
 * Rendezvouya — Validation Client JavaScript + Interactions UI
 */
document.addEventListener('DOMContentLoaded', () => {
    const supportsUserInvalid = CSS.supports('selector(:user-invalid)');

    const setFieldError = (input, message) => {
        input.classList.add('input-invalid');
        if (!supportsUserInvalid) {
            input.classList.add('user-invalid-fallback');
            input.classList.remove('user-valid-fallback');
        }
        input.setAttribute('aria-invalid', 'true');
        const group = input.closest('.form-group');
        const errEl = group ? group.querySelector('.field-error') : null;
        if (errEl) {
            errEl.textContent = message;
        }
    };

    const clearFieldError = (input) => {
        input.classList.remove('input-invalid', 'user-invalid-fallback');
        if (!supportsUserInvalid) {
            input.classList.add('user-valid-fallback');
        }
        input.setAttribute('aria-invalid', 'false');
        const group = input.closest('.form-group');
        const errEl = group ? group.querySelector('.field-error') : null;
        if (errEl) {
            errEl.textContent = '';
        }
    };

    const validateInput = (input) => {
        clearFieldError(input);
        const val = input.value.trim();

        if (input.hasAttribute('required') && val === '') {
            setFieldError(input, 'Ce champ est obligatoire.');
            return false;
        }

        const vType = input.dataset.validateType || '';
        if (vType === 'email' && val !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
            setFieldError(input, 'Adresse email invalide.');
            return false;
        }
        if (vType === 'username' && val !== '' && !/^[a-zA-Z0-9_-]{3,50}$/.test(val)) {
            setFieldError(input, '3 à 50 caractères sans espaces (lettres, chiffres, _ ou -).');
            return false;
        }
        if (vType === 'phone' && !/^[0-9]{8}$/.test(val.replace(/\s+/g, ''))) {
            setFieldError(input, 'Numéro tunisien invalide (8 chiffres requis).');
            return false;
        }
        if (vType === 'phone_optional' && val !== '' && !/^[0-9]{8}$/.test(val.replace(/\s+/g, ''))) {
            setFieldError(input, 'Téléphone invalide (8 chiffres requis).');
            return false;
        }
        if (vType === 'future_date' && val !== '') {
            const today = new Date().toISOString().slice(0, 10);
            if (val < today) {
                setFieldError(input, 'Veuillez choisir aujourd\'hui ou une date future.');
                return false;
            }
        }
        if (vType === 'sku' && val !== '' && !/^STK-[A-Z0-9\-]{2,36}$/i.test(val)) {
            setFieldError(input, 'Format SKU invalide (ex: STK-001).');
            return false;
        }
        if (vType === 'positive_number' && val !== '' && (!/^\d+(\.\d+)?$/.test(val) || Number(val) <= 0)) {
            setFieldError(input, 'Veuillez saisir un nombre supérieur à 0.');
            return false;
        }

        const minLen = Number(input.dataset.validateMinlen || 0);
        if (minLen > 0 && val !== '' && val.length < minLen) {
            setFieldError(input, `Minimum ${minLen} caractères requis.`);
            return false;
        }

        const matchId = input.dataset.validateMatch || '';
        if (matchId) {
            const target = document.getElementById(matchId);
            if (target && input.value !== target.value) {
                setFieldError(input, 'Les mots de passe ne correspondent pas.');
                return false;
            }
        }

        return true;
    };

    // Validation après interaction (blur) puis à la saisie si déjà touché, et à la soumission
    document.querySelectorAll('form[data-validate="true"]').forEach((form) => {
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach((input) => {
            input.setAttribute('aria-invalid', 'false');
            let touched = false;
            input.addEventListener('blur', () => {
                touched = true;
                validateInput(input);
            });
            input.addEventListener('input', () => {
                if (touched || input.classList.contains('input-invalid')) {
                    validateInput(input);
                }
            });
        });

        form.addEventListener('submit', (event) => {
            let valid = true;
            let firstInvalid = null;

            inputs.forEach((input) => {
                if (input.disabled) return;
                if (!validateInput(input)) {
                    valid = false;
                    if (!firstInvalid) firstInvalid = input;
                }
            });

            if (form.id === 'checkout-form') {
                const pmSelect = document.getElementById('chk_method');
                if (pmSelect && (pmSelect.value === 'card' || pmSelect.value === 'edinar')) {
                    const holder = document.getElementById('chk_holder');
                    const num = document.getElementById('chk_number');
                    const exp = document.getElementById('chk_exp');
                    const cvv = document.getElementById('chk_cvv');

                    if (holder && holder.value.trim().length < 3) {
                        setFieldError(holder, 'Nom du titulaire requis.');
                        valid = false;
                    }
                    if (num && !/^[0-9]{12,19}$/.test(num.value.replace(/\D+/g, ''))) {
                        setFieldError(num, 'Numéro de carte invalide (12 à 19 chiffres).');
                        valid = false;
                    }
                    if (exp && !/^(0[1-9]|1[0-2])\/[0-9]{2}$/.test(exp.value.trim())) {
                        setFieldError(exp, 'Format MM/AA requis.');
                        valid = false;
                    }
                    if (cvv && !/^[0-9]{3,4}$/.test(cvv.value.trim())) {
                        setFieldError(cvv, '3 ou 4 chiffres requis.');
                        valid = false;
                    }
                }
            }

            if (!valid) {
                event.preventDefault();
                if (firstInvalid) firstInvalid.focus();
            }
        });
    });

    // Menu mobile responsive
    const navToggle = document.getElementById('nav-toggle');
    const navMenu = document.getElementById('primary-nav-links');
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', () => {
            const expanded = navToggle.getAttribute('aria-expanded') === 'true';
            navToggle.setAttribute('aria-expanded', String(!expanded));
            navMenu.classList.toggle('is-open', !expanded);
        });
    }

    // Affichage conditionnel des champs carte bancaire / e-Dinar
    const paymentSelect = document.getElementById('chk_method');
    const cardFields = document.getElementById('card-fields-group');
    if (paymentSelect && cardFields) {
        const toggleCardFields = () => {
            const needsCard = paymentSelect.value === 'card' || paymentSelect.value === 'edinar';
            cardFields.style.display = needsCard ? 'block' : 'none';
        };
        paymentSelect.addEventListener('change', toggleCardFields);
        toggleCardFields();
    }

    // Confirmation suppression
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const msg = form.getAttribute('data-confirm') || 'Confirmer cette action ?';
            if (!window.confirm(msg)) {
                event.preventDefault();
            }
        });
    });

    // Back Office RDV : type de patient (normal / médecin), recherche par nom et exclusion du médecin choisi comme patient
    const rdvPatType = document.getElementById('rdv_patient_type');
    const rdvPatSearch = document.getElementById('rdv_patient_search');
    const rdvPatSelect = document.getElementById('rdv_patient_select');
    const rdvDocSearch = document.getElementById('rdv_doctor_search');
    const rdvDocSelect = document.getElementById('rdv_doctor_select');
    if (rdvPatType && rdvPatSelect && rdvDocSelect) {
        const allPatients = Array.from(rdvPatSelect.options)
            .filter((o) => o.value !== '')
            .map((o) => ({ value: o.value, text: o.textContent || '', ptype: o.dataset.ptype || 'person' }));
        const allDoctors = Array.from(rdvDocSelect.options)
            .filter((o) => o.value !== '')
            .map((o) => ({ value: o.value, text: o.textContent || '' }));

        const rebuildSelect = (selectEl, placeholder, items, currentVal) => {
            selectEl.innerHTML = '';
            const emptyOpt = document.createElement('option');
            emptyOpt.value = '';
            emptyOpt.textContent = placeholder;
            selectEl.appendChild(emptyOpt);

            let kept = false;
            items.forEach((item) => {
                const opt = document.createElement('option');
                opt.value = item.value;
                opt.textContent = item.text;
                if (item.value === currentVal) {
                    opt.selected = true;
                    kept = true;
                }
                selectEl.appendChild(opt);
            });
            if (!kept) selectEl.value = '';
        };

        const rdvDateInput = document.getElementById('rdv_date_input');
        const rdvTimeSelect = document.getElementById('rdv_time_select');
        const rdvSlotDuration = document.getElementById('rdv_slot_duration');

        const refreshDoctorSlots = async () => {
            if (!rdvTimeSelect) return;
            const docId = rdvDocSelect.value;
            const dateVal = rdvDateInput ? rdvDateInput.value : '';
            const patId = rdvPatSelect.value || '0';

            if (!docId || !dateVal) {
                rdvTimeSelect.innerHTML = '<option value="">— Choisir d\'abord un médecin —</option>';
                if (rdvSlotDuration) rdvSlotDuration.classList.add('is-hidden');
                return;
            }

            rdvTimeSelect.innerHTML = '<option value="">Chargement des créneaux...</option>';
            try {
                const resp = await fetch(
                    `index.php?action=doctor_slots&doctor_id=${encodeURIComponent(docId)}&date=${encodeURIComponent(dateVal)}&patient_id=${encodeURIComponent(patId)}`,
                    { credentials: 'same-origin' }
                );
                const data = await resp.json();
                if (rdvSlotDuration && data.duration) {
                    rdvSlotDuration.textContent = `Séance : ${data.duration} min`;
                    rdvSlotDuration.classList.remove('is-hidden');
                }

                const slots = Array.isArray(data.slots) ? data.slots : [];
                rdvTimeSelect.innerHTML = '';
                let firstAvail = '';

                slots.forEach((slot) => {
                    const opt = document.createElement('option');
                    opt.value = slot.time;
                    opt.textContent = slot.available ? slot.time : `${slot.time} (Occupé)`;
                    opt.disabled = !slot.available;
                    if (slot.available && !firstAvail) {
                        firstAvail = slot.time;
                        opt.selected = true;
                    }
                    rdvTimeSelect.appendChild(opt);
                });

                if (!firstAvail) {
                    const emptyOpt = document.createElement('option');
                    emptyOpt.value = '';
                    emptyOpt.textContent = 'Aucun créneau libre à cette date';
                    emptyOpt.selected = true;
                    rdvTimeSelect.prepend(emptyOpt);
                }
            } catch (err) {
                rdvTimeSelect.innerHTML = '<option value="">Impossible de charger les créneaux</option>';
            }
        };

        const refreshDoctors = () => {
            const q = (rdvDocSearch ? rdvDocSearch.value : '').trim().toLowerCase();
            const excludedDoctorId = rdvPatType.value === 'doctor' ? rdvPatSelect.value : '';
            const filtered = allDoctors.filter((d) => {
                if (excludedDoctorId && d.value === excludedDoctorId) return false;
                return !q || d.text.toLowerCase().includes(q);
            });
            rebuildSelect(rdvDocSelect, '— Choisir un médecin —', filtered, rdvDocSelect.value);
            refreshDoctorSlots();
        };

        const refreshPatients = () => {
            const ptype = rdvPatType.value;
            const q = (rdvPatSearch ? rdvPatSearch.value : '').trim().toLowerCase();
            const filtered = allPatients.filter((p) => p.ptype === ptype && (!q || p.text.toLowerCase().includes(q)));
            const label = ptype === 'doctor' ? '— Choisir un médecin (patient) —' : '— Choisir un patient —';
            rebuildSelect(rdvPatSelect, label, filtered, rdvPatSelect.value);
            refreshDoctors();
        };

        rdvPatType.addEventListener('change', () => {
            if (rdvPatSearch) rdvPatSearch.value = '';
            rdvPatSelect.value = '';
            refreshPatients();
        });
        if (rdvPatSearch) rdvPatSearch.addEventListener('input', refreshPatients);
        rdvPatSelect.addEventListener('change', refreshDoctors);
        if (rdvDocSearch) rdvDocSearch.addEventListener('input', refreshDoctors);
        rdvDocSelect.addEventListener('change', refreshDoctorSlots);
        if (rdvDateInput) rdvDateInput.addEventListener('change', refreshDoctorSlots);

        refreshPatients();
    }

    // Affichage dynamique des champs Médecin dans l'Admin (Création & Édition)
    const bindDoctorRoleFields = (roleSelect, fieldSelector) => {
        if (!roleSelect) return () => {};
        const groups = document.querySelectorAll(fieldSelector);
        const update = () => {
            const isDoctor = roleSelect.value === 'doctor';
            groups.forEach((group) => {
                group.classList.toggle('is-hidden', !isDoctor);
                group.querySelectorAll('input, select, textarea').forEach((el) => {
                    el.disabled = !isDoctor;
                });
            });
        };
        roleSelect.addEventListener('change', update);
        update();
        return update;
    };

    const createRoleSelect = document.getElementById('create_role');
    const createFullNameInput = document.getElementById('create_full_name');
    const syncCreateFields = bindDoctorRoleFields(createRoleSelect, '.js-create-doctor-field');
    if (createRoleSelect && createFullNameInput) {
        const updateCreatePlaceholder = () => {
            const placeholders = {
                doctor: 'ex: Dr. Sami Gharbi',
                secretary: 'ex: Sarra Ben Youssef',
                clinic: 'ex: Clinique El Manar',
                admin: 'ex: Admin Rendezvouya',
            };
            createFullNameInput.placeholder = placeholders[createRoleSelect.value] || 'ex: Amine Ben Ali';
        };
        createRoleSelect.addEventListener('change', updateCreatePlaceholder);
        updateCreatePlaceholder();
    }

    const editRoleSelect = document.getElementById('edit_role');
    const syncEditFields = bindDoctorRoleFields(editRoleSelect, '.js-edit-doctor-field');

    // Panneau d'édition utilisateur (Back Office)
    const editPanel = document.getElementById('edit-user-panel');
    const closeEditBtn = document.getElementById('close-edit-panel');
    if (editPanel) {
        document.querySelectorAll('.js-edit-user').forEach((btn) => {
            btn.addEventListener('click', () => {
                const setVal = (id, val) => {
                    const el = document.getElementById(id);
                    if (el) el.value = val || '';
                };
                setVal('edit_user_id', btn.dataset.id);
                setVal('edit_username', btn.dataset.username);
                setVal('edit_full_name', btn.dataset.fullname);
                setVal('edit_email', btn.dataset.email);
                setVal('edit_role', btn.dataset.role);
                setVal('edit_doctor_title', btn.dataset.doctortitle || 'Dr.');
                setVal('edit_phone', btn.dataset.phone);
                setVal('edit_governorate', btn.dataset.governorate);
                setVal('edit_specialty', btn.dataset.specialty);
                setVal('edit_fee', btn.dataset.fee);
                syncEditFields();

                const badge = document.getElementById('edit-user-badge');
                if (badge) badge.textContent = '#' + (btn.dataset.id || '') + ' ' + (btn.dataset.username || '');

                editPanel.classList.remove('is-hidden');
                editPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });

        if (closeEditBtn) {
            closeEditBtn.addEventListener('click', () => {
                editPanel.classList.add('is-hidden');
            });
        }
    }

    // Inscription : affichage dynamique des champs Médecin (Dr./Pr., spécialité, tarif)
    const regRole = document.getElementById('reg_role');
    const regDoctorFields = document.getElementById('register-doctor-fields');
    if (regRole && regDoctorFields) {
        const regTitle = document.getElementById('reg_doctor_title');
        const regSpec = document.getElementById('reg_specialty');
        const regFee = document.getElementById('reg_fee');
        const regFullNameLabel = document.getElementById('reg_fullname_label');
        const regFullNameInput = document.getElementById('reg_fullname');

        const toggleRoleFields = () => {
            const role = regRole.value;
            const isDoctor = role === 'doctor';
            regDoctorFields.classList.toggle('is-hidden', !isDoctor);
            if (regTitle) {
                regTitle.disabled = !isDoctor;
                regTitle.required = isDoctor;
            }
            if (regSpec) {
                regSpec.disabled = !isDoctor;
                regSpec.required = isDoctor;
            }
            if (regFee) {
                regFee.disabled = !isDoctor;
            }
            if (regFullNameLabel && regFullNameInput) {
                if (role === 'clinic') {
                    regFullNameLabel.textContent = 'Nom de la clinique *';
                    regFullNameInput.placeholder = 'ex: Clinique Internationale Carthage';
                } else if (isDoctor) {
                    regFullNameLabel.textContent = 'Nom et prénom (sans Dr./Pr.) *';
                    regFullNameInput.placeholder = 'ex: Amira Khelifi';
                } else {
                    regFullNameLabel.textContent = 'Nom complet *';
                    regFullNameInput.placeholder = 'ex: Youssef Ben Ali';
                }
            }
        };

        regRole.addEventListener('change', toggleRoleFields);
        toggleRoleFields();
    }

    // Connexion : pré-remplir l'email dans "Mot de passe oublié ?"
    const forgotLink = document.getElementById('forgot-password-link');
    const loginEmail = document.getElementById('login_email');
    if (forgotLink && loginEmail) {
        forgotLink.addEventListener('click', () => {
            const val = loginEmail.value.trim();
            forgotLink.href = val
                ? 'index.php?action=forgot_password&email=' + encodeURIComponent(val)
                : 'index.php?action=forgot_password';
        });
    }
});
