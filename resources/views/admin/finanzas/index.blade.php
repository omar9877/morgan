@extends('layouts.admin')

@section('content')
    @php $d = $ajuste->divisa ?? ''; $grupos = \App\Models\CategoriaFinanciera::GRUPOS; @endphp
    <h1>Finanzas</h1>
    <p class="text-muted">Todo el dinero del negocio en la moneda base ({{ $d }}). Las ventas, compras y devoluciones se registran solas; aquí cargas los gastos y retiros.</p>
    <hr>

    {{-- Saldos --}}
    <div class="row">
        <div class="col-lg-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <h6 class="text-muted mb-1">Saldo disponible total</h6>
                    <h3 class="mb-0">{{ $d }} {{ number_format($saldoTotal, 2) }}</h3>
                </div>
            </div>
        </div>
        @foreach ($cuentas as $c)
            <div class="col-lg-3 col-md-6">
                <div class="card {{ $c->activa ? '' : 'opacity-50' }}">
                    <div class="card-body">
                        <h6 class="text-muted mb-1">{{ $c->nombre }}</h6>
                        <h4 class="mb-0 {{ $c->saldo_actual < 0 ? 'text-danger' : '' }}">{{ $d }} {{ number_format($c->saldo_actual, 2) }}</h4>
                        @can('finanzas.gestionar')
                            <a class="small" data-bs-toggle="collapse" href="#cuenta-{{ $c->id }}">Editar</a>
                            <div class="collapse mt-2" id="cuenta-{{ $c->id }}">
                                <form method="POST" action="{{ route('admin.finanzas.cuenta_update', $c->id) }}">
                                    @csrf @method('PUT')
                                    <input type="text" name="nombre" value="{{ $c->nombre }}" class="form-control form-control-sm mb-1" required>
                                    <label class="small text-muted">Saldo inicial</label>
                                    <input aria-label="Saldo inicial" type="number" step="0.01" name="saldo_inicial" value="{{ $c->saldo_inicial }}" class="form-control form-control-sm mb-1" required>
                                    <div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="activa" value="1" id="act{{ $c->id }}" @checked($c->activa)><label class="form-check-label small" for="act{{ $c->id }}">Activa</label></div>
                                    <button class="btn btn-sm btn-primary">Guardar</button>
                                </form>
                            </div>
                        @endcan
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Período --}}
    <div class="card">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-2"><label class="form-label small">Desde</label><input type="date" name="desde" aria-label="Desde" value="{{ $desde }}" class="form-control"></div>
                <div class="col-md-2"><label class="form-label small">Hasta</label><input type="date" name="hasta" aria-label="Hasta" value="{{ $hasta }}" class="form-control"></div>
                <div class="col-md-2"><label class="form-label small">Tipo</label><select aria-label="Tipo" name="tipo" class="form-select"><option value="">Todos</option><option value="ingreso" @selected(request('tipo') === 'ingreso')>Ingresos</option><option value="egreso" @selected(request('tipo') === 'egreso')>Egresos</option></select></div>
                <div class="col-md-2"><label class="form-label small">Cuenta</label><select aria-label="Cuenta" name="cuenta" class="form-select"><option value="">Todas</option>@foreach ($cuentas as $c)<option value="{{ $c->id }}" @selected((string) request('cuenta') === (string) $c->id)>{{ $c->nombre }}</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label small">Categoría</label><select aria-label="Categoría" name="categoria" class="form-select"><option value="">Todas</option>@foreach ($categorias as $c)<option value="{{ $c->id }}" @selected((string) request('categoria') === (string) $c->id)>{{ $c->nombre }}</option>@endforeach</select></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Filtrar</button></div>
            </form>
            <hr>
            <div class="row text-center">
                <div class="col-md-4"><h6 class="text-muted">Ingresos del período</h6><h4 class="text-success">{{ $d }} {{ number_format($ingresos, 2) }}</h4></div>
                <div class="col-md-4"><h6 class="text-muted">Egresos del período</h6><h4 class="text-danger">{{ $d }} {{ number_format($egresos, 2) }}</h4></div>
                <div class="col-md-4"><h6 class="text-muted">Balance del período</h6><h4 class="{{ $ingresos - $egresos >= 0 ? 'text-success' : 'text-danger' }}">{{ $d }} {{ number_format($ingresos - $egresos, 2) }}</h4></div>
            </div>
            @if ($porGrupo->isNotEmpty())
                <div class="d-flex flex-wrap gap-2 justify-content-center mt-2">
                    @foreach ($porGrupo as $g)<span class="badge {{ $g['tipo'] === 'ingreso' ? 'bg-success' : 'bg-secondary' }}">{{ $g['grupo'] }}: {{ number_format($g['monto'], 2) }}</span>@endforeach
                </div>
            @endif
            <p class="small text-muted text-center mt-2 mb-0">Las compras de mercancía mueven el saldo pero no restan al beneficio hasta que el producto se vende (ver Estadísticas).</p>
        </div>
    </div>

    @can('finanzas.gestionar')
        <div class="row">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header"><h5 class="mb-0">Registrar gasto, retiro u otro movimiento</h5></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.finanzas.store') }}">
                            @csrf
                            <div class="row g-2">
                                <div class="col-md-4"><label class="form-label small">Tipo</label><select name="tipo" id="tipoMov" class="form-select" required><option value="egreso">Egreso</option><option value="ingreso">Ingreso</option></select></div>
                                <div class="col-md-4"><label class="form-label small">Fecha</label><input aria-label="Fecha" type="date" name="fecha" value="{{ old('fecha', now()->toDateString()) }}" class="form-control" required></div>
                                <div class="col-md-4"><label class="form-label small">Monto ({{ $d }})</label><input aria-label="Monto ({{ $d }})" type="number" step="0.01" min="0.01" name="monto" value="{{ old('monto') }}" class="form-control" required></div>
                                <div class="col-md-6"><label class="form-label small">Categoría</label>
                                    <select name="categoria_financiera_id" id="catMov" class="form-select" required>
                                        @foreach ($categoriasManuales as $c)<option value="{{ $c->id }}" data-tipo="{{ $c->tipo }}">{{ $c->nombre }}</option>@endforeach
                                    </select></div>
                                <div class="col-md-6"><label class="form-label small">Cuenta</label><select aria-label="Cuenta" name="cuenta_id" class="form-select" required>@foreach ($cuentas->where('activa', true) as $c)<option value="{{ $c->id }}">{{ $c->nombre }}</option>@endforeach</select></div>
                                <div class="col-md-8"><label class="form-label small">Concepto</label><input aria-label="Concepto" type="text" name="concepto" maxlength="255" value="{{ old('concepto') }}" class="form-control" required></div>
                                <div class="col-md-4"><label class="form-label small">Método</label><input aria-label="Método" type="text" name="metodo_pago" maxlength="30" value="{{ old('metodo_pago') }}" class="form-control" placeholder="Efectivo, QR..."></div>
                                <div class="col-12"><label class="form-label small">Nota</label><input aria-label="Nota" type="text" name="nota" maxlength="500" value="{{ old('nota') }}" class="form-control"></div>
                            </div>
                            <button class="btn btn-primary mt-3">Registrar movimiento</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header"><h5 class="mb-0">Cuentas y categorías</h5></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.finanzas.cuenta_store') }}" class="row g-2 mb-3">
                            @csrf
                            <div class="col-md-4"><input type="text" name="nombre" class="form-control form-control-sm" placeholder="Nueva cuenta" required></div>
                            <div class="col-md-3"><select name="tipo" class="form-select form-select-sm"><option value="efectivo">Efectivo</option><option value="banco">Banco</option><option value="paypal">PayPal</option><option value="otro">Otra</option></select></div>
                            <div class="col-md-3"><input type="number" step="0.01" name="saldo_inicial" aria-label="Saldo inicial" value="0" class="form-control form-control-sm" required></div>
                            <div class="col-md-2"><button class="btn btn-sm btn-outline-primary w-100">Crear</button></div>
                        </form>
                        <form method="POST" action="{{ route('admin.finanzas.categoria_store') }}" class="row g-2">
                            @csrf
                            <div class="col-md-4"><input type="text" name="nombre" class="form-control form-control-sm" placeholder="Nueva categoría" required></div>
                            <div class="col-md-3"><select name="tipo" class="form-select form-select-sm"><option value="egreso">Egreso</option><option value="ingreso">Ingreso</option></select></div>
                            <div class="col-md-3"><select name="grupo" class="form-select form-select-sm"><option value="gasto_operativo">Gasto operativo</option><option value="retiro">Retiro</option><option value="otro">Otro</option></select></div>
                            <div class="col-md-2"><button class="btn btn-sm btn-outline-primary w-100">Crear</button></div>
                        </form>
                        <p class="small text-muted mt-2 mb-0">"Gasto operativo" resta al beneficio; "Retiro" (lo que sacas para ti) no.</p>
                    </div>
                </div>
            </div>
        </div>
    @endcan

    <div class="card">
        <div class="card-header"><h4 class="mb-0">Historial de transacciones</h4></div>
        <div class="card-body table-responsive">
            <table class="table table-sm align-middle">
                <thead><tr><th>Fecha</th><th>Tipo</th><th>Categoría</th><th>Concepto</th><th>Cuenta</th><th class="text-end">Monto</th><th></th></tr></thead>
                <tbody>
                    @forelse ($movimientos as $m)
                        <tr class="{{ $m->estaAnulado() ? 'text-decoration-line-through text-muted' : '' }}">
                            <td>{{ $m->fecha->format('d/m/Y') }}</td>
                            <td><span class="badge {{ $m->tipo === 'ingreso' ? 'bg-success' : 'bg-danger' }}">{{ ucfirst($m->tipo) }}</span></td>
                            <td>{{ $m->categoria->nombre }}</td>
                            <td>
                                @if ($m->origen_tipo === 'orden')<a href="{{ route('admin.pedidos.show', $m->origen_id) }}">{{ $m->concepto }}</a>
                                @elseif ($m->origen_tipo === 'compra')<a href="{{ route('admin.compras.show', $m->origen_id) }}">{{ $m->concepto }}</a>
                                @else {{ $m->concepto }} @endif
                                @if ($m->nota)<small class="text-muted d-block">{{ $m->nota }}</small>@endif
                            </td>
                            <td>{{ $m->cuenta->nombre }}</td>
                            <td class="text-end {{ $m->tipo === 'ingreso' ? 'text-success' : 'text-danger' }}">{{ $m->tipo === 'ingreso' ? '+' : '-' }}{{ number_format($m->monto, 2) }}</td>
                            <td class="text-end">
                                @can('finanzas.gestionar')
                                    @if (! $m->esAutomatico() && ! $m->estaAnulado())
                                        <form method="POST" action="{{ route('admin.finanzas.anular', $m->id) }}" onsubmit="return confirm('¿Anular este movimiento? Queda en el historial pero deja de sumar.')">@csrf<button class="btn btn-sm btn-outline-danger">Anular</button></form>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty <tr><td colspan="7" class="text-center text-muted">Sin movimientos en este período.</td></tr> @endforelse
                </tbody>
            </table>
            {{ $movimientos->links('pagination::bootstrap-4') }}
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Solo muestra las categorías del tipo elegido (ingreso o egreso)
        const tipoMov = document.getElementById('tipoMov'), catMov = document.getElementById('catMov');
        if (tipoMov && catMov) {
            const filtrar = () => {
                let primera = null;
                [...catMov.options].forEach(o => { const ok = o.dataset.tipo === tipoMov.value; o.hidden = !ok; o.disabled = !ok; if (ok && !primera) primera = o; });
                if (catMov.selectedOptions[0] && catMov.selectedOptions[0].disabled && primera) catMov.value = primera.value;
            };
            tipoMov.addEventListener('change', filtrar); filtrar();
        }
    </script>
@endpush
