@extends('layouts.demo')

@section('title', 'MSI Restaurant | Inicio')

@section('content')
    <section class="container section-block">
        <div class="hero-panel row g-0 align-items-stretch">
            <div class="col-xl-7">
                <div class="hero-copy">
                    <span class="eyebrow">
                        <i class="bi bi-stars"></i>
                        Bienvenidos
                    </span>
                    <h1 class="hero-title">Una mesa lista para compartir buenos momentos.</h1>
                    <p class="hero-lead">
                        Reservá en pocos pasos, elegí entre los turnos disponibles y recibí una confirmación inmediata para disfrutar el salón con tranquilidad.
                    </p>

                    <div class="hero-actions">
                        <a class="btn btn-demo-primary" href="{{ route('reservations.create') }}">
                            <i class="bi bi-ticket-detailed me-2"></i>Reservar una mesa
                        </a>
                        <a class="btn btn-demo-secondary" href="{{ route('occupancy.index') }}">
                            <i class="bi bi-layout-text-window-reverse me-2"></i>Reservar una mesa
                        </a>
                    </div>

                    <div class="hero-rules">
                        <div class="rule-chip">
                            <span class="summary-chip-label">Estadía sugerida</span>
                            <strong>Hasta 2 horas por reserva</strong>
                        </div>
                        <div class="rule-chip">
                            <span class="summary-chip-label">Confirmación</span>
                            <strong>Asignación inmediata según disponibilidad</strong>
                        </div>
                        <div class="rule-chip">
                            <span class="summary-chip-label">Servicio</span>
                            <strong>Salón organizado por sectores y ubicaciones</strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-5">
                <div class="hero-side h-100">
                    <div class="showcase-card mb-3">
                        <h2 class="mb-3">Pensado para una llegada simple</h2>
                        <div class="showcase-grid">
                            <div class="showcase-tile">
                                <strong>Reserva sin vueltas</strong>
                                <p>Completá tu correo, elegí fecha y horario, y obtené una confirmación rápida con mesas asignadas.</p>
                            </div>
                            <div class="showcase-tile">
                                <strong>Disponibilidad organizada</strong>
                                <p>La distribución por sectores ayuda a mantener una experiencia cómoda y equilibrada durante cada servicio.</p>
                            </div>
                        </div>
                    </div>

                    <div class="status-card">
                        <h2 class="mb-3">Horarios del local</h2>
                        <div class="schedule-list">
                            <div class="schedule-row"><span>Lunes a viernes</span><strong>10:00 a 24:00</strong></div>
                            <div class="schedule-row"><span>Sábados</span><strong>22:00 a 02:00</strong></div>
                            <div class="schedule-row"><span>Domingos</span><strong>12:00 a 16:00</strong></div>
                        </div>
                        <div class="settings-summary" id="dashboard-summary"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="container section-block">
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="glass-panel h-100">
                    <span class="eyebrow">Tu próxima salida</span>
                    <h2 class="fs-2 fw-bold mt-2">Elegí el mejor momento para venir</h2>
                    <p class="subtle-text mb-4">Consultá la hora actual del servicio, seleccioná tu turno ideal y asegurá tu lugar en segundos.</p>
                    <a class="btn btn-demo-primary" href="{{ route('reservations.create') }}">
                        <i class="bi bi-ticket-detailed me-2"></i>Reservar una mesa
                    </a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="glass-panel h-100">
                    <span class="eyebrow">Criterios del sistema</span>
                    <h2 class="fs-2 fw-bold mt-2">Cómo organizamos cada reserva</h2>
                    <div class="accordion criteria-accordion" id="criteriaAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#criteriaOne">
                                    Ubicación asignada automáticamente
                                </button>
                            </h2>
                            <div id="criteriaOne" class="accordion-collapse collapse show" data-bs-parent="#criteriaAccordion">
                                <div class="accordion-body">Cada solicitud se acomoda por orden entre las ubicaciones disponibles para mantener un flujo consistente en el salón.</div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#criteriaTwo">
                                    Disponibilidad protegida en tiempo real
                                </button>
                            </h2>
                            <div id="criteriaTwo" class="accordion-collapse collapse" data-bs-parent="#criteriaAccordion">
                                <div class="accordion-body">La verificación usa memoria en tiempo real y control de concurrencia para evitar asignaciones cruzadas en franjas muy demandadas.</div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#criteriaThree">
                                    Reserva clara y sin fricción
                                </button>
                            </h2>
                            <div id="criteriaThree" class="accordion-collapse collapse" data-bs-parent="#criteriaAccordion">
                                <div class="accordion-body">Pedimos sólo los datos esenciales y mostramos únicamente turnos realmente disponibles para hacer la elección más simple.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
