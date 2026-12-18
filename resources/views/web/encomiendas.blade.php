@extends('layouts.web')

@section('content')
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0">Encomienda {{ $tipo === 'flota' ? 'por Via terrestre (flota/bus)' : 'Via aérea (avión)' }}</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li><a href="{{ route('web.envios') }}">Lugares de envío</a></li>
                    <li class="current">{{ $tipo === 'flota' ? 'Flota' : 'Aérea' }}</li>
                </ol>
            </nav>
        </div>
    </div>

    <section class="section">
        <div class="container" data-aos="fade-up">
            <p class="text-muted">
                Empresas que realizan encomiendas {{ $tipo === 'flota' ? 'por flota' : 'por avión' }} y sus precios según el departamento de destino.
                Los precios son referenciales y los coordinamos contigo antes de despachar.
            </p>

            <form method="GET" class="d-flex flex-wrap align-items-center gap-2 mb-4">
                <label for="departamento" class="mb-0 fw-semibold">Mi departamento:</label>
                <select name="departamento" id="departamento" class="form-select w-auto" onchange="this.form.submit()">
                    <option value="">Todos los departamentos</option>
                    @foreach ($departamentos as $d)
                        <option value="{{ $d }}" @selected($departamento === $d)>{{ $d }}</option>
                    @endforeach
                </select>
                @if ($departamento)<a href="{{ route('web.encomiendas', $tipo) }}" class="btn btn-sm btn-outline-secondary">Quitar filtro</a>@endif
            </form>

            @forelse ($empresas as $empresa)
                <div class="card shadow-sm mb-4">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h2 class="h5 mb-0"><i class="bi {{ $tipo === 'flota' ? 'bi-bus-front' : 'bi-airplane' }}"></i> {{ $empresa->nombre }}</h2>
                        @if ($empresa->maps_url)
                            <a href="{{ $empresa->maps_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-dark btn-sm"><i class="bi bi-map"></i> Ver oficina en Google Maps</a>
                        @endif
                    </div>
                    <div class="card-body">
                        <p class="small text-muted mb-2">
                            @if ($empresa->direccion_origen)<i class="bi bi-geo-alt"></i> {{ $empresa->direccion_origen }}<br>@endif
                            @if ($empresa->telefono)<i class="bi bi-telephone"></i> {{ $empresa->telefono }}@endif
                        </p>
                        @if ($empresa->notas)<p class="small mb-3">{{ $empresa->notas }}</p>@endif

                        @if ($empresa->tarifas->isEmpty())
                            <p class="text-muted mb-0">Consulta el precio para tu destino.</p>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered align-middle mb-0">
                                    <thead class="table-light"><tr><th>Departamento</th><th>Destino</th><th>Detalle</th><th>Tiempo</th><th>Precio</th></tr></thead>
                                    <tbody>
                                        @foreach ($empresa->tarifas as $t)
                                            <tr>
                                                <td class="fw-semibold">{{ $t->departamento }}</td>
                                                <td>{{ $t->ciudad_destino ?: '—' }}</td>
                                                <td>{{ $t->detalle ?: '—' }}</td>
                                                <td>{{ $t->tiempo ?: '—' }}</td>
                                                <td>{{ $ajuste->divisa ?? 'Bs' }} {{ rtrim(rtrim(number_format($t->precio, 2, '.', ''), '0'), '.') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="alert alert-info text-center">
                    @if ($departamento)
                        Todavía no tenemos empresas {{ $tipo === 'flota' ? 'de flota' : 'aéreas' }} registradas para {{ $departamento }}.
                    @else
                        Todavía no hay empresas publicadas.
                    @endif
                    Consúltanos y buscamos la mejor opción.
                </div>
            @endforelse

            <div class="d-flex flex-wrap gap-2 mt-3">
                <a href="{{ route('web.encomiendas', $tipo === 'flota' ? 'aerea' : 'flota') }}" class="btn btn-outline-dark">
                    Ver encomiendas {{ $tipo === 'flota' ? 'aéreas' : 'por flota' }}
                </a>
                <a href="{{ route('web.envios') }}" class="btn btn-outline-secondary">Volver a lugares de envío</a>
            </div>
        </div>
    </section>
@endsection
