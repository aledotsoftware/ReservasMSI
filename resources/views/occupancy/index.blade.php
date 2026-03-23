@extends('layouts.demo')

@section('title', 'MSI Restaurant | Ocupación')

@section('content')
    <section class="container section-block">
        <div class="glass-panel">
            <div class="section-heading mb-0">
                <div>
                    <span class="eyebrow">Sala</span>
                    <h1 class="fs-1 fw-bold mb-2">Ocupación por fecha</h1>
                    <p>Vista interna para supervisar sectores, ubicaciones y mesas comprometidas a lo largo del servicio.</p>
                </div>
                <div class="listing-toolbar">
                    <div class="mb-3 mb-lg-0">
                        <label for="listing_date" class="form-label mb-2">Fecha</label>
                        <input type="date" class="form-control" id="listing_date">
                    </div>
                    <div>
                        <label for="listing_search" class="form-label mb-2">Buscar reserva</label>
                        <input type="search" class="form-control" id="listing_search" placeholder="Ej. A190301">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="container section-block">
        <div class="row g-4">
            <div class="col-12 col-xl-7">
                <div class="glass-panel h-100">
                    <div class="mini-note mb-0">
                        <i class="bi bi-database-check"></i>
                        <div>
                            <strong>Lectura operativa</strong>
                            <div class="small">Cada bloque muestra sector, ubicación, mesas configuradas y las mesas efectivamente comprometidas por turno.</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-xl-5">
                <div class="glass-panel h-100">
                    <div class="settings-summary mb-0" id="dashboard-summary"></div>
                </div>
            </div>
        </div>
    </section>

    <section class="container section-block">
        <div class="glass-panel position-relative">
            <div class="spinner-overlay d-none" id="listing-spinner">
                <div class="spinner-border text-success" role="status"></div>
            </div>

            <div id="listing-results">
                <div class="empty-state-panel">
                    <i class="bi bi-hourglass-split fs-1 d-block mb-3"></i>
                    <p class="mb-0">Cargando ocupación para la fecha seleccionada...</p>
                </div>
            </div>
        </div>
    </section>
@endsection
