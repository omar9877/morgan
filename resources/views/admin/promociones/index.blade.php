@extends('layouts.admin')

@section('titulo', 'Descuentos y promociones')

@section('content')
    @php $d = $ajuste->divisa ?? ''; @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="mb-0">Descuentos y promociones</h2>
            <p class="text-muted mb-0">Lo que crees aquí aparece solo en la tienda: etiqueta, precio original y precio con descuento.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.cupones.index') }}" class="btn btn-outline-primary"><i class="bi bi-ticket-perforated"></i> Cupones</a>
            <a href="{{ route('admin.promociones.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nueva promoción</a>
        </div>
    </div>

    <div class="row">
        @foreach ([['Vigente', 'Vigentes', 'bi-check-circle', 'verde'], ['Programada', 'Programadas', 'bi-calendar-event', ''], ['Vencida', 'Vencidas', 'bi-clock-history', 'arena'], ['Pausada', 'Pausadas', 'bi-pause-circle', 'terracota']] as [$clave, $et, $ic, $tn])
            <div class="col-6 col-lg-3">
                <a href="{{ route('admin.promociones.index', ['estado' => $clave]) }}" class="text-decoration-none">
                    <div class="card tarjeta-kpi"><div class="card-body kpi">
                        <span class="icono {{ $tn }}"><i class="bi {{ $ic }}"></i></span>
                        <div><div class="etiqueta">{{ $et }}</div><div class="valor">{{ $resumen[$clave] ?? 0 }}</div></div>
                    </div></div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label" for="buscar">Buscar</label>
                    <input type="search" id="buscar" name="buscar" value="{{ $buscar }}" class="form-control" placeholder="Nombre de la promoción">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="clase">Tipo</label>
                    <select name="clase" id="clase" class="form-select">
                        <option value="">Descuentos y promociones</option>
                        @foreach (\App\Models\Promocion::CLASES as $v => $et)<option value="{{ $v }}" @selected($clase === $v)>{{ $et }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="estado">Estado</label>
                    <select name="estado" id="estado" class="form-select">
                        <option value="">Todos</option>
                        @foreach (['Vigente', 'Programada', 'Vencida', 'Pausada'] as $e)<option @selected($estado === $e)>{{ $e }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1"><i class="bi bi-search"></i> Filtrar</button>
                    @if ($buscar || $clase || $estado)<a href="{{ route('admin.promociones.index') }}" class="btn btn-outline-secondary" title="Quitar filtros"><i class="bi bi-x-lg"></i></a>@endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr><th>Promoción</th><th>Tipo</th><th>Descuento</th><th class="text-center">Productos</th><th>Vigencia</th><th>Estado</th><th class="text-end">Acciones</th></tr>
                </thead>
                <tbody>
                    @forelse ($promociones as $p)
                        <tr>
                            <td><strong>{{ $p->nombre }}</strong>@if ($p->descripcion)<div class="small text-muted">{{ \Illuminate\Support\Str::limit($p->descripcion, 70) }}</div>@endif</td>
                            <td><span class="chip-estado {{ $p->clase === 'promocion' ? 'chip-promocion' : 'chip-descuento' }}"><i class="bi {{ $p->clase === 'promocion' ? 'bi-stars' : 'bi-tag-fill' }}"></i> {{ \App\Models\Promocion::CLASES[$p->clase] }}</span></td>
                            <td class="fw-bold">{{ $p->etiqueta($d) }}</td>
                            <td class="text-center">{{ $p->productos_count }}</td>
                            <td class="small">{{ $p->fecha_inicio->format('d/m/Y') }} → {{ $p->fecha_fin ? $p->fecha_fin->format('d/m/Y') : 'sin fin' }}</td>
                            <td><span class="badge {{ $p->claseEstado() }}">{{ $p->estado() }}</span></td>
                            <td class="text-end text-nowrap">
                                <form action="{{ route('admin.promociones.alternar', $p->id) }}" method="POST" class="d-inline">@csrf
                                    <button class="btn btn-sm btn-outline-secondary" title="{{ $p->activa ? 'Pausar' : 'Activar' }}"><i class="bi {{ $p->activa ? 'bi-pause-fill' : 'bi-play-fill' }}"></i></button>
                                </form>
                                <a href="{{ route('admin.promociones.edit', $p->id) }}" class="btn btn-sm btn-outline-primary" title="Editar"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('admin.promociones.destroy', $p->id) }}" method="POST" class="d-inline form-eliminar" data-nombre="{{ $p->nombre }}">@csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Todavía no hay promociones. <a href="{{ route('admin.promociones.create') }}">Crea la primera</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.form-eliminar').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            e.preventDefault();
            Swal.fire({ title: '¿Eliminar "' + f.dataset.nombre + '"?', text: 'Los productos vuelven a su precio normal. Los pedidos anteriores no cambian.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar', confirmButtonColor: ssColor('danger') })
                .then(function (r) { if (r.isConfirmed) { f.submit(); } });
        });
    });
</script>
@endpush
