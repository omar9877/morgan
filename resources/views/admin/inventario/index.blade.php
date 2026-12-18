@extends('layouts.admin')

@section('content')
    @php $d = $ajuste->divisa ?? ''; @endphp
    <h1>Inventario</h1>
    <hr>

    <div class="row">
        @foreach ([['Productos', $resumen['productos'], ''], ['Unidades en stock', $resumen['unidades'], ''], ['Valor del inventario', $d . ' ' . number_format($resumen['valor'], 2), 'a costo'], ['Agotados', $resumen['agotados'], 'text-danger'], ['Por reponer', $resumen['por_reponer'], 'text-warning']] as [$t, $v, $c])
            <div class="col-6 col-lg"><div class="card"><div class="card-body py-3"><h6 class="text-muted mb-1">{{ $t }}</h6><h4 class="mb-0 {{ $c }}">{{ $v }}</h4></div></div></div>
        @endforeach
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">Mayor rotación (90 días)</h5></div>
                <div class="card-body">
                    @forelse ($mayorRotacion as $p)
                        <div class="d-flex justify-content-between border-bottom py-1"><span>{{ $p->nombre }}</span><strong>{{ $p->vendidas_90d }} u.</strong></div>
                    @empty <p class="text-muted mb-0">Sin ventas todavía.</p> @endforelse
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">Menor rotación (con stock)</h5></div>
                <div class="card-body">
                    @forelse ($menorRotacion as $p)
                        <div class="d-flex justify-content-between border-bottom py-1"><span>{{ $p->nombre }}</span><span class="text-muted">{{ $p->vendidas_90d }} vendidas · {{ $p->stock }} en stock</span></div>
                    @empty <p class="text-muted mb-0">Sin productos con stock.</p> @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h4 class="mb-0">Existencias</h4>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.inventario.movimientos') }}" class="btn btn-outline-primary btn-sm">Historial de movimientos</a>
                @can('compras.gestionar')<a href="{{ route('admin.compras.create') }}" class="btn btn-primary btn-sm">Registrar compra</a>@endcan
            </div>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-4"><input type="text" name="buscar" value="{{ $buscar }}" class="form-control" placeholder="Nombre o código..."></div>
                <div class="col-md-3">
                    <select name="estado" class="form-select">
                        <option value="">Todos los estados</option>
                        <option value="agotado" @selected($estado === 'agotado')>Agotados</option>
                        <option value="bajo" @selected($estado === 'bajo')>Por reponer</option>
                        <option value="ok" @selected($estado === 'ok')>Stock suficiente</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="categoria" class="form-select">
                        <option value="">Todas las categorías</option>
                        @foreach ($categorias as $c)<option value="{{ $c->id }}" @selected((string) $categoriaId === (string) $c->id)>{{ $c->nombre }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Filtrar</button></div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr><th>Producto</th><th>Stock</th><th>Reposición</th><th>Cobertura</th><th>Vendidas 90 d</th><th>Popularidad</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($productos as $p)
                            <tr>
                                <td><strong>{{ $p->nombre }}</strong><br><small class="text-muted">{{ $p->codigo }} · {{ optional($p->categoria)->nombre }}</small></td>
                                <td>
                                    <span class="badge {{ ['agotado' => 'bg-danger', 'bajo' => 'bg-warning text-dark', 'ok' => 'bg-success'][$p->estado_stock] }}">{{ $p->stock }}</span>
                                    <small class="text-muted d-block">{{ ['agotado' => 'Agotado', 'bajo' => 'Reponer', 'ok' => 'Suficiente'][$p->estado_stock] }}</small>
                                </td>
                                <td><small>Mínimo {{ $p->stock_minimo }} · tarda {{ $p->dias_reposicion }} d<br>Avisar con {{ $p->punto_reorden }} u.</small></td>
                                <td>{{ $p->cobertura !== null ? $p->cobertura . ' días' : '—' }}<br><small class="text-muted">{{ rtrim(rtrim(number_format((float) $p->venta_diaria, 3, '.', ''), '0'), '.') ?: '0' }} u./día</small></td>
                                <td>{{ $p->vendidas_90d }}</td>
                                <td>@if ($p->estrellas)<span class="text-warning">{{ str_repeat('★', $p->estrellas) }}{{ str_repeat('☆', 5 - $p->estrellas) }}</span>@else<span class="badge bg-info text-dark">Nuevo</span>@endif</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('admin.inventario.historial', $p->id) }}" class="btn btn-sm btn-outline-secondary" title="Historial"><i class="bi bi-clock-history"></i></a>
                                    @can('inventario.gestionar')
                                        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#gestion-{{ $p->id }}">Gestionar</button>
                                    @endcan
                                </td>
                            </tr>
                            @can('inventario.gestionar')
                                <tr class="collapse" id="gestion-{{ $p->id }}">
                                    <td colspan="7" class="bg-light">
                                        <div class="row g-3 p-2">
                                            <div class="col-lg-4">
                                                <form method="POST" action="{{ route('admin.inventario.ajustar', $p->id) }}" class="border rounded p-2 bg-white">
                                                    @csrf
                                                    <h6>Ajustar stock (conteo físico)</h6>
                                                    <input type="number" min="0" name="stock" value="{{ $p->stock }}" class="form-control form-control-sm mb-2" required>
                                                    <input type="text" name="motivo" maxlength="255" class="form-control form-control-sm mb-2" placeholder="Motivo del ajuste" required>
                                                    <button class="btn btn-sm btn-primary">Guardar ajuste</button>
                                                </form>
                                            </div>
                                            <div class="col-lg-4">
                                                <form method="POST" action="{{ route('admin.inventario.merma', $p->id) }}" class="border rounded p-2 bg-white" onsubmit="return confirm('Se descontarán las unidades y se registrará la pérdida. ¿Continuar?')">
                                                    @csrf
                                                    <h6>Registrar merma (dañado / perdido)</h6>
                                                    <input type="number" min="1" max="{{ $p->stock }}" name="unidades" class="form-control form-control-sm mb-2" placeholder="Unidades" required>
                                                    <input type="text" name="motivo" maxlength="255" class="form-control form-control-sm mb-2" placeholder="Motivo" required>
                                                    <button class="btn btn-sm btn-danger" @disabled($p->stock <= 0)>Registrar pérdida</button>
                                                </form>
                                            </div>
                                            <div class="col-lg-4">
                                                <form method="POST" action="{{ route('admin.inventario.reposicion', $p->id) }}" class="border rounded p-2 bg-white">
                                                    @csrf @method('PUT')
                                                    <h6>Parámetros de reposición</h6>
                                                    <label class="small text-muted">Stock mínimo (piso)</label>
                                                    <input type="number" min="0" name="stock_minimo" value="{{ $p->stock_minimo }}" class="form-control form-control-sm mb-2" required>
                                                    <label class="small text-muted">Días que tarda reponerlo</label>
                                                    <input type="number" min="1" name="dias_reposicion" value="{{ $p->dias_reposicion }}" class="form-control form-control-sm mb-2" required>
                                                    <button class="btn btn-sm btn-outline-primary">Guardar</button>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endcan
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">No hay productos con esos filtros.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($productos->hasPages())
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <div class="text-muted">Mostrando {{ $productos->firstItem() }} a {{ $productos->lastItem() }} de {{ $productos->total() }}</div>
                    <div>{{ $productos->links('pagination::bootstrap-4') }}</div>
                </div>
            @endif

            <p class="small text-muted mt-3 mb-0">
                El aviso de reposición usa el mayor entre el stock mínimo y lo que se vende en (días de reposición + 3) días:
                los productos que más se venden avisan antes.
            </p>
        </div>
    </div>
@endsection
