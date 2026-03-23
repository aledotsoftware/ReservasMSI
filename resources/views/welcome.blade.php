<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MSI Group Reservations Demo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="app-shell">
    <header class="site-header">
        <div class="container">
            <nav class="navbar navbar-expand-lg">
                <a href="/" class="navbar-brand d-flex align-items-center gap-3 m-0">
                    <span class="brand-mark">
                        <i class="bi bi-calendar2-week"></i>
                    </span>
                    <span class="brand-copy">
                        <span class="brand-kicker">Demo Tecnica</span>
                        <span class="brand-title">MSI Reservations</span>
                    </span>
                </a>

                <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#demoNav">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse justify-content-lg-end mt-3 mt-lg-0" id="demoNav">
                    <div class="navbar-nav align-items-lg-center gap-lg-2">
                        <a class="nav-link nav-pill" href="#dashboard-section" data-scroll-target="#dashboard-section">Inicio</a>
                        <a class="nav-link nav-pill" href="#reservation-section" data-scroll-target="#reservation-section">Nueva reserva</a>
                        <a class="nav-link nav-pill" href="#listing-section" data-scroll-target="#listing-section">Listado por fecha</a>
                        <button class="btn btn-demo-secondary ms-lg-2" type="button" data-open-settings>
                            <i class="bi bi-sliders me-2"></i>Configuracion demo
                        </button>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <main class="pb-5">
        <section class="container section-block" id="dashboard-section">
            <div class="hero-panel row g-0 align-items-stretch">
                <div class="col-xl-7">
                    <div class="hero-copy">
                        <span class="eyebrow">
                            <i class="bi bi-stars"></i>
                            Sistema de reservas para demo
                        </span>
                        <h1 class="hero-title">Una experiencia simple, elegante y lista para evaluar.</h1>
                        <p class="hero-lead">
                            Esta interfaz concentra exactamente lo pedido en la prueba: solicitud de reserva con asignacion automatica de ubicacion y listado operativo por fecha, con un bonus controlado para ajustar reglas de demo sin salir del scope.
                        </p>

                        <div class="hero-actions">
                            <button class="btn btn-demo-primary" id="hero-reserve" type="button">
                                <i class="bi bi-plus-circle me-2"></i>Crear reserva
                            </button>
                            <button class="btn btn-demo-secondary" id="hero-listing" type="button">
                                <i class="bi bi-layout-text-window-reverse me-2"></i>Ver ocupacion
                            </button>
                        </div>

                        <div class="hero-rules">
                            <div class="rule-chip">
                                <span class="summary-chip-label">Horario</span>
                                <strong>L-V 10 a 24 · Sab 22 a 2 · Dom 12 a 16</strong>
                            </div>
                            <div class="rule-chip">
                                <span class="summary-chip-label">Regla de reserva</span>
                                <strong>Hasta 3 mesas · 2 horas por defecto</strong>
                            </div>
                            <div class="rule-chip">
                                <span class="summary-chip-label">Modo demo</span>
                                <strong>Sin login · mesas precargadas</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-5">
                    <div class="hero-side h-100">
                        <div class="showcase-card mb-3">
                            <h2 class="mb-3">Lo que puede probar el evaluador</h2>
                            <div class="showcase-grid">
                                <div class="showcase-tile">
                                    <strong>Punto 3</strong>
                                    <p>Reserva con asignacion automatica por orden, validacion horaria y combinacion de mesas.</p>
                                </div>
                                <div class="showcase-tile">
                                    <strong>Punto 4</strong>
                                    <p>Lectura operativa por fecha, desglosada por seccion, ubicacion y mesas ocupadas.</p>
                                </div>
                            </div>
                        </div>

                        <div class="status-card">
                            <h2 class="mb-3">Estado rapido</h2>
                            <div class="settings-summary mb-3" id="settings-summary"></div>
                            <div class="settings-summary" id="dashboard-summary"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="container section-block">
            <div class="row g-3" id="quick-stats"></div>
        </section>

        <section class="container section-block" id="reservation-section">
            <div class="section-heading">
                <div>
                    <span class="eyebrow">Punto 3</span>
                    <h2>Solicitud de reserva</h2>
                    <p>Formulario pensado para que el flujo sea claro, rapido y demostrable en pocos segundos.</p>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="glass-panel position-relative h-100">
                        <div class="spinner-overlay d-none" id="form-spinner">
                            <div class="spinner-border text-success" role="status"></div>
                        </div>

                        <div class="mini-note">
                            <i class="bi bi-lightning-charge-fill"></i>
                            <div>
                                <strong>Asignacion automatica por orden</strong>
                                <div class="small">El sistema intenta primero en A, luego B, C y D. Si no puede acomodar la reserva dentro de una misma ubicacion, la rechaza con mensaje claro.</div>
                            </div>
                        </div>

                        <form id="reservation-form" novalidate>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="customer_email" class="form-label">Email del titular</label>
                                    <input type="email" class="form-control" id="customer_email" placeholder="titular@demo.com" required>
                                </div>
                                <div class="col-md-3">
                                    <label for="reservation_date" class="form-label">Fecha</label>
                                    <input type="date" class="form-control" id="reservation_date" required>
                                </div>
                                <div class="col-md-3">
                                    <label for="reservation_time" class="form-label">Hora</label>
                                    <input type="time" class="form-control" id="reservation_time" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="people_count" class="form-label">Cantidad de personas</label>
                                    <input type="number" class="form-control" id="people_count" min="1" max="20" placeholder="Ej. 4" required>
                                </div>
                                <div class="col-md-8 d-flex align-items-end">
                                    <div class="w-100 subtle-text small">
                                        Duracion por defecto: <strong>2 horas</strong>. La validacion respeta anticipacion minima, horario operativo, feriados y capacidad por hasta 3 mesas.
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-demo-primary">
                                    <i class="bi bi-check2-circle me-2"></i>Confirmar reserva
                                </button>
                                <button type="button" class="btn btn-demo-secondary" data-scroll-target="#listing-section">
                                    <i class="bi bi-eye me-2"></i>Ver ocupacion
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="glass-panel h-100">
                        <div class="section-heading mb-3">
                            <div>
                                <span class="eyebrow">Respuesta</span>
                                <h2 class="fs-3">Resultado de la solicitud</h2>
                            </div>
                        </div>

                        <div id="booking-feedback" class="d-none"></div>
                        <div id="booking-summary">
                            <div class="empty-state-panel">
                                <i class="bi bi-hand-index-thumb fs-1 d-block mb-3"></i>
                                <p class="mb-0">Complete el formulario para ver la ubicacion asignada, las mesas utilizadas y el detalle del turno.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="container section-block" id="listing-section">
            <div class="section-heading">
                <div>
                    <span class="eyebrow">Punto 4</span>
                    <h2>Listado por fecha</h2>
                    <p>Lectura administrativa agrupada por seccion y ubicacion, con las mesas ocupadas expuestas de forma explicita.</p>
                </div>
                <div class="glass-panel py-3 px-3">
                    <label for="listing_date" class="form-label mb-2">Fecha a consultar</label>
                    <input type="date" class="form-control" id="listing_date">
                </div>
            </div>

            <div class="glass-panel position-relative">
                <div class="spinner-overlay d-none" id="listing-spinner">
                    <div class="spinner-border text-success" role="status"></div>
                </div>

                <div class="mini-note">
                    <i class="bi bi-database-check"></i>
                    <div>
                        <strong>Consulta operativa</strong>
                        <div class="small">La vista esta pensada para que gerencia identifique rapido reservas, mesas ocupadas y zonas con mas carga en la fecha elegida.</div>
                    </div>
                </div>

                <div class="accordion" id="listing-results">
                    <div class="empty-state-panel">
                        <i class="bi bi-hourglass-split fs-1 d-block mb-3"></i>
                        <p class="mb-0">Cargando ocupacion para la fecha seleccionada...</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <div class="modal fade" id="settingsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <span class="eyebrow">Bonus demo</span>
                        <h2 class="h3 mb-0">Configuracion temporal</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mini-note mb-4">
                        <i class="bi bi-gear-fill"></i>
                        <div>
                            <strong>Fuera del scope principal, pero util para demo</strong>
                            <div class="small">Estos valores se guardan temporalmente para probar escenarios de negocio sin crear un panel administrativo completo.</div>
                        </div>
                    </div>

                    <form id="settings-form">
                        <div class="mb-3">
                            <label for="last_call_buffer" class="form-label">Minutos de anticipacion minima</label>
                            <input type="number" class="form-control" id="last_call_buffer" min="15" max="240" required>
                        </div>

                        <div class="form-check form-switch fs-6">
                            <input class="form-check-input" type="checkbox" role="switch" id="allow_feriados">
                            <label class="form-check-label" for="allow_feriados">Permitir reservas en feriados</label>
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
                <strong class="me-auto" id="toast-title">Notificacion</strong>
                <small id="toast-time">Ahora</small>
                <button type="button" class="btn-close btn-close-white ms-2" data-bs-dismiss="toast" aria-label="Cerrar"></button>
            </div>
            <div class="toast-body" id="toast-message"></div>
        </div>
    </div>
</div>
</body>
</html>
