@extends('layouts.admin')

@section('content')
    @php
        $d = $defectos;
        $divisa = $ajuste->divisa ?? '';
        $val = fn ($campo) => old($campo, $d[$campo] ?? '');
    @endphp

    @include('admin.simulacion._banner')

    <h1>Simulación del negocio</h1>
    <p class="text-muted">
        Prueba «qué pasaría» sin arriesgar el negocio: el simulador toma tus productos reales (precio, costo, stock, estrellas, ritmo de venta),
        genera <strong>ventas, compras y atención ficticias</strong> día por día y te muestra los resultados posibles de cada política de reposición.
    </p>
    <hr>

    @error('simulacion')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">Nueva simulación</h5></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.simulacion.store') }}" id="formSimulacion">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nombre (opcional)</label>
                                <input type="text" name="nombre" value="{{ old('nombre') }}" maxlength="120" class="form-control" placeholder="Ej.: Campaña de diciembre">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Política que quieres ver día por día</label>
                                <select name="politica" class="form-select">
                                    @foreach ($politicas as $clave => $texto)
                                        <option value="{{ $clave }}" @selected($val('politica') === $clave)>{{ $texto }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">Las tres políticas se comparan siempre con los mismos datos.</div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Días a simular</label>
                                <input type="number" name="dias" value="{{ $val('dias') }}" min="30" max="365" class="form-control">
                                @error('dias')<div class="text-danger small">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Réplicas</label>
                                <input type="number" name="replicas" value="{{ $val('replicas') }}" min="20" max="500" class="form-control">
                                <div class="form-text">Más réplicas = resultados más estables.</div>
                                @error('replicas')<div class="text-danger small">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Productos</label>
                                <input type="number" name="max_productos" value="{{ $val('max_productos') }}" min="1" max="30" class="form-control">
                                <div class="form-text">Los de mayor rotación.</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Semilla</label>
                                <input type="number" name="semilla" value="{{ $val('semilla') }}" min="1" max="999999" class="form-control">
                                <div class="form-text">Misma semilla = mismo resultado.</div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Stock con el que empiezan los productos</label>
                                <select name="stock_inicial" class="form-select">
                                    <option value="real" @selected($val('stock_inicial') === 'real')>El stock real de hoy</option>
                                    <option value="cobertura" @selected($val('stock_inicial') === 'cobertura')>Ficticio: 14 días de venta de cada producto</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Transmisiones por semana</label>
                                <input type="number" step="0.5" name="vivos_semana" value="{{ $val('vivos_semana') }}" min="0.5" max="7" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Días de seguridad</label>
                                <input type="number" name="dias_seg" value="{{ $val('dias_seg') }}" min="0" max="14" class="form-control">
                            </div>
                        </div>

                        <a class="d-inline-block mt-3" data-bs-toggle="collapse" href="#escenarios"><i class="bi bi-sliders"></i> Escenarios «¿y si…?»</a>
                        <div class="collapse show" id="escenarios">
                            <div class="row g-3 mt-0">
                                <div class="col-md-4">
                                    <label class="form-label">Multiplicar la demanda por</label>
                                    <input type="number" step="0.1" name="escala_demanda" value="{{ $val('escala_demanda') }}" min="0.2" max="5" class="form-control">
                                    <div class="form-text">1,5 = se vende 50 % más (una campaña que funciona).</div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Multiplicar el tiempo de reposición por</label>
                                    <input type="number" step="0.1" name="escala_reposicion" value="{{ $val('escala_reposicion') }}" min="0.5" max="3" class="form-control">
                                    <div class="form-text">1,5 = el proveedor tarda 50 % más.</div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Días de venta por compra</label>
                                    <input type="number" name="cobertura" value="{{ $val('cobertura') }}" min="3" max="60" class="form-control">
                                </div>
                            </div>
                        </div>

                        <a class="d-inline-block mt-3" data-bs-toggle="collapse" href="#avanzado"><i class="bi bi-gear"></i> Atención después del vivo y riesgo de la inversión</a>
                        <div class="collapse" id="avanzado">
                            <div class="row g-3 mt-0">
                                <div class="col-12"><h6 class="mb-0 mt-2">Atención tras una transmisión</h6></div>
                                <div class="col-md-3"><label class="form-label">Pedidos en la 1.ª hora</label><input type="number" step="0.5" name="pedidos_pico" value="{{ $val('pedidos_pico') }}" min="2" max="100" class="form-control"><div class="form-text">Luego baja a la mitad cada hora.</div></div>
                                <div class="col-md-3"><label class="form-label">Min. por pedido (manual)</label><input type="number" step="0.5" name="servicio_manual" value="{{ $val('servicio_manual') }}" min="0.5" max="30" class="form-control"></div>
                                <div class="col-md-3"><label class="form-label">Min. por pedido (con sistema)</label><input type="number" step="0.5" name="servicio_sistema" value="{{ $val('servicio_sistema') }}" min="0.5" max="30" class="form-control"></div>
                                <div class="col-md-3"><label class="form-label">Réplicas de la cola</label><input type="number" name="replicas_cola" value="{{ $val('replicas_cola') }}" min="100" max="3000" class="form-control"></div>

                                <div class="col-12"><h6 class="mb-0 mt-3">Riesgo de recuperar la inversión (mínimo · más probable · máximo)</h6></div>
                                <div class="col-md-6">
                                    <label class="form-label">Inversión</label>
                                    <div class="input-group">
                                        <input type="number" step="any" name="inv_min" value="{{ $val('inv_min') }}" class="form-control" placeholder="mín.">
                                        <input type="number" step="any" name="inv_moda" value="{{ $val('inv_moda') }}" class="form-control" placeholder="probable">
                                        <input type="number" step="any" name="inv_max" value="{{ $val('inv_max') }}" class="form-control" placeholder="máx.">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Beneficio mensual</label>
                                    <div class="input-group">
                                        <input type="number" step="any" name="ben_min" value="{{ $val('ben_min') }}" class="form-control" placeholder="mín.">
                                        <input type="number" step="any" name="ben_moda" value="{{ $val('ben_moda') }}" class="form-control" placeholder="probable">
                                        <input type="number" step="any" name="ben_max" value="{{ $val('ben_max') }}" class="form-control" placeholder="máx.">
                                    </div>
                                </div>
                                <div class="col-12 form-text">Usa la misma moneda para inversión y beneficio (los valores de ejemplo vienen del informe y están en USD). @error('inv_moda') <span class="text-danger">{{ $message }}</span>@enderror @error('ben_moda') <span class="text-danger">{{ $message }}</span>@enderror</div>
                            </div>
                        </div>

                        <div class="mt-4 d-flex align-items-center gap-3">
                            <button type="submit" class="btn btn-primary" id="btnSimular"><i class="bi bi-play-fill"></i> Ejecutar simulación</button>
                            <span class="text-muted small" id="estadoSim"></span>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h6 class="text-muted mb-2">Datos de partida (reales, solo lectura)</h6>
                    <p class="mb-1"><strong>{{ $productosDisponibles }}</strong> productos con precio de venta.</p>
                    <p class="mb-2"><strong>{{ $productosConVentas }}</strong> ya tienen ventas reales; para el resto se supone una demanda según sus estrellas.</p>
                    @if ($productosDisponibles === 0)
                        <div class="alert alert-info small mb-0">Aún no hay productos para simular.</div>
                    @elseif ($productosConVentas === 0)
                        <div class="alert alert-info small mb-0">Todavía no hay ventas reales: los resultados son solo orientativos hasta que el sistema acumule historial.</div>
                    @endif
                </div>
            </div>

            <div class="card border-danger">
                <div class="card-body">
                    <h6 class="text-danger"><i class="bi bi-arrow-counterclockwise"></i> Deshacer toda la simulación</h6>
                    <p class="small text-muted mb-3">Borra todas las simulaciones guardadas y sus ventas, compras y días ficticios. <strong>Tus ventas, pedidos, inventario y finanzas reales no se tocan.</strong></p>
                    <button type="button" class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#modalDeshacer" @disabled($corridas->isEmpty())>
                        Deshacer toda la simulación
                    </button>
                    @if ($corridas->isEmpty())<div class="form-text">No hay nada que deshacer.</div>@endif
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between"><h5 class="mb-0">Simulaciones guardadas</h5><span class="text-muted small">{{ $corridas->count() }} de {{ $maxCorridas }}</span></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Nombre</th><th>Creada</th><th>Política vista</th><th class="text-end">Días</th><th class="text-end">Cumplimiento</th><th class="text-end">Contribución neta</th><th></th></tr></thead>
                <tbody>
                @forelse ($corridas as $c)
                    @php $r = $c->resultados['politicas'][$c->politica] ?? null; @endphp
                    <tr>
                        <td><a href="{{ route('admin.simulacion.show', $c->id) }}">{{ $c->nombre }}</a> <span class="badge bg-warning text-dark">ficticia</span></td>
                        <td class="small text-muted">{{ $c->created_at->format('d/m/Y H:i') }}</td>
                        <td class="small">{{ $politicas[$c->politica] ?? $c->politica }}</td>
                        <td class="text-end">{{ $c->dias }}</td>
                        <td class="text-end">{{ $r ? number_format($r['cumpl']['media'], 1) . ' %' : '–' }}</td>
                        <td class="text-end">{{ $r ? $divisa . ' ' . number_format($r['neto']['media'], 0) : '–' }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.simulacion.show', $c->id) }}" class="btn btn-sm btn-outline-primary">Ver</a>
                            <form method="POST" action="{{ route('admin.simulacion.destroy', $c->id) }}" class="d-inline" onsubmit="return confirm('¿Eliminar esta simulación y sus datos ficticios?');">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-secondary">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Todavía no hay simulaciones. Ejecuta la primera con el formulario de arriba.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Confirmación para deshacer todo --}}
    <div class="modal fade" id="modalDeshacer" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('admin.simulacion.deshacer') }}" class="modal-content">
                @csrf
                <div class="modal-header"><h5 class="modal-title text-danger">Deshacer toda la simulación</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
                <div class="modal-body">
                    <p>Se eliminarán <strong>{{ $corridas->count() }}</strong> simulación(es) con todas sus ventas, compras y días ficticios. No se puede recuperar.</p>
                    <p class="small text-muted">Tus ventas, pedidos, inventario y finanzas reales no se modifican.</p>
                    <label class="form-label">Escribe <strong>DESHACER</strong> para confirmar</label>
                    <input type="text" name="confirmar" class="form-control @error('confirmar') is-invalid @enderror" autocomplete="off" required>
                    @error('confirmar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-danger">Deshacer todo</button></div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('formSimulacion').addEventListener('submit', function () {
            const b = document.getElementById('btnSimular');
            b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Simulando…';
            document.getElementById('estadoSim').textContent = 'Puede tardar unos segundos.';
        });
        @if ($errors->has('confirmar'))
            if (window.bootstrap) new bootstrap.Modal(document.getElementById('modalDeshacer')).show();
        @endif
    </script>
@endpush
