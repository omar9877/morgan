@extends('layouts.admin')

@section('content')
    <h1>Envíos y entregas</h1>
    <p class="text-muted">Administra lo que ven tus clientes en «Lugares de envío»: puntos de entrega en mano, entregas a domicilio y empresas de encomienda con sus precios.</p>
    <hr>

    @php
        $tabs = ['puntos' => ['bi-geo-alt', 'Entrega en mano'], 'domicilio' => ['bi-house-door', 'Entrega a domicilio'], 'empresas' => ['bi-bus-front', 'Encomiendas (flota y avión)']];
    @endphp
    <ul class="nav nav-pills mb-4">
        @foreach ($tabs as $clave => [$icono, $titulo])
            <li class="nav-item">
                <a class="nav-link {{ $tab === $clave ? 'active' : '' }}" href="{{ route('admin.envios.index', ['tab' => $clave]) }}">
                    <i class="bi {{ $icono }}"></i> {{ $titulo }}
                </a>
            </li>
        @endforeach
    </ul>

    {{-- ============================================================ ENTREGA EN MANO --}}
    @if ($tab === 'puntos')
        <div class="card">
            <div class="card-header"><h4>Agregar punto de entrega</h4></div>
            <div class="card-body">
                <form action="{{ route('admin.envios.puntos.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @include('admin.envios._form_punto', ['ciudades' => $ciudades, 'zonas' => $zonas, 'idFotos' => 'fotosNuevo'])
                    <button class="btn btn-primary mt-4"><i class="bi bi-plus-circle"></i> Guardar punto</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h4>Puntos registrados ({{ $puntos->count() }})</h4></div>
            <div class="card-body">
                @forelse ($puntos->groupBy('ciudad') as $ciudad => $porCiudad)
                    <h5 class="mt-3"><i class="bi bi-buildings"></i> {{ $ciudad }}</h5>
                    @foreach ($porCiudad->groupBy('zona') as $zona => $porZona)
                        <div class="fw-semibold text-muted mt-2">Zona: {{ $zona }}</div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle">
                                <thead><tr><th style="width:90px">Fotos</th><th>Lugar</th><th>Horario</th><th>Mapa</th><th>Estado</th><th style="width:150px">Acciones</th></tr></thead>
                                <tbody>
                                    @foreach ($porZona as $punto)
                                        <tr>
                                            <td>
                                                @if ($punto->imagenes->isNotEmpty())
                                                    <img src="{{ asset('storage/' . $punto->imagenes->first()->imagen) }}" alt="" style="height:50px;width:70px;object-fit:cover;border-radius:4px">
                                                    <small class="text-muted">{{ $punto->imagenes->count() }} foto(s)</small>
                                                @else <span class="text-muted small">Sin fotos</span> @endif
                                            </td>
                                            <td><strong>{{ $punto->nombre }}</strong><small class="d-block text-muted">{{ $punto->direccion }}</small></td>
                                            <td>{{ $punto->horario ?: '—' }}</td>
                                            <td>@if ($punto->maps_url)<a href="{{ $punto->maps_url }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-geo-alt"></i> Abrir</a>@else — @endif</td>
                                            <td><span class="badge {{ $punto->activo ? 'bg-success' : 'bg-secondary' }}">{{ $punto->activo ? 'Visible' : 'Oculto' }}</span></td>
                                            <td>
                                                <a href="{{ route('admin.envios.puntos.edit', $punto->id) }}" class="btn btn-success btn-sm"><i class="bi bi-pencil"></i></a>
                                                <form action="{{ route('admin.envios.puntos.destroy', $punto->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar este punto y sus fotos?')">
                                                    @csrf @method('DELETE')
                                                    <button class="btn btn-danger btn-sm"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endforeach
                @empty
                    <p class="text-muted mb-0">Todavía no agregaste puntos de entrega.</p>
                @endforelse
            </div>
        </div>
    @endif

    {{-- ============================================================ DOMICILIO --}}
    @if ($tab === 'domicilio')
        <div class="card">
            <div class="card-header"><h4>Agregar tarifa de entrega a domicilio</h4></div>
            <div class="card-body">
                <form action="{{ route('admin.envios.domicilio.store') }}" method="POST">
                    @csrf
                    @include('admin.envios._form_domicilio', ['ciudades' => $ciudades])
                    <datalist id="zonasSugeridas">@foreach ($zonas as $z)<option value="{{ $z }}">@endforeach</datalist>
                    <button class="btn btn-primary mt-4"><i class="bi bi-plus-circle"></i> Guardar tarifa</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h4>Tarifas registradas ({{ $domicilio->count() }})</h4></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-sm align-middle">
                        <thead><tr><th>Ciudad</th><th>Zona</th><th>Costo adicional</th><th>Tiempo</th><th>Estado</th><th style="width:150px">Acciones</th></tr></thead>
                        <tbody>
                            @forelse ($domicilio as $t)
                                <tr>
                                    <td>{{ $t->ciudad }}</td>
                                    <td>{{ $t->zona }}@if ($t->descripcion)<small class="d-block text-muted">{{ $t->descripcion }}</small>@endif</td>
                                    <td>{{ $ajuste->divisa ?? 'Bs' }} {{ rtrim(rtrim(number_format($t->costo, 2, '.', ''), '0'), '.') }}</td>
                                    <td>{{ $t->tiempo ?: '—' }}</td>
                                    <td><span class="badge {{ $t->activo ? 'bg-success' : 'bg-secondary' }}">{{ $t->activo ? 'Visible' : 'Oculta' }}</span></td>
                                    <td>
                                        <a href="{{ route('admin.envios.domicilio.edit', $t->id) }}" class="btn btn-success btn-sm"><i class="bi bi-pencil"></i></a>
                                        <form action="{{ route('admin.envios.domicilio.destroy', $t->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar esta tarifa?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-sm"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">Todavía no agregaste tarifas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============================================================ EMPRESAS --}}
    @if ($tab === 'empresas')
        <div class="card">
            <div class="card-header"><h4>Agregar empresa de encomiendas</h4></div>
            <div class="card-body">
                <form action="{{ route('admin.envios.empresas.store') }}" method="POST">
                    @csrf
                    @include('admin.envios._form_empresa')
                    <button class="btn btn-primary mt-4"><i class="bi bi-plus-circle"></i> Guardar y agregar precios</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h4>Empresas registradas ({{ $empresas->count() }})</h4></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-sm align-middle">
                        <thead><tr><th>Empresa</th><th>Tipo</th><th>Teléfono</th><th>Destinos con precio</th><th>Estado</th><th style="width:150px">Acciones</th></tr></thead>
                        <tbody>
                            @forelse ($empresas as $e)
                                <tr>
                                    <td><strong>{{ $e->nombre }}</strong></td>
                                    <td>{{ \App\Models\EmpresaEncomienda::TIPOS[$e->tipo] ?? $e->tipo }}</td>
                                    <td>{{ $e->telefono ?: '—' }}</td>
                                    <td>{{ $e->tarifas_count }}</td>
                                    <td><span class="badge {{ $e->activo ? 'bg-success' : 'bg-secondary' }}">{{ $e->activo ? 'Visible' : 'Oculta' }}</span></td>
                                    <td>
                                        <a href="{{ route('admin.envios.empresas.edit', $e->id) }}" class="btn btn-success btn-sm" title="Editar y ver precios"><i class="bi bi-pencil"></i> Precios</a>
                                        <form action="{{ route('admin.envios.empresas.destroy', $e->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar la empresa y todas sus tarifas?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-sm"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">Todavía no agregaste empresas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endsection
