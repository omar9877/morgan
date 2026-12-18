@extends('layouts.admin')

@section('titulo', 'Cupones')

@section('content')
    @php $d = $ajuste->divisa ?? ''; @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="mb-0">Cupones de descuento</h2>
            <p class="text-muted mb-0">Códigos que el cliente escribe en su carrito antes de pagar. {{ $usosTotales }} uso(s) en total.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.promociones.index') }}" class="btn btn-outline-primary"><i class="bi bi-tag-fill"></i> Descuentos y promociones</a>
            <a href="{{ route('admin.cupones.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo cupón</a>
        </div>
    </div>

    <div class="row">
        @foreach ([['Activo', 'Activos', 'bi-check-circle', 'verde'], ['Programado', 'Programados', 'bi-calendar-event', ''], ['Vencido', 'Vencidos', 'bi-clock-history', 'arena'], ['Agotado', 'Agotados', 'bi-slash-circle', 'terracota']] as [$clave, $et, $ic, $tn])
            <div class="col-6 col-lg-3">
                <a href="{{ route('admin.cupones.index', ['estado' => $clave]) }}" class="text-decoration-none">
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
                <div class="col-md-6">
                    <label class="form-label" for="buscar">Buscar por código o descripción</label>
                    <input type="search" id="buscar" name="buscar" value="{{ $buscar }}" class="form-control" placeholder="Ej: VERANO10">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="estado">Estado</label>
                    <select name="estado" id="estado" class="form-select">
                        <option value="">Todos</option>
                        @foreach (['Activo', 'Programado', 'Vencido', 'Pausado', 'Agotado'] as $e)<option @selected($estado === $e)>{{ $e }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1"><i class="bi bi-search"></i> Filtrar</button>
                    @if ($buscar || $estado)<a href="{{ route('admin.cupones.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>@endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Código</th><th>Descuento</th><th>Aplica a</th><th>Condiciones</th><th>Vigencia</th><th class="text-center">Usos</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                    @forelse ($cupones as $c)
                        <tr>
                            <td><span class="codigo-cupon">{{ $c->codigo }}</span>@if ($c->descripcion)<div class="small text-muted mt-1">{{ \Illuminate\Support\Str::limit($c->descripcion, 50) }}</div>@endif</td>
                            <td class="fw-bold">{{ $c->tipo === 'porcentaje' ? \App\Support\Dinero::formato($c->valor) . ' %' : $d . ' ' . \App\Support\Dinero::formato($c->valor) }}</td>
                            <td>{{ $c->aplica_a === 'productos' ? $c->productos_count . ' producto(s)' : 'Toda la tienda' }}</td>
                            <td class="small">
                                @if ($c->monto_minimo)<div>Compra mín. {{ $d }} {{ \App\Support\Dinero::formato($c->monto_minimo) }}</div>@endif
                                @if ($c->usos_por_usuario)<div>{{ $c->usos_por_usuario }} uso(s) por cliente</div>@endif
                                @if ($c->solo_primera_compra)<div>Solo primera compra</div>@endif
                                @if ($c->excluir_en_oferta)<div>No suma con ofertas</div>@endif
                                @if (! $c->monto_minimo && ! $c->usos_por_usuario && ! $c->solo_primera_compra && ! $c->excluir_en_oferta)<span class="text-muted">Sin condiciones</span>@endif
                            </td>
                            <td class="small">{{ $c->fecha_inicio->format('d/m/Y') }} → {{ $c->fecha_fin ? $c->fecha_fin->format('d/m/Y') : 'sin fin' }}</td>
                            <td class="text-center">{{ $c->usos_count }}{{ $c->usos_maximos ? ' / ' . $c->usos_maximos : '' }}</td>
                            <td><span class="badge {{ $c->claseEstado() }}">{{ $c->estado() }}</span></td>
                            <td class="text-end text-nowrap">
                                <form action="{{ route('admin.cupones.alternar', $c->id) }}" method="POST" class="d-inline">@csrf
                                    <button class="btn btn-sm btn-outline-secondary" title="{{ $c->activo ? 'Pausar' : 'Activar' }}"><i class="bi {{ $c->activo ? 'bi-pause-fill' : 'bi-play-fill' }}"></i></button>
                                </form>
                                <a href="{{ route('admin.cupones.edit', $c->id) }}" class="btn btn-sm btn-outline-primary" title="Editar"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('admin.cupones.destroy', $c->id) }}" method="POST" class="d-inline form-eliminar" data-nombre="{{ $c->codigo }}">@csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Todavía no hay cupones. <a href="{{ route('admin.cupones.create') }}">Crea el primero</a>.</td></tr>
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
            Swal.fire({ title: '¿Eliminar el cupón ' + f.dataset.nombre + '?', text: 'Si ya se usó en pedidos, se conserva y solo podrás pausarlo.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar', confirmButtonColor: ssColor('danger') })
                .then(function (r) { if (r.isConfirmed) { f.submit(); } });
        });
    });
</script>
@endpush
