@extends('layouts.admin')

@section('content')
    @php
        $d = $ajuste->divisa ?? '';
        $cerrado = $periodo->estaCerrado();
        $fmt = fn ($n, $dec = 2) => number_format((float) $n, $dec, '.', '');
        $costoTotal = (float) $periodo->total_compra + (float) $periodo->gastos_viaje + (float) $periodo->gastos_fijos;
        $viaje = $periodo->gastos->where('tipo', 'viaje');
        $fijos = $periodo->gastos->where('tipo', 'fijo');
    @endphp

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1 class="mb-0">{{ $periodo->nombre }}
            @if ($cerrado)<span class="badge bg-secondary fs-6">Cerrado</span>@else<span class="badge bg-success fs-6">Abierto</span>@endif
        </h1>
        <div>
            <a href="{{ route('admin.periodos.index') }}" class="btn btn-outline-secondary">Volver</a>
            @unless ($cerrado)
                <form action="{{ route('admin.periodos.cerrar', $periodo->id) }}" method="POST" class="d-inline" id="form_cerrar">@csrf
                    <button type="submit" class="btn btn-warning" id="btn_cerrar"><i class="bi bi-lock"></i> Cerrar período</button>
                </form>
            @endunless
        </div>
    </div>
    <p class="text-muted">{{ $periodo->fecha_inicio->format('d/m/Y') }} – {{ $periodo->fecha_fin->format('d/m/Y') }}</p>
    <hr>

    @if ($errors->any())
        <div class="alert alert-danger">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
    @endif

    @if ($comprasCount > 0 && (float) $periodo->gastos_viaje + (float) $periodo->gastos_fijos == 0)
        <div class="alert alert-warning">Este período ya tiene compras pero todavía no tiene gastos cargados: sus productos aún no llevan gastos en el costo.</div>
    @endif

    <div class="row text-center mb-3 g-3">
        <div class="col-md-3"><div class="card h-100"><div class="card-body">
            <small class="text-muted d-block">Total de compra</small><h4 class="mb-0">{{ $d }} {{ $fmt($periodo->total_compra) }}</h4>
            <small class="text-muted">{{ $comprasCount }} compra(s)</small>
        </div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body">
            <small class="text-muted d-block">Gastos de viaje</small><h4 class="mb-0">{{ $d }} {{ $fmt($periodo->gastos_viaje) }}</h4>
            <small class="text-muted">Factor {{ $fmt($periodo->factor_viaje * 100, 4) }}%</small>
        </div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body">
            <small class="text-muted d-block">Gastos fijos</small><h4 class="mb-0">{{ $d }} {{ $fmt($periodo->gastos_fijos) }}</h4>
            <small class="text-muted">Factor {{ $fmt($periodo->factor_fijo * 100, 4) }}%</small>
        </div></div></div>
        <div class="col-md-3"><div class="card h-100"><div class="card-body">
            <small class="text-muted d-block">Costo total (compra + gastos)</small><h4 class="mb-0">{{ $d }} {{ $fmt($costoTotal) }}</h4>
            <small class="text-muted">Gastos: +{{ $fmt($periodo->factorTotal() * 100, 4) }}%</small>
        </div></div></div>
    </div>

    <div class="row g-3">
        {{-- GASTOS --}}
        <div class="col-lg-5">
            <div class="card"><div class="card-header"><h5 class="mb-0">Gastos del período</h5></div><div class="card-body">
                @foreach ([['Gastos de viaje', $viaje], ['Gastos fijos', $fijos]] as $bloque)
                    @php [$titulo, $lista] = $bloque; @endphp
                    <h6>{{ $titulo }}</h6>
                    <div class="table-responsive"><table class="table table-sm">
                        <tbody>
                            @forelse ($lista as $g)
                                <tr>
                                    <td>{{ $g->concepto }}</td>
                                    <td class="text-end">{{ $d }} {{ $fmt($g->monto) }}</td>
                                    @unless ($cerrado)
                                        <td class="text-end" style="width:48px">
                                            <form action="{{ route('admin.periodos.gastos.destroy', $g->id) }}" method="POST" class="form-quitar">@csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" title="Quitar"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    @endunless
                                </tr>
                            @empty
                                <tr><td class="text-muted">Sin gastos de este tipo</td></tr>
                            @endforelse
                        </tbody>
                    </table></div>
                @endforeach

                @if ($gastosFinanzas > 0)
                    <p class="small text-muted">Referencia: en Finanzas hay {{ $d }} {{ $fmt($gastosFinanzas) }} de gastos operativos en estas fechas (alquiler, servicios, transporte…). No se suman solos: cárgalos aquí los que quieras repartir.</p>
                @endif

                @unless ($cerrado)
                    <hr>
                    <form action="{{ route('admin.periodos.gastos.store', $periodo->id) }}" method="POST">
                        @csrf
                        <div class="row g-2">
                            <div class="col-12">
                                <select name="tipo" class="form-select" required>
                                    <option value="viaje" @selected(old('tipo') === 'viaje')>Gasto de viaje (transporte, taxi, comida…)</option>
                                    <option value="fijo" @selected(old('tipo') === 'fijo')>Gasto fijo (alquiler, internet, sueldos…)</option>
                                </select>
                            </div>
                            <div class="col-7"><input type="text" name="concepto" class="form-control" placeholder="Concepto" maxlength="100" value="{{ old('concepto') }}" required></div>
                            <div class="col-5"><input type="number" name="monto" class="form-control" placeholder="Monto" step="0.01" min="0.01" value="{{ old('monto') }}" required></div>
                            <div class="col-12"><button class="btn btn-primary w-100"><i class="bi bi-plus-circle"></i> Agregar gasto</button></div>
                        </div>
                    </form>
                @endunless
            </div></div>
        </div>

        {{-- COMPRAS --}}
        <div class="col-lg-7">
            <div class="card"><div class="card-header"><h5 class="mb-0">Costo de lo comprado</h5></div><div class="card-body">
                <div class="table-responsive"><table class="table table-sm align-middle">
                    <thead><tr><th>Producto</th><th class="text-end">Unid.</th><th class="text-end">Costo compra</th><th class="text-end">Costo con gastos</th></tr></thead>
                    <tbody>
                        @forelse ($lineas as $l)
                            <tr>
                                <td>{{ $l->nombre }} <small class="text-muted">{{ $l->codigo }}</small></td>
                                <td class="text-end">{{ (int) $l->unidades }}</td>
                                <td class="text-end">{{ $fmt($l->costo_compra) }}</td>
                                <td class="text-end"><strong>{{ $fmt($l->costo_con_gastos) }}</strong>
                                    @if ($l->costo_compra > 0)<small class="text-muted">(+{{ $fmt(($l->costo_con_gastos / $l->costo_compra - 1) * 100) }}%)</small>@endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">Todavía no hay compras en estas fechas. Regístralas en <a href="{{ route('admin.compras.create') }}">Compras</a>.</td></tr>
                        @endforelse
                    </tbody>
                </table></div>

                @if ($comprasCount > 0)
                    <hr>
                    <form action="{{ route('admin.periodos.precios', $periodo->id) }}" method="POST" class="d-flex align-items-center gap-3 flex-wrap">
                        @csrf
                        <button class="btn btn-success"><i class="bi bi-tag"></i> Actualizar precios de venta</button>
                        <small class="text-muted">
                            @if ($desactualizados > 0)
                                <strong class="text-danger">{{ $desactualizados }} producto(s)</strong> tienen un precio de venta que no corresponde a su costo actual.
                            @else
                                Los precios de venta de estos productos están al día.
                            @endif
                            Los precios no cambian solos: se aplican con este botón.
                        </small>
                    </form>
                @endif
            </div></div>
        </div>
    </div>

    <p class="text-muted small mt-3">
        Costo con gastos = costo de compra × (1 + factor de viaje + factor fijo). Cada producto usa el factor del último período en que se compró.
        Los gastos fijos se reparten asumiendo que se vende todo lo comprado en el período; si se vende menos, el costo real por unidad es mayor.
    </p>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.form-quitar').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                Swal.fire({ title: '¿Quitar este gasto?', text: 'Los costos del período se recalcularán.', icon: 'question', showDenyButton: true, confirmButtonText: 'Quitar', denyButtonText: 'Cancelar' })
                    .then(function (r) { if (r.isConfirmed) { form.submit(); } });
            });
        });
        var formCerrar = document.getElementById('form_cerrar');
        if (formCerrar) {
            formCerrar.addEventListener('submit', function (e) {
                e.preventDefault();
                Swal.fire({ title: '¿Cerrar el período?', text: 'Después no se podrán editar sus gastos ni registrar compras con fechas de este período.', icon: 'warning', showDenyButton: true, confirmButtonText: 'Cerrar período', denyButtonText: 'Cancelar' })
                    .then(function (r) { if (r.isConfirmed) { formCerrar.submit(); } });
            });
        }
    </script>
@endpush
