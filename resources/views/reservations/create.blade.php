@extends('layouts.demo')

@section('title', 'MSI Restaurant | Reservar')

@section('content')
    <section class="container section-block">
        <div class="reservation-wizard-shell">
            <div class="reservation-wizard-backdrop"></div>

            <div class="reservation-wizard-panel">
                <div class="reservation-wizard-header">
                    <div>
                        <span class="eyebrow">Reserva online</span>
                        <h1 class="wizard-title">Reservá tu mesa en cuatro pasos simples.</h1>
                        <p class="hero-lead mb-0">Dejá tu contacto, contanos cuántos vienen, elegí la fecha y seleccioná uno de los horarios disponibles.</p>
                    </div>

                    <div class="wizard-meta-card">
                        <div>
                            <span class="summary-chip-label">Hora actual del salón</span>
                            <strong id="current-time-display">--:--</strong>
                        </div>
                        <div>
                            <span class="summary-chip-label">Anticipación mínima</span>
                            <strong id="current-buffer-display">--</strong>
                        </div>
                        <p class="small mb-0 text-white-50">Aceptamos reservas con un margen mínimo de anticipación para cuidar el ritmo del servicio.</p>
                    </div>
                </div>

                <div class="wizard-layout" id="wizard-layout">
                    <div class="wizard-main" id="wizard-main">
                        <div class="slot-loading-overlay d-none" id="slot-loading-overlay">
                            <div class="slot-loading-card">
                                <div class="orbit-loader">
                                    <span></span>
                                    <span></span>
                                    <span></span>
                                </div>
                                <strong>Actualizando horarios disponibles...</strong>
                                <p class="mb-0">Estamos revisando el salón para mostrarte sólo opciones abiertas y realmente libres.</p>
                            </div>
                        </div>

                        <form id="reservation-form" novalidate>
                            <input type="hidden" id="reservation_time" required>

                            <section class="wizard-step active" data-step="1">
                                <span class="eyebrow">Paso 1</span>
                                <h2 class="wizard-step-title">¿A qué correo enviamos tu reserva?</h2>
                                <p class="subtle-text mb-4">Usaremos este email para identificar tu mesa y compartirte la confirmación.</p>
                                <label for="customer_email" class="form-label">Email del titular</label>
                                <input
                                    type="email"
                                    class="form-control form-control-xl"
                                    id="customer_email"
                                    placeholder="tuemail@correo.com"
                                    inputmode="email"
                                    autocomplete="email"
                                    maxlength="254"
                                    required
                                >
                            </section>

                            <section class="wizard-step" data-step="2">
                                <span class="eyebrow">Paso 2</span>
                                <h2 class="wizard-step-title">¿Cuántas personas van a venir?</h2>
                                <p class="subtle-text mb-4">Elegí una opción rápida o ajustá la cantidad exacta de comensales.</p>
                                <div class="guest-chip-grid" id="guest-chip-grid">
                                    @foreach ([2, 3, 4, 5, 6, 8] as $guest)
                                        <button type="button" class="guest-chip" data-guest-option="{{ $guest }}">{{ $guest }}</button>
                                    @endforeach
                                </div>
                                <div class="mt-4">
                                    <label for="people_count" class="form-label">Cantidad exacta</label>
                                    <input type="number" class="form-control form-control-xl" id="people_count" min="1" max="20" step="1" placeholder="Ej. 4" required>
                                </div>
                            </section>

                            <section class="wizard-step" data-step="3">
                                <span class="eyebrow">Paso 3</span>
                                <h2 class="wizard-step-title">¿Cuándo te gustaría visitarnos?</h2>
                                <p class="subtle-text mb-4">Seleccioná la fecha y después te vamos a mostrar únicamente horarios abiertos y disponibles.</p>
                                <label for="reservation_date" class="form-label">Fecha</label>
                                <input type="date" class="form-control form-control-xl" id="reservation_date" required>
                            </section>

                            <section class="wizard-step" data-step="4">
                                <span class="eyebrow">Paso 4</span>
                                <h2 class="wizard-step-title">Elegí uno de los turnos disponibles</h2>
                                <p class="subtle-text mb-4" id="slot-helper">Seleccioná fecha y cantidad de personas para ver opciones.</p>
                                <div id="slot-options" class="slot-grid"></div>
                                <div id="slot-empty" class="empty-state-panel d-none mt-4">
                                    <i class="bi bi-calendar2-x fs-1 d-block mb-3"></i>
                                    <p class="mb-0">No encontramos turnos disponibles para esa combinación.</p>
                                </div>
                            </section>

                            <section class="wizard-confirmation-screen d-none" id="wizard-confirmation-screen">
                                <div class="confirmation-hero">
                                    <div class="confirmation-icon">
                                        <i class="bi bi-patch-check-fill"></i>
                                    </div>
                                    <span class="eyebrow">Reserva confirmada</span>
                                    <h2 class="wizard-step-title confirmation-title">Tu mesa ya está lista para recibirte.</h2>
                                    <p class="subtle-text mb-0">Guardá este comprobante o compartilo en un toque. Todo quedó confirmado y listo para tu llegada.</p>
                                </div>

                                <div id="confirmation-ticket"></div>
                            </section>

                            <div class="wizard-actions">
                                <button type="button" class="btn btn-link wizard-back d-none" id="wizard-back">
                                    <i class="bi bi-arrow-left me-2"></i>Volver
                                </button>
                                <div class="ms-auto d-flex gap-2">
                                    <button type="button" class="btn btn-demo-secondary" id="wizard-next">
                                        Siguiente<i class="bi bi-arrow-right ms-2"></i>
                                    </button>
                                    <button type="submit" class="btn btn-demo-primary d-none" id="wizard-confirm">
                                        Confirmar mi mesa<i class="bi bi-check2-circle ms-2"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <aside class="wizard-side glass-panel" id="wizard-side">
                        <div class="section-heading mb-3">
                            <div>
                                <span class="eyebrow">Tu progreso</span>
                                <h2 class="fs-3">Resumen de la reserva</h2>
                            </div>
                        </div>

                        <div id="booking-progress" class="booking-progress-panel"></div>
                        <div id="booking-feedback" class="d-none"></div>
                        <div id="booking-summary">
                            <div class="empty-state-panel">
                                <i class="bi bi-envelope-paper-heart fs-1 d-block mb-3"></i>
                                <p class="mb-0">Cuando confirmes, vas a ver tu código de reserva y las opciones para descargar, compartir o copiar la información.</p>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </section>
@endsection
