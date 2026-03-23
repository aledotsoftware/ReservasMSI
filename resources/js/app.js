import './bootstrap';
import * as bootstrap from 'bootstrap';
import { jsPDF } from 'jspdf';

const qs = (selector) => document.querySelector(selector);

document.addEventListener('DOMContentLoaded', () => {
    const strictEmailRegex = /^(?=.{6,254}$)(?=.{1,64}@)[a-z0-9.!#$%&'*+/=?^_`{|}~-]+@[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+$/i;
    const reservationTimezone = document.querySelector('meta[name="reservation-timezone"]')?.content || 'America/Argentina/Buenos_Aires';

    const elements = {
        settingsForm: qs('#settings-form'),
        lastCallBuffer: qs('#last_call_buffer'),
        allowHolidays: qs('#allow_feriados'),
        holidayDates: qs('#holiday_dates'),
        holidayDateInput: qs('#holiday_date_input'),
        holidayDateAdd: qs('#holiday_date_add'),
        holidayDateList: qs('#holiday_date_list'),
        settingsSaveLabel: qs('#settings-save-label'),
        settingsSummary: qs('#settings-summary'),
        dashboardSummary: qs('#dashboard-summary'),
        listingDate: qs('#listing_date'),
        listingSearch: qs('#listing_search'),
        listingResults: qs('#listing-results'),
        listingSpinner: qs('#listing-spinner'),
        reservationForm: qs('#reservation-form'),
        reservationDate: qs('#reservation_date'),
        reservationTime: qs('#reservation_time'),
        peopleCount: qs('#people_count'),
        customerEmail: qs('#customer_email'),
        bookingFeedback: qs('#booking-feedback'),
        bookingSummary: qs('#booking-summary'),
        bookingProgress: qs('#booking-progress'),
        currentTimeDisplay: qs('#current-time-display'),
        currentBufferDisplay: qs('#current-buffer-display'),
        slotOptions: qs('#slot-options'),
        slotEmpty: qs('#slot-empty'),
        slotHelper: qs('#slot-helper'),
        slotLoadingOverlay: qs('#slot-loading-overlay'),
        wizardBack: qs('#wizard-back'),
        wizardNext: qs('#wizard-next'),
        wizardConfirm: qs('#wizard-confirm'),
        wizardLayout: qs('#wizard-layout'),
        wizardMain: qs('#wizard-main'),
        wizardSide: qs('#wizard-side'),
        wizardSteps: Array.from(document.querySelectorAll('.wizard-step')),
        wizardIndicators: Array.from(document.querySelectorAll('[data-step-indicator]')),
        wizardProgress: qs('.wizard-progress'),
        wizardActions: qs('.wizard-actions'),
        wizardConfirmationScreen: qs('#wizard-confirmation-screen'),
        confirmationTicket: qs('#confirmation-ticket'),
        reservationSuccessAudio: qs('#reservation-success-audio'),
        guestOptions: Array.from(document.querySelectorAll('[data-guest-option]')),
        openSettings: qs('[data-open-settings]'),
        toastEl: qs('#liveToast'),
        toastTitle: qs('#toast-title'),
        toastMessage: qs('#toast-message'),
        toastTime: qs('#toast-time'),
        toastHeader: qs('#toast-header'),
    };

    const toast = elements.toastEl ? new bootstrap.Toast(elements.toastEl, { delay: 5000 }) : null;
    const settingsModal = qs('#settingsModal') ? new bootstrap.Modal(qs('#settingsModal')) : null;
    const currentUrl = new URL(window.location.href);
    const initialListingDate = currentUrl.searchParams.get('date');
    let slotLoadingOverlayTimer = null;

    let state = {
        settings: {
            last_call_buffer: 15,
            allow_feriados: false,
            holiday_dates: [],
            timezone: reservationTimezone,
        },
        today: getReservationNow(reservationTimezone).date,
        selectedSlot: null,
        currentStep: 1,
        maxVisitedStep: 1,
        confirmedReservation: null,
        availabilityCache: new Map(),
        occupancyData: null,
        occupancySearch: '',
        isSubmittingReservation: false,
    };

    if (elements.customerEmail) {
        const storedEmail = window.localStorage.getItem('customer_email');
        if (storedEmail) {
            elements.customerEmail.value = storedEmail;
        }

        elements.customerEmail.addEventListener('input', (event) => {
            const normalized = String(event.target.value || '').trim().toLowerCase();
            if (event.target.value !== normalized) {
                event.target.value = normalized;
            }

            window.localStorage.setItem('customer_email', normalized);
            renderProgressSummary();
        });
    }

    elements.guestOptions.forEach((button) => {
        button.addEventListener('click', () => {
            elements.guestOptions.forEach((item) => item.classList.remove('active'));
            button.classList.add('active');
            elements.peopleCount.value = button.dataset.guestOption;
            renderProgressSummary();
        });
    });

    elements.openSettings?.addEventListener('click', async (event) => {
        event.preventDefault();
        settingsModal?.show();
        await loadSettings();
    });

    elements.holidayDateAdd?.addEventListener('click', () => {
        const value = elements.holidayDateInput?.value;

        if (!value) {
            showToast('Preferencias', 'Elegí una fecha para agregarla como feriado.', 'danger');
            return;
        }

        state.settings.holiday_dates = Array.from(new Set([...(state.settings.holiday_dates || []), value])).sort();
        renderHolidayDateList();
        elements.holidayDateInput.value = '';
    });

    elements.settingsForm?.addEventListener('submit', saveSettings);

    if (elements.reservationForm) {
        elements.reservationDate.value = state.today;
        elements.reservationDate.min = state.today;
        elements.reservationDate.addEventListener('change', () => {
            clearSlots();
            renderProgressSummary();
        });
        elements.peopleCount.addEventListener('input', () => {
            elements.guestOptions.forEach((item) => item.classList.remove('active'));
            clearSlots();
            renderProgressSummary();
        });
        elements.wizardBack.addEventListener('click', goToPreviousStep);
        elements.wizardNext.addEventListener('click', goToNextStep);
        elements.reservationForm.addEventListener('submit', submitReservation);
        renderProgressSummary();
        updateWizardUI();
    }

    if (elements.listingDate) {
        elements.listingDate.value = initialListingDate || state.today;
        elements.listingDate.addEventListener('change', () => {
            syncOccupancyUrl();
            fetchOccupancy(elements.listingDate.value);
        });
    }

    elements.listingSearch?.addEventListener('input', (event) => {
        state.occupancySearch = event.target.value.trim();

        if (state.occupancyData) {
            renderListing(state.occupancyData);
        }
    });

    window.addEventListener('resize', () => {
        if (state.occupancyData && elements.listingResults) {
            renderListing(state.occupancyData);
        }
    });

    document.addEventListener('click', (event) => {
        const action = event.target.closest('[data-action]');
        const stepTarget = event.target.closest('[data-step-target]');

        if (stepTarget && elements.reservationForm && !state.confirmedReservation) {
            handleSummaryStepNavigation(Number(stepTarget.dataset.stepTarget));
            return;
        }

        if (!action) return;

        if (action.dataset.action === 'copy-reservation') {
            copyReservation();
        }

        if (action.dataset.action === 'share-email') {
            shareByEmail();
        }

        if (action.dataset.action === 'share-whatsapp') {
            shareByWhatsApp();
        }

        if (action.dataset.action === 'download-pdf') {
            downloadReservationPdf();
        }
    });

    loadSettings().then(async () => {
        updateCurrentTimeUI();
        window.setInterval(updateCurrentTimeUI, 1000);

        if (elements.reservationForm) {
            await syncReservationDateFloor();
        }

        if (elements.listingDate || elements.dashboardSummary) {
            fetchOccupancy(elements.listingDate?.value || state.today);
        }
    });

    function syncOccupancyUrl() {
        if (!elements.listingDate) {
            return;
        }

        const nextUrl = new URL(window.location.href);
        nextUrl.searchParams.set('date', elements.listingDate.value || state.today);
        window.history.replaceState({}, '', nextUrl);
    }

    async function api(url, options = {}) {
        const response = await fetch(url, {
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                ...(options.headers || {}),
            },
            ...options,
        });

        const contentType = response.headers.get('content-type') || '';
        const data = contentType.includes('application/json') ? await response.json() : null;

        if (!response.ok) {
            throw new Error(
                Object.values(data?.errors || {}).flat()[0] ||
                data?.error ||
                data?.message ||
                'Ocurrió un error inesperado.'
            );
        }

        return data;
    }

    async function loadSettings() {
        try {
            const response = await api('/api/demo-settings');
            state.settings = response.data;
            applySettingsToUI();
        } catch (error) {
            showToast('Preferencias', error.message, 'danger');
        }
    }

    function applySettingsToUI() {
        if (elements.lastCallBuffer) {
            elements.lastCallBuffer.value = state.settings.last_call_buffer;
        }

        if (elements.allowHolidays) {
            elements.allowHolidays.checked = state.settings.allow_feriados;
        }

        if (elements.holidayDates) {
            elements.holidayDates.value = (state.settings.holiday_dates || []).join('\n');
        }

        renderHolidayDateList();

        if (elements.currentBufferDisplay) {
            elements.currentBufferDisplay.textContent = `${state.settings.last_call_buffer} minutos`;
        }

        if (elements.settingsSummary) {
            elements.settingsSummary.innerHTML = `
                <div class="small fw-semibold">Lunes a viernes: 10:00 a 24:00</div>
                <div class="small subtle-text">Sábados: 22:00 a 02:00 · Domingos: 12:00 a 16:00</div>
                <div class="small subtle-text">Feriados configurados: ${(state.settings.holiday_dates || []).length || 0}</div>
            `;
        }
    }

    async function saveSettings(event) {
        event.preventDefault();
        elements.settingsSaveLabel.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Guardando';

        try {
            const response = await api('/api/demo-settings', {
                method: 'PUT',
                body: JSON.stringify({
                    last_call_buffer: Number(elements.lastCallBuffer.value),
                    allow_feriados: elements.allowHolidays.checked,
                    holiday_dates: state.settings.holiday_dates || [],
                }),
            });

            state.settings = response.data;
            state.availabilityCache.clear();
            applySettingsToUI();
            updateCurrentTimeUI();
            clearSlots();
            await syncReservationDateFloor();
            settingsModal?.hide();
            showToast('Preferencias', 'Ajustes actualizados correctamente.', 'success');
        } catch (error) {
            showToast('Preferencias', error.message, 'danger');
        } finally {
            elements.settingsSaveLabel.textContent = 'Guardar cambios';
        }
    }

    function getReservationNow(activeTimezone = null) {
        const timezone = activeTimezone || state.settings.timezone || reservationTimezone;
        const formatter = new Intl.DateTimeFormat('sv-SE', {
            timeZone: timezone,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
        });

        const parts = Object.fromEntries(
            formatter.formatToParts(new Date())
                .filter((part) => part.type !== 'literal')
                .map((part) => [part.type, part.value])
        );

        return {
            date: `${parts.year}-${parts.month}-${parts.day}`,
            time: `${parts.hour}:${parts.minute}`,
        };
    }

    function parseHolidayDatesInput(value) {
        return String(value)
            .split(/\r?\n|,/)
            .map((item) => item.trim())
            .filter(Boolean);
    }

    function renderHolidayDateList() {
        if (!elements.holidayDateList) {
            return;
        }

        const dates = state.settings.holiday_dates || [];

        if (elements.holidayDates) {
            elements.holidayDates.value = dates.join('\n');
        }

        if (!dates.length) {
            elements.holidayDateList.innerHTML = `
                <div class="holiday-chip-empty">
                    <i class="bi bi-calendar-heart me-2"></i>No hay feriados cargados.
                </div>
            `;
            return;
        }

        elements.holidayDateList.innerHTML = dates.map((date) => `
            <button type="button" class="holiday-chip" data-holiday-date="${date}">
                <span>${formatDate(date)}</span>
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        `).join('');

        elements.holidayDateList.querySelectorAll('[data-holiday-date]').forEach((button) => {
            button.addEventListener('click', () => {
                state.settings.holiday_dates = dates.filter((item) => item !== button.dataset.holidayDate);
                renderHolidayDateList();
            });
        });
    }

    function updateCurrentTimeUI() {
        if (elements.currentTimeDisplay) {
            elements.currentTimeDisplay.textContent = getReservationNow().time;
        }
    }

    function updateWizardUI() {
        if (!elements.wizardSteps.length) {
            return;
        }

        state.maxVisitedStep = Math.max(state.maxVisitedStep, state.currentStep);
        const isConfirmed = Boolean(state.confirmedReservation);

        elements.wizardConfirmationScreen?.classList.toggle('d-none', !isConfirmed);

        elements.wizardSteps.forEach((section) => {
            section.classList.toggle('active', !isConfirmed && Number(section.dataset.step) === state.currentStep);
        });

        elements.wizardIndicators.forEach((indicator) => {
            const indicatorStep = Number(indicator.dataset.stepIndicator);
            indicator.classList.toggle('active', !isConfirmed && indicatorStep === state.currentStep);
            indicator.classList.toggle('done', isConfirmed || indicatorStep < state.currentStep);
        });

        elements.wizardProgress?.classList.toggle('wizard-progress-confirmed', isConfirmed);
        elements.wizardActions?.classList.toggle('d-none', isConfirmed);
        elements.wizardLayout?.classList.toggle('is-confirmed', isConfirmed);
        elements.wizardMain?.classList.toggle('is-confirmed', isConfirmed);
        elements.wizardSide?.classList.toggle('d-none', isConfirmed);
        elements.wizardBack.classList.toggle('d-none', isConfirmed || state.currentStep === 1);
        elements.wizardNext.classList.toggle('d-none', isConfirmed || state.currentStep === 4);
        elements.wizardConfirm.classList.toggle('d-none', isConfirmed || state.currentStep !== 4);
    }

    function goToPreviousStep() {
        if (state.currentStep > 1) {
            state.currentStep -= 1;
            updateWizardUI();
        }
    }

    async function goToNextStep() {
        if (!validateCurrentStep()) {
            return;
        }

        if (state.currentStep === 2) {
            await syncReservationDateFloor();
        }

        if (state.currentStep === 3) {
            await refreshSlots();
            if (!elements.slotOptions.querySelector('[data-slot]')) {
                state.currentStep = 4;
                updateWizardUI();
                return;
            }
        }

        if (state.currentStep < 4) {
            state.currentStep += 1;
            updateWizardUI();
        }
    }

    function validateCurrentStep() {
        if (state.currentStep === 1) {
            const email = String(elements.customerEmail.value || '').trim().toLowerCase();
            elements.customerEmail.value = email;

            if (!email) {
                showToast('Reserva', 'Completá tu email para continuar.', 'danger');
                elements.customerEmail.focus();
                return false;
            }

            if (!strictEmailRegex.test(email)) {
                showToast('Reserva', 'Ingresá un correo electrónico válido para continuar.', 'danger');
                elements.customerEmail.focus();
                return false;
            }
        }

        if (state.currentStep === 2 && (!elements.peopleCount.value || Number(elements.peopleCount.value) < 1)) {
            showToast('Reserva', 'Indicá cuántas personas van a asistir.', 'danger');
            elements.peopleCount.focus();
            return false;
        }

        if (state.currentStep === 2 && Number(elements.peopleCount.value) > 20) {
            showToast('Reserva', 'La cantidad máxima permitida es 20 personas por solicitud.', 'danger');
            elements.peopleCount.focus();
            return false;
        }

        if (state.currentStep === 3 && !elements.reservationDate.value) {
            showToast('Reserva', 'Elegí la fecha de tu visita.', 'danger');
            elements.reservationDate.focus();
            return false;
        }

        return true;
    }

    function clearSlots() {
        if (!elements.slotOptions) return;

        state.selectedSlot = null;
        if (elements.reservationTime) {
            elements.reservationTime.value = '';
        }

        elements.slotOptions.innerHTML = '';
        elements.slotEmpty?.classList.add('d-none');
        if (elements.slotHelper) {
            elements.slotHelper.textContent = 'Seleccioná fecha y cantidad de personas para ver opciones.';
        }

        renderProgressSummary();
    }

    async function refreshSlots() {
        if (!elements.reservationDate || !elements.peopleCount || !elements.slotOptions) {
            return;
        }

        clearSlots();

        const people = Number(elements.peopleCount.value);
        const date = elements.reservationDate.value;

        if (!date || !people || people < 1) {
            return;
        }

        showSlotLoadingOverlay();
        elements.slotHelper.textContent = 'Actualizando horarios disponibles...';

        try {
            const response = await getAvailability(date, people);
            renderSlots(response.available_slots || []);
        } catch (error) {
            elements.slotEmpty?.classList.remove('d-none');
            elements.slotEmpty.querySelector('p').textContent = error.message;
            elements.slotHelper.textContent = 'No pudimos calcular los turnos disponibles.';
        } finally {
            hideSlotLoadingOverlay();
        }
    }

    async function getAvailability(date, people) {
        const cacheKey = `${date}:${people}`;

        if (state.availabilityCache.has(cacheKey)) {
            return state.availabilityCache.get(cacheKey);
        }

        const response = await api(`/api/availability?date=${date}&people=${people}`);
        state.availabilityCache.set(cacheKey, response);

        return response;
    }

    async function syncReservationDateFloor() {
        if (!elements.reservationDate || !elements.peopleCount) {
            return;
        }

        const people = Number(elements.peopleCount.value);
        const baseDate = state.today;

        if (!people || people < 1) {
            elements.reservationDate.min = baseDate;
            if (!elements.reservationDate.value) {
                elements.reservationDate.value = baseDate;
            }
            renderProgressSummary();
            return;
        }

        try {
            const firstAvailableDate = await findFirstAvailableDate(baseDate, people, 21);
            const nextDate = firstAvailableDate || baseDate;

            elements.reservationDate.min = nextDate;

            if (!elements.reservationDate.value || elements.reservationDate.value < nextDate) {
                elements.reservationDate.value = nextDate;
                clearSlots();
            }
        } catch (error) {
            showToast('Reserva', error.message, 'danger');
        } finally {
            renderProgressSummary();
        }
    }

    function showSlotLoadingOverlay() {
        if (!elements.slotLoadingOverlay) {
            return;
        }

        hideSlotLoadingOverlay(true);
        slotLoadingOverlayTimer = window.setTimeout(() => {
            elements.slotLoadingOverlay?.classList.remove('d-none');
        }, 180);
    }

    function hideSlotLoadingOverlay(skipDomUpdate = false) {
        if (slotLoadingOverlayTimer) {
            window.clearTimeout(slotLoadingOverlayTimer);
            slotLoadingOverlayTimer = null;
        }

        if (!skipDomUpdate) {
            elements.slotLoadingOverlay?.classList.add('d-none');
        }
    }

    async function findFirstAvailableDate(startDate, people, maxDaysAhead = 21) {
        let candidate = startDate;

        for (let index = 0; index < maxDaysAhead; index += 1) {
            const response = await getAvailability(candidate, people);
            if ((response.available_slots || []).length > 0) {
                return candidate;
            }

            candidate = addDays(candidate, 1);
        }

        return null;
    }

    function renderSlots(slots) {
        elements.slotOptions.innerHTML = '';
        elements.slotEmpty.classList.toggle('d-none', slots.length > 0);

        if (!slots.length) {
            elements.slotHelper.textContent = 'No hay turnos disponibles para esa combinación.';
            return;
        }

        elements.slotHelper.textContent = 'Elegí el horario que mejor te funcione.';

        elements.slotOptions.innerHTML = slots.map((slot) => `
            <button type="button" class="slot-button" data-slot="${slot}">
                ${formatSlotLabel(slot, elements.reservationDate?.value)}
            </button>
        `).join('');

        elements.slotOptions.querySelectorAll('[data-slot]').forEach((button) => {
            button.addEventListener('click', () => {
                elements.slotOptions.querySelectorAll('[data-slot]').forEach((item) => item.classList.remove('active'));
                button.classList.add('active');
                state.selectedSlot = button.dataset.slot;
                elements.reservationTime.value = button.dataset.slot;
                renderProgressSummary();
            });
        });
    }

    async function submitReservation(event) {
        event.preventDefault();

        if (state.isSubmittingReservation || state.confirmedReservation) {
            return;
        }

        state.isSubmittingReservation = true;
        setReservationSubmittingState(true);
        clearBookingFeedback();

        if (!state.selectedSlot) {
            renderBookingError('Elegí uno de los horarios disponibles antes de confirmar tu mesa.');
            showToast('Reserva', 'Seleccioná un horario disponible para continuar.', 'danger');
            state.isSubmittingReservation = false;
            setReservationSubmittingState(false);
            return;
        }

        try {
            const response = await api('/api/reservations', {
                method: 'POST',
                body: JSON.stringify({
                    email: elements.customerEmail.value.trim(),
                    date: elements.reservationDate.value,
                    time: state.selectedSlot,
                    people_count: Number(elements.peopleCount.value),
                }),
            });

            state.confirmedReservation = {
                reservation: response.data,
                reservationCode: response.meta?.reservation_code || 'RES-N/D',
            };
            state.availabilityCache.clear();

            renderBookingSuccess(state.confirmedReservation);
            updateWizardUI();
            playReservationSuccessAudio();
            showToast('Reserva confirmada', response.message, 'success');
        } catch (error) {
            renderBookingError(error.message);
            showToast('Reserva', error.message, 'danger');
        } finally {
            state.isSubmittingReservation = false;
            setReservationSubmittingState(false);
        }
    }

    function clearBookingFeedback() {
        if (elements.bookingFeedback) {
            elements.bookingFeedback.className = 'd-none';
            elements.bookingFeedback.innerHTML = '';
        }

        if (elements.bookingSummary) {
            elements.bookingSummary.innerHTML = '';
        }
    }

    function renderProgressSummary() {
        if (!elements.bookingProgress) {
            return;
        }

        const email = elements.customerEmail?.value.trim();
        const people = elements.peopleCount?.value;
        const reservationDate = elements.reservationDate?.value;
        const slot = state.selectedSlot;
        const canRevealDate = state.maxVisitedStep >= 3 || Boolean(state.confirmedReservation);
        const canRevealSlot = state.maxVisitedStep >= 4 || Boolean(state.confirmedReservation);

        const summaryItems = [
            {
                label: 'Contacto',
                value: email || 'Completá tu email',
                icon: 'bi-envelope',
                ready: Boolean(email),
                step: 1,
            },
            {
                label: 'Comensales',
                value: people ? `${people} ${Number(people) === 1 ? 'persona' : 'personas'}` : 'Elegí cuántos van',
                icon: 'bi-people',
                ready: Boolean(people),
                step: 2,
            },
            {
                label: 'Fecha',
                value: canRevealDate && reservationDate ? formatDate(reservationDate) : 'Seleccioná una fecha',
                icon: 'bi-calendar3',
                ready: canRevealDate && Boolean(reservationDate),
                step: 3,
            },
            {
                label: 'Turno',
                value: canRevealSlot && slot ? formatSlotDisplay(slot, reservationDate) : 'Elegí tu horario',
                icon: 'bi-clock',
                ready: canRevealSlot && Boolean(slot),
                step: 4,
            },
        ];

        const completedSteps = summaryItems.filter((item) => item.ready).length;

        elements.bookingProgress.innerHTML = `
            <div class="progress-meter-card">
                <div class="progress-meter-copy">
                    <span class="summary-chip-label">Avance de la reserva</span>
                    <strong>${completedSteps}/4 pasos listos</strong>
                </div>
                <div class="progress-meter-track">
                    <span style="width: ${(completedSteps / 4) * 100}%"></span>
                </div>
            </div>
            <div class="summary-progress-list">
                ${summaryItems.map((item) => `
                    <button type="button" class="summary-progress-item ${item.ready ? 'is-ready' : ''}" data-step-target="${item.step}">
                        <div class="summary-progress-icon">
                            <i class="bi ${item.icon}"></i>
                        </div>
                        <div>
                            <span class="summary-progress-label">${item.label}</span>
                            <strong>${item.value}</strong>
                        </div>
                    </button>
                `).join('')}
            </div>
        `;
    }

    async function handleSummaryStepNavigation(requestedStep) {
        if (requestedStep === 4) {
            const nextMissingStep = getNextMissingReservationStep();

            if (nextMissingStep !== null) {
                state.currentStep = nextMissingStep;
                updateWizardUI();
                return;
            }

            state.currentStep = 4;
            updateWizardUI();
            await refreshSlots();
            return;
        }

        if (requestedStep >= 1 && requestedStep <= 4) {
            state.currentStep = requestedStep;
            updateWizardUI();
        }
    }

    function getNextMissingReservationStep() {
        if (!elements.customerEmail?.value.trim()) {
            return 1;
        }

        if (!elements.peopleCount?.value || Number(elements.peopleCount.value) < 1) {
            return 2;
        }

        if (!elements.reservationDate?.value) {
            return 3;
        }

        return null;
    }

    function renderBookingSuccess(payload) {
        const { reservation, reservationCode } = payload;
        const tables = reservation.tables || [];
        const tableMessage = publicTableMessage(tables);
        const reservationNarrative = buildReservationNarrative(reservation, reservationCode, tableMessage);
        const summaryMarkup = `
            <div class="booking-result-card reservation-ticket">
                <div class="reservation-code-pill">${reservationCode}</div>
                <div class="reservation-narrative">
                    ${reservationNarrative.title ? `<strong>${reservationNarrative.title}</strong>` : ''}
                    <p class="mb-0">${reservationNarrative.body}</p>
                </div>
                <div class="booking-result-grid mt-3">
                    <div>
                        <span class="booking-result-label">Ubicación asignada</span>
                        <strong>${reservation.location?.code || 'N/D'}</strong>
                    </div>
                    <div>
                        <span class="booking-result-label">${tableMessage.label}</span>
                        <strong>${tableMessage.value}</strong>
                    </div>
                    <div>
                        <span class="booking-result-label">Comensales</span>
                        <strong>${reservation.people_count} personas</strong>
                    </div>
                    <div>
                        <span class="booking-result-label">Horario</span>
                        <strong>${formatTime(reservation.start_time)} a ${formatTime(reservation.end_time)}</strong>
                    </div>
                    <div>
                        <span class="booking-result-label">Fecha</span>
                        <strong>${formatDate(reservation.reservation_date)}</strong>
                    </div>
                    <div>
                        <span class="booking-result-label">Contacto</span>
                        <strong>${reservation.customer_email}</strong>
                    </div>
                </div>

                <div class="ticket-action-grid">
                    <button type="button" class="btn btn-demo-primary" data-action="download-pdf">
                        <i class="bi bi-filetype-pdf me-2"></i>Descargar PDF
                    </button>
                    <button type="button" class="btn btn-demo-secondary" data-action="share-email">
                        <i class="bi bi-envelope me-2"></i>Compartir por email
                    </button>
                    <button type="button" class="btn btn-demo-secondary" data-action="share-whatsapp">
                        <i class="bi bi-whatsapp me-2"></i>Compartir por WhatsApp
                    </button>
                    <button type="button" class="btn btn-demo-secondary" data-action="copy-reservation">
                        <i class="bi bi-clipboard me-2"></i>Copiar
                    </button>
                </div>
            </div>
        `;

        elements.bookingFeedback.className = 'd-none';
        elements.bookingFeedback.innerHTML = '';
        elements.bookingSummary.innerHTML = '';
        if (elements.confirmationTicket) {
            elements.confirmationTicket.innerHTML = summaryMarkup;
        }
        renderProgressSummary();
    }

    function renderBookingError(message) {
        elements.bookingFeedback.className = 'alert alert-danger border-0 shadow-sm';
        elements.bookingFeedback.innerHTML = `
            <div class="d-flex align-items-start gap-3">
                <i class="bi bi-exclamation-octagon-fill fs-3"></i>
                <div>
                    <strong>No pudimos confirmar tu mesa</strong>
                    <div class="small mt-1">${message}</div>
                </div>
            </div>
        `;
    }

    function setReservationSubmittingState(isSubmitting) {
        if (!elements.wizardConfirm) {
            return;
        }

        elements.wizardConfirm.disabled = isSubmitting;
        elements.wizardConfirm.innerHTML = isSubmitting
            ? '<span class="spinner-border spinner-border-sm me-2"></span>Confirmando...'
            : 'Confirmar mi mesa<i class="bi bi-check2-circle ms-2"></i>';
    }

    function reservationShareText() {
        if (!state.confirmedReservation) {
            return '';
        }

        const { reservation, reservationCode } = state.confirmedReservation;
        const tableMessage = publicTableMessage(reservation.tables || []);
        const reservationNarrative = buildReservationNarrative(reservation, reservationCode, tableMessage);
        return `${reservationNarrative.title ? `${reservationNarrative.title}\n` : ''}${reservationNarrative.body}\nCódigo: ${reservationCode}\nFecha: ${formatDate(reservation.reservation_date)}\nHorario: ${formatReservationSchedule(reservation)}\nComensales: ${reservation.people_count}\nUbicación: ${reservation.location?.code || 'N/D'}\n${tableMessage.label}: ${tableMessage.value}`;
    }

    async function copyReservation() {
        if (!state.confirmedReservation) return;
        await navigator.clipboard.writeText(reservationShareText());
        showToast('Reserva', 'La información de la reserva se copió al portapapeles.', 'success');
    }

    function shareByEmail() {
        if (!state.confirmedReservation) return;
        window.location.href = `mailto:?subject=${encodeURIComponent('Tu reserva en MSI Restaurant')}&body=${encodeURIComponent(reservationShareText())}`;
    }

    function shareByWhatsApp() {
        if (!state.confirmedReservation) return;
        window.open(`https://wa.me/?text=${encodeURIComponent(reservationShareText())}`, '_blank', 'noopener');
    }

    function downloadReservationPdf() {
        if (!state.confirmedReservation) return;

        const { reservation, reservationCode } = state.confirmedReservation;
        const pdf = new jsPDF({
            orientation: 'portrait',
            unit: 'mm',
            format: 'a4',
        });
        const pageWidth = pdf.internal.pageSize.getWidth();
        const pageHeight = pdf.internal.pageSize.getHeight();
        const margin = 18;
        const cardX = margin;
        const cardY = 18;
        const cardWidth = pageWidth - (margin * 2);
        const cardHeight = pageHeight - 36;
        const tableMessage = publicTableMessage(reservation.tables || []);
        const reservationNarrative = buildReservationNarrative(reservation, reservationCode, tableMessage);
        const accent = [201, 109, 58];
        const primary = [35, 75, 59];
        const ink = [31, 42, 36];
        const muted = [99, 112, 103];
        const soft = [245, 239, 229];
        const line = [223, 230, 224];

        const drawInfoCard = (x, y, width, height, label, value, options = {}) => {
            pdf.setFillColor(255, 252, 247);
            pdf.setDrawColor(...line);
            pdf.roundedRect(x, y, width, height, 5, 5, 'FD');
            pdf.setFont('helvetica', 'bold');
            pdf.setFontSize(9);
            pdf.setTextColor(...muted);
            pdf.text(label.toUpperCase(), x + 5, y + 7);
            pdf.setFont('helvetica', 'bold');
            pdf.setFontSize(options.fontSize || 14);
            pdf.setTextColor(...ink);
            const text = pdf.splitTextToSize(String(value), options.maxWidth || (width - 10));
            pdf.text(text, x + 5, y + (options.offsetY || 15));
        };

        pdf.setFillColor(...soft);
        pdf.rect(0, 0, pageWidth, pageHeight, 'F');

        pdf.setFillColor(255, 250, 244);
        pdf.setDrawColor(235, 240, 236);
        pdf.roundedRect(cardX, cardY, cardWidth, cardHeight, 8, 8, 'FD');

        pdf.setFillColor(...primary);
        pdf.roundedRect(cardX, cardY, cardWidth, 42, 8, 8, 'F');
        pdf.setFillColor(...accent);
        pdf.circle(cardX + cardWidth - 20, cardY + 10, 18, 'F');
        pdf.setFillColor(255, 255, 255);
        pdf.circle(cardX + cardWidth - 28, cardY + 18, 11, 'F');

        pdf.setTextColor(255, 255, 255);
        pdf.setFont('helvetica', 'bold');
        pdf.setFontSize(20);
        pdf.text('MSI Restaurant', cardX + 10, cardY + 14);
        pdf.setFont('helvetica', 'normal');
        pdf.setFontSize(10);
        pdf.text('Comprobante de reserva', cardX + 10, cardY + 21);

        pdf.setFillColor(255, 255, 255);
        pdf.roundedRect(cardX + 10, cardY + 27, 52, 10, 5, 5, 'F');
        pdf.setTextColor(...primary);
        pdf.setFont('helvetica', 'bold');
        pdf.setFontSize(12);
        pdf.text(reservationCode, cardX + 16, cardY + 34);

        pdf.setTextColor(...ink);
        pdf.setFont('helvetica', 'bold');
        pdf.setFontSize(24);
        pdf.text('Reserva confirmada', cardX + 10, cardY + 58);
        pdf.setFont('helvetica', 'normal');
        pdf.setFontSize(11);
        pdf.setTextColor(...muted);
        pdf.text(
            pdf.splitTextToSize(
                reservationNarrative.body,
                cardWidth - 20
            ),
            cardX + 10,
            cardY + 67
        );

        const firstRowY = cardY + 84;
        const colGap = 8;
        const colWidth = (cardWidth - 20 - colGap) / 2;
        drawInfoCard(cardX + 10, firstRowY, colWidth, 28, 'Fecha', formatDate(reservation.reservation_date));
        drawInfoCard(
            cardX + 10 + colWidth + colGap,
            firstRowY,
            colWidth,
            28,
            'Horario',
            formatReservationSchedule(reservation),
            { fontSize: 11, maxWidth: colWidth - 12, offsetY: 13 }
        );

        const secondRowY = firstRowY + 34;
        drawInfoCard(cardX + 10, secondRowY, colWidth, 28, 'Comensales', `${reservation.people_count} personas`);
        drawInfoCard(cardX + 10 + colWidth + colGap, secondRowY, colWidth, 28, 'Ubicación', reservation.location?.code || 'N/D');

        const thirdRowY = secondRowY + 34;
        drawInfoCard(cardX + 10, thirdRowY, colWidth, 28, tableMessage.label, tableMessage.value);
        drawInfoCard(
            cardX + 10 + colWidth + colGap,
            thirdRowY,
            colWidth,
            28,
            'Contacto',
            reservation.customer_email,
            { fontSize: 10.5, maxWidth: colWidth - 14, offsetY: 13 }
        );

        pdf.setDrawColor(...line);
        pdf.line(cardX + 10, thirdRowY + 38, cardX + cardWidth - 10, thirdRowY + 38);

        pdf.setFont('helvetica', 'bold');
        pdf.setFontSize(10);
        pdf.setTextColor(...muted);
        pdf.text('Notas útiles', cardX + 10, thirdRowY + 50);
        pdf.setFont('helvetica', 'normal');
        pdf.setFontSize(11);
        pdf.setTextColor(...ink);
        pdf.text([
            '• La mesa fue asignada automáticamente según disponibilidad del salón.',
            '• Si necesitas modificar tu visita, utiliza el código de reserva al contactarnos.',
            '• Te recomendamos llegar a tiempo para recibirte con mayor comodidad y agilidad.',
        ], cardX + 10, thirdRowY + 60);

        pdf.setFillColor(...primary);
        pdf.roundedRect(cardX + 10, cardY + cardHeight - 28, cardWidth - 20, 16, 5, 5, 'F');
        pdf.setTextColor(255, 255, 255);
        pdf.setFont('helvetica', 'bold');
        pdf.setFontSize(11);
        pdf.text('Gracias por elegirnos', cardX + 16, cardY + cardHeight - 18);
        pdf.setFont('helvetica', 'normal');
        pdf.setFontSize(9);

        pdf.save(`${reservationCode}.pdf`);
    }

    async function fetchOccupancy(date) {
        if (!elements.dashboardSummary && !elements.listingResults) {
            return;
        }

        elements.listingSpinner?.classList.remove('d-none');

        try {
            const response = await api(`/api/occupancy?date=${date}`);
            state.occupancyData = response;
            renderDashboard(response);
            renderListing(response);
        } catch (error) {
            if (elements.listingResults) {
                elements.listingResults.innerHTML = `<div class="alert alert-danger border-0 shadow-sm mb-0">${error.message}</div>`;
            }
        } finally {
            elements.listingSpinner?.classList.add('d-none');
        }
    }

    function renderDashboard(data) {
        const reservations = data.reservations || [];
        const tables = data.all_tables || [];
        const occupiedTables = new Set();
        reservations.forEach((reservation) => {
            (reservation.tables_occupied || '')
                .split(',')
                .map((item) => item.trim())
                .filter(Boolean)
                .forEach((table) => occupiedTables.add(table));
        });
        const occupiedTableCount = occupiedTables.size;

        if (elements.dashboardSummary) {
            elements.dashboardSummary.innerHTML = `
                <span><i class="bi bi-calendar-event me-2"></i>${formatDate(data.date)}</span>
                <span><i class="bi bi-ticket-perforated me-2"></i>${reservations.length} reservas</span>
                <span><i class="bi bi-grid-3x3-gap me-2"></i>${occupiedTableCount} mesas comprometidas</span>
            `;
        }

    }

    function renderListing(data) {
        if (!elements.listingResults) return;

        const search = state.occupancySearch.toLowerCase();
        const grouped = new Map();
        const timeline = buildOperatingTimeline(data.date);

        (data.all_tables || []).forEach((table) => {
            if (!grouped.has(table.section_name)) {
                grouped.set(table.section_name, new Map());
            }

            const locations = grouped.get(table.section_name);
            if (!locations.has(table.location_code)) {
                locations.set(table.location_code, {
                    location: table.location_code,
                    section: table.section_name,
                    tables: [],
                    reservations: [],
                });
            }

            locations.get(table.location_code).tables.push(table);
        });

        (data.reservations || []).forEach((reservation) => {
            if (!matchesOccupancySearch(reservation, search)) {
                return;
            }

            grouped.get(reservation.section_name)?.get(reservation.location_code)?.reservations.push(reservation);
        });

        let html = '';
        const sectionToneClasses = ['section-tone-olive', 'section-tone-sand', 'section-tone-terracotta'];

        grouped.forEach((locations, sectionName, _map) => {
            const blocks = Array.from(locations.values()).sort((left, right) => left.location.localeCompare(right.location));
            const toneClass = sectionToneClasses[Array.from(grouped.keys()).indexOf(sectionName) % sectionToneClasses.length];
            const sectionReservations = blocks.reduce((total, block) => total + block.reservations.length, 0);
            const sectionTables = blocks.reduce((total, block) => total + block.tables.length, 0);

            html += `
                <section class="occupancy-section ${toneClass}">
                    <article class="location-card occupancy-timeline-card">
                        <div class="occupancy-section-header ${toneClass}">
                            <div class="occupancy-section-title-wrap">
                                <span class="badge text-bg-dark occupancy-section-badge">${sectionName}</span>
                                <div class="occupancy-section-title-copy">
                                    <span>${sectionTables} mesas</span>
                                    <span>${sectionReservations} reservas</span>
                                </div>
                            </div>
                        </div>
                        <div class="timeline-scroll-hint">
                            <i class="bi bi-arrows-angle-expand" aria-hidden="true"></i>
                            <span>Deslizá la tarjeta para ver todo el timeline</span>
                        </div>
                        <div class="timeline-board">
                            <div class="timeline-header timeline-header-global">
                                <div class="timeline-table-label">Mesa</div>
                                <div class="timeline-scale">
                                    ${timeline.labels.map((label) => `
                                        <span style="left:${label.position}%">${label.label}</span>
                                    `).join('')}
                                </div>
                            </div>
                            <div class="timeline-body">
                                ${blocks.map((block) => buildLocationTimelineRows(block, timeline)).join('')}
                            </div>
                        </div>
                    </article>
                </section>
            `;
        });

        elements.listingResults.innerHTML = html || `
            <div class="empty-state-panel">
                <i class="bi bi-inboxes fs-1 d-block mb-3"></i>
                <p class="mb-0">No hay información disponible para la fecha seleccionada.</p>
            </div>
        `;
    }

    function buildLocationTimelineRows(block, timeline) {
        const rows = block.tables.map((table) => {
            const tableReservations = block.reservations
                .filter((reservation) => (reservation.tables_occupied || '').split(',').map((item) => item.trim()).includes(table.table_number))
                .sort(compareReservationsByStart);

            return `
                <div class="timeline-row timeline-row-location-${block.location.toLowerCase()}">
                    <div class="timeline-row-label">
                        <strong>${table.table_number}</strong>
                        <span class="timeline-row-capacity">
                            <i class="bi bi-person-fill" aria-hidden="true"></i>
                            ${table.capacity}
                        </span>
                    </div>
                    <div class="timeline-row-track">
                        <div class="timeline-grid-lines">
                            ${timeline.grid.map((position) => `<span style="left:${position}%"></span>`).join('')}
                        </div>
                        ${tableReservations.map((reservation) => renderTimelineTicket(reservation, timeline)).join('')}
                    </div>
                </div>
            `;
        }).join('');

        return `
            <section class="timeline-location-group timeline-location-${block.location.toLowerCase()}">
                <div class="timeline-location-break timeline-location-${block.location.toLowerCase()}">
                    <div class="timeline-location-meta">
                        <span class="timeline-location-title">Ubicación ${block.location}</span>
                        <span>${block.tables.length} mesas</span>
                        <span>${block.reservations.length} reservas</span>
                    </div>
                </div>
                <div class="timeline-location-scroll">
                    <div class="timeline-location-grid">
                        <div class="timeline-header timeline-location-mobile-scale">
                            <div class="timeline-table-label">Mesa</div>
                            <div class="timeline-scale">
                                ${timeline.labels.map((label) => `
                                    <span style="left:${label.position}%">${label.label}</span>
                                `).join('')}
                            </div>
                        </div>
                        ${rows || '<div class="empty-location">Sin reservas para esta ubicación en la fecha seleccionada.</div>'}
                    </div>
                </div>
            </section>
        `;
    }

    function renderTimelineTicket(reservation, timeline) {
        const startMinutes = normalizeMinutes(reservation.start_time);
        let endMinutes = normalizeMinutes(reservation.end_time);

        if (endMinutes <= startMinutes) {
            endMinutes += 24 * 60;
        }

        const rawWidth = ((endMinutes - startMinutes) / timeline.totalMinutes) * 100;
        const left = Math.max(((startMinutes - timeline.startMinutes) / timeline.totalMinutes) * 100, 0);
        const maxWidth = Math.max(100 - left, 0);
        const width = Math.min(Math.max(rawWidth, 8), maxWidth);
        const center = left + (width / 2);
        let popoverPositionClass = 'popover-center';

        if (center >= 82) {
            popoverPositionClass = 'popover-left';
        } else if (center <= 18) {
            popoverPositionClass = 'popover-right';
        }

        return `
            <article class="timeline-ticket ${reservationUsesCombinedTables(reservation) ? 'is-combined' : ''} ${popoverPositionClass}" style="left:${left}%; width:${width}%" tabindex="0">
                <div class="timeline-ticket-core">
                    <strong>${formatTime(reservation.start_time)}</strong>
                    <span>Salida ${formatTime(reservation.end_time)}</span>
                </div>
                <div class="timeline-ticket-popover">
                    <div class="timeline-ticket-popover-header">
                        <strong>${formatTime(reservation.start_time)} - ${formatTime(reservation.end_time)}</strong>
                        <span>${reservation.people_count} personas</span>
                    </div>
                    <div class="timeline-ticket-popover-body">
                        <div>
                            <span class="timeline-popover-label">Reserva</span>
                            <strong>${reservation.reservation_code || 'N/D'}</strong>
                        </div>
                        <div>
                            <span class="timeline-popover-label">Contacto</span>
                            <strong>${reservation.customer_email}</strong>
                        </div>
                        <div>
                            <span class="timeline-popover-label">Mesas</span>
                            <strong>${reservation.tables_occupied}</strong>
                        </div>
                        ${reservationUsesCombinedTables(reservation) ? `
                            <div>
                                <span class="timeline-popover-label">Montaje</span>
                                <strong>Mesa combinada</strong>
                            </div>
                        ` : ''}
                    </div>
                </div>
            </article>
        `;
    }

    function buildOperatingTimeline(date) {
        const day = new Date(`${date}T00:00:00`).getDay();

        if (day >= 1 && day <= 5) {
            return createTimelineRange(10 * 60, 24 * 60);
        }

        if (day === 6) {
            return createTimelineRange(22 * 60, 26 * 60);
        }

        return createTimelineRange(12 * 60, 16 * 60);
    }

    function createTimelineRange(startMinutes, endMinutes) {
        const totalMinutes = endMinutes - startMinutes;
        const labels = [];
        const grid = [];

        for (let minute = startMinutes; minute <= endMinutes; minute += 60) {
            const position = ((minute - startMinutes) / totalMinutes) * 100;
            labels.push({
                label: formatHourFromMinutes(minute),
                position,
            });
        }

        for (let minute = startMinutes; minute <= endMinutes; minute += 30) {
            grid.push(((minute - startMinutes) / totalMinutes) * 100);
        }

        return {
            startMinutes,
            endMinutes,
            totalMinutes,
            labels,
            grid,
        };
    }

    function formatHourFromMinutes(minutes) {
        const normalized = ((minutes % (24 * 60)) + (24 * 60)) % (24 * 60);
        const hours = String(Math.floor(normalized / 60)).padStart(2, '0');
        const mins = String(normalized % 60).padStart(2, '0');

        return `${hours}:${mins}`;
    }

    function normalizeMinutes(time) {
        const [hours, minutes] = String(time).slice(0, 5).split(':').map(Number);
        return (hours * 60) + minutes;
    }

    function compareReservationsByStart(a, b) {
        return normalizeMinutes(a.start_time) - normalizeMinutes(b.start_time);
    }

    function playReservationSuccessAudio() {
        if (!elements.reservationSuccessAudio) {
            return;
        }

        try {
            elements.reservationSuccessAudio.currentTime = 0;
            const playPromise = elements.reservationSuccessAudio.play();

            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(() => {});
            }
        } catch (_) {
            // Ignore playback issues to avoid interrupting the booking flow.
        }
    }

    function reservationUsesCombinedTables(reservation) {
        return ((reservation.tables_occupied || '').split(',').map((item) => item.trim()).filter(Boolean).length) > 1;
    }

    function matchesOccupancySearch(reservation, search) {
        if (!search) {
            return true;
        }

        return [
            reservation.reservation_code,
            reservation.customer_email,
            reservation.tables_occupied,
            reservation.location_code,
        ].some((value) => String(value || '').toLowerCase().includes(search));
    }

    function publicTableMessage(tables) {
        if ((tables || []).length > 1) {
            return {
                label: 'Mesa especial',
                value: 'Espacio preparado especialmente para tu grupo',
            };
        }

        if ((tables || []).length === 1) {
            return {
                label: 'Mesa asignada',
                value: tables[0].number || 'N/D',
            };
        }

        return {
            label: 'Mesa asignada',
            value: 'N/D',
        };
    }

    function formatDate(value) {
        const normalized = String(value).includes('T') ? value : `${value}T00:00:00`;
        return new Intl.DateTimeFormat('es-AR', {
            timeZone: state.settings.timezone || reservationTimezone,
            day: '2-digit',
            month: 'long',
            year: 'numeric',
        }).format(new Date(normalized));
    }

    function formatTime(value) {
        return String(value).slice(0, 5);
    }

    function formatSlotLabel(slot, date) {
        if (slotBelongsToNextDay(slot, date)) {
            return `
                <span class="slot-time">${slot}</span>
                <span class="slot-day-pill">
                    <i class="bi bi-sunrise me-1"></i>Domingo
                </span>
            `;
        }

        return `<span class="slot-time">${slot}</span>`;
    }

    function formatSlotDisplay(slot, date) {
        return slotBelongsToNextDay(slot, date) ? `${slot} hs · domingo` : `${slot} hs`;
    }

    function formatReservationSchedule(reservation) {
        const start = formatTime(reservation.start_time);
        const end = formatTime(reservation.end_time);
        const date = String(reservation.reservation_date).slice(0, 10);

        return slotBelongsToNextDay(start, date)
            ? `${start} a ${end} · domingo`
            : `${start} a ${end}`;
    }

    function buildReservationNarrative(reservation, reservationCode, tableMessage) {
        if (isOvernightReservation(reservation)) {
            return {
                title: 'Reserva de trasnoche confirmada',
                body: `Código ${reservationCode}. Noche del sábado ${formatDate(reservation.reservation_date)} para la madrugada del domingo, de ${formatTime(reservation.start_time)} a ${formatTime(reservation.end_time)}. ${reservation.people_count} personas, ubicación ${reservation.location?.code || 'N/D'}, ${tableMessage.label.toLowerCase()}: ${tableMessage.value}.`,
            };
        }

        return {
            title: '',
            body: 'Tu mesa ya quedó asignada. Presentá este comprobante al llegar o compartilo con quien lo necesite.',
        };
    }

    function isOvernightReservation(reservation) {
        const start = formatTime(reservation.start_time);
        const date = String(reservation.reservation_date).slice(0, 10);

        return slotBelongsToNextDay(start, date);
    }

    function slotBelongsToNextDay(slot, date) {
        if (!slot || !date) {
            return false;
        }

        const selectedDate = new Date(`${date}T00:00:00`);
        return selectedDate.getDay() === 6 && String(slot) < '02:00';
    }

    function addDays(date, amount) {
        const [year, month, day] = date.split('-').map(Number);
        const next = new Date(Date.UTC(year, month - 1, day + amount));
        const nextYear = next.getUTCFullYear();
        const nextMonth = String(next.getUTCMonth() + 1).padStart(2, '0');
        const nextDay = String(next.getUTCDate()).padStart(2, '0');

        return `${nextYear}-${nextMonth}-${nextDay}`;
    }

    function showToast(title, message, type) {
        if (!toast) return;

        elements.toastTitle.textContent = title;
        elements.toastMessage.textContent = message;
        elements.toastTime.textContent = new Intl.DateTimeFormat('es-AR', {
            hour: '2-digit',
            minute: '2-digit',
        }).format(new Date());
        elements.toastHeader.className = `toast-header text-white bg-${type}`;
        toast.show();
    }
});
