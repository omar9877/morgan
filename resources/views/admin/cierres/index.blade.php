@extends('layouts.admin')

@section('content')
    <h1>Cierre de caja</h1>
    <p class="text-muted">Cuenta el dinero real de cada cuenta y compáralo con el saldo del sistema. La diferencia queda registrada.</p>
    <hr>

    @php $d = $ajuste->divisa; $monto = fn ($n) => number_format((float) $n, 2, '.', ','); @endphp

    <div class="row g-3 mb-3">
        @foreach ($cuentas as $c)
            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between"><h5 class="mb-1">{{ $c->nombre }}</h5><span class="badge bg-light text-dark">{{ $c->tipo }}</span></div>
                        <div class="text-muted small">Saldo según el sistema</div>
                        <div class="fs-4 fw-bold mb-2">{{ $d }} {{ $monto($c->saldo_actual) }}</div>
                        @if ($c->ultimo_cierre)
                            <div class="small text-muted">Último cierre: {{ $c->ultimo_cierre->fecha->format('d/m/Y') }}
                                @if (abs((float) $c->ultimo_cierre->diferencia) < 0.01) · <span class="text-success">cuadró</span>
                                @else · <span class="text-danger">diferencia {{ $monto($c->ultimo_cierre->diferencia) }}</span>@endif</div>
                        @else
                            <div class="small text-muted">Sin cierres todavía.</div>
                        @endif
                    </div>
                    @can('finanzas.gestionar')
                        <div class="card-footer">
                            <form method="POST" action="{{ route('admin.cierres.store') }}" class="row g-2">@csrf
                                <input type="hidden" name="cuenta_id" value="{{ $c->id }}">
                                <input type="hidden" name="fecha" value="{{ now()->toDateString() }}">
                                <div class="col-12"><input type="number" step="0.01" min="0" name="saldo_contado" class="form-control form-control-sm" placeholder="Dinero contado ({{ $d }})" required></div>
                                <div class="col-12"><input type="text" name="observacion" maxlength="500" class="form-control form-control-sm" placeholder="Observación (opcional)"></div>
                                <div class="col-12"><button class="btn btn-sm btn-primary w-100">Registrar cierre de hoy</button></div>
                            </form>
                        </div>
                    @endcan
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Historial de cierres</h5></div>
        <div class="table-responsive"><table class="table table-sm table-striped mb-0">
            <thead><tr><th>Fecha</th><th>Cuenta</th><th class="text-end">Sistema</th><th class="text-end">Contado</th><th class="text-end">Diferencia</th><th>Observación</th><th>Registró</th></tr></thead>
            <tbody>
                @forelse ($cierres as $c)
                    <tr>
                        <td>{{ $c->fecha->format('d/m/Y') }}</td><td>{{ $c->cuenta->nombre }}</td>
                        <td class="text-end">{{ $monto($c->saldo_sistema) }}</td><td class="text-end">{{ $monto($c->saldo_contado) }}</td>
                        <td class="text-end {{ abs((float) $c->diferencia) < 0.01 ? 'text-success' : 'text-danger fw-bold' }}">{{ $monto($c->diferencia) }}</td>
                        <td>{{ $c->observacion }}</td><td>{{ $c->usuario->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-3">Aún no hay cierres registrados.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <div class="card-body">{{ $cierres->links('pagination::bootstrap-5') }}</div>
    </div>
@endsection
