<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="reservation-timezone" content="{{ config('app.reservation_timezone') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('title', 'MSI Reservas')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="app-shell">
    <header class="site-header">
        <div class="container">
            <nav class="navbar navbar-expand-lg">
                <a href="{{ route('home') }}" class="navbar-brand d-flex align-items-center gap-3 m-0">
                    <span class="brand-mark">
                        <i class="bi bi-calendar2-week"></i>
                    </span>
                    <span class="brand-copy">
                        <span class="brand-kicker">Reserva online</span>
                        <span class="brand-title">MSI Restaurant</span>
                    </span>
                </a>

                <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#demoNav">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse justify-content-lg-end mt-3 mt-lg-0" id="demoNav">
                    <div class="navbar-nav align-items-lg-center gap-lg-2">
                        <a class="nav-link nav-pill {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Inicio</a>
                        <a class="nav-link nav-pill {{ request()->routeIs('reservations.create') ? 'active' : '' }}" href="{{ route('reservations.create') }}">Reservar</a>
                        <a class="nav-link nav-pill {{ request()->routeIs('occupancy.index') ? 'active' : '' }}" href="{{ route('occupancy.index') }}">Sala</a>
                        <button class="btn btn-demo-secondary ms-lg-2" type="button" data-open-settings>
                            <i class="bi bi-sliders me-2"></i>Preferencias
                        </button>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <main class="pb-5">
        @yield('content')
    </main>

    <div class="modal fade" id="settingsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <span class="eyebrow">Preferencias</span>
                        <h2 class="h3 mb-0">Ajustes del servicio</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mini-note mb-4">
                        <i class="bi bi-gear-fill"></i>
                        <div>
                            <strong>Personaliza la experiencia del turno</strong>
                            <div class="small">Estos ajustes permiten adaptar la disponibilidad del salón según la operación del día.</div>
                        </div>
                    </div>

                    <form id="settings-form">
                        <div class="mb-3">
                            <label for="last_call_buffer" class="form-label">Minutos mínimos de anticipación</label>
                            <input type="number" class="form-control" id="last_call_buffer" min="15" max="240" required>
                        </div>

                        <div class="form-check form-switch fs-6">
                            <input class="form-check-input" type="checkbox" role="switch" id="allow_feriados">
                            <label class="form-check-label" for="allow_feriados">Aceptar reservas en feriados</label>
                        </div>

                        <div class="settings-holiday-section mt-3">
                            <label for="holiday_date_input" class="form-label">Días feriados</label>
                            <div class="holiday-input-row">
                                <input
                                    type="date"
                                    class="form-control"
                                    id="holiday_date_input"
                                >
                                <button type="button" class="btn btn-demo-secondary" id="holiday_date_add">
                                    <i class="bi bi-plus-lg me-2"></i>Agregar
                                </button>
                            </div>
                            <input type="hidden" id="holiday_dates">
                            <div class="holiday-chip-list mt-3" id="holiday_date_list"></div>
                            <div class="form-text">Seleccioná fechas puntuales para bloquear reservas cuando el modo feriado esté activo.</div>
                        </div>
                    </form>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-demo-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="settings-form" class="btn btn-demo-primary">
                        <span id="settings-save-label">Guardar cambios</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div class="toast" id="liveToast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header" id="toast-header">
                <strong class="me-auto" id="toast-title">Notificación</strong>
                <small id="toast-time">Ahora</small>
                <button type="button" class="btn-close btn-close-white ms-2" data-bs-dismiss="toast" aria-label="Cerrar"></button>
            </div>
            <div class="toast-body" id="toast-message"></div>
        </div>
    </div>

    <audio id="reservation-success-audio" preload="auto">
        <source src="{{ asset('audio/reservation-success.mp3') }}" type="audio/mpeg">
    </audio>
</div>
</body>
</html>
