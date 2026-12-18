@extends('layouts.admin')

@section('content')
    @php $d = $ajuste->divisa ?? ''; @endphp
    <h1>Devolución del pedido #{{ $orden->id }}</h1>
    <p class="text-muted">Cliente: {{ $orden->usuario->name }} · Pagado con {{ $orden->metodo_pago }} · Total {{ $d }} {{ number_format($orden->totalBase(), 2) }}</p>
    <hr>

    <form method="POST" action="{{ route('admin.devoluciones.store', $orden->id) }}">
        @csrf
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">Productos a devolver</h4></div>
                    <div class="card-body table-responsive">
                        <table class="table align-middle">
                            <thead><tr><th>Producto</th><th class="text-end">Precio</th><th class="text-end">Se puede devolver</th><th style="width:110px">Cantidad</th><th>¿Vuelve al inventario?</th></tr></thead>
                            <tbody>
                                @foreach ($orden->detalles as $detalle)
                                    @php $max = $pendientes[$detalle->id] ?? 0; @endphp
                                    <tr>
                                        <td>{{ optional($detalle->producto)->nombre ?? 'Producto eliminado' }}</td>
                                        <td class="text-end">{{ number_format($detalle->precio, 2) }}</td>
                                        <td class="text-end">{{ $max }}</td>
                                        <td><input type="number" class="form-control item-cant" data-precio="{{ $detalle->precio }}" name="items[{{ $detalle->id }}][cantidad]" min="0" max="{{ $max }}" value="0" @disabled($max === 0)></td>
                                        <td>
                                            <select name="items[{{ $detalle->id }}][vuelve]" class="form-select" @disabled($max === 0)>
                                                <option value="1">Sí, en buen estado</option>
                                                <option value="0">No, está dañado (pérdida)</option>
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h4 class="mb-0">Reembolso</h4></div>
                    <div class="card-body">
                        <div class="mb-3"><label class="form-label">Motivo</label><input type="text" name="motivo" class="form-control" maxlength="255" value="{{ old('motivo') }}" required></div>
                        <div class="mb-3"><label class="form-label">Fecha</label><input type="date" name="fecha" class="form-control" value="{{ old('fecha', now()->toDateString()) }}" required></div>
                        <div class="mb-3">
                            <label class="form-label">Monto a reembolsar ({{ $d }})</label>
                            <input type="number" step="0.01" min="0" name="monto_reembolsado" id="reembolso" class="form-control" value="{{ old('monto_reembolsado') }}">
                            <small class="text-muted">Vacío = valor de lo devuelto. Pon 0 si no hay reembolso (cambio).</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Sale de la cuenta</label>
                            <select name="cuenta_id" class="form-select">
                                @foreach ($cuentas as $c)<option value="{{ $c->id }}" @selected((int) old('cuenta_id', $cuentaSugerida) === $c->id)>{{ $c->nombre }}</option>@endforeach
                            </select>
                            @if (in_array($orden->metodo_pago, ['PayPal', 'Tarjeta'], true))<small class="text-muted">El reembolso de PayPal se hace desde tu cuenta de PayPal; aquí solo queda registrado.</small>@endif
                        </div>
                        <div class="mb-3"><label class="form-label">Notas</label><textarea name="notas" class="form-control" rows="2" maxlength="500">{{ old('notas') }}</textarea></div>
                        <p class="mb-3">Valor de lo devuelto: <strong>{{ $d }} <span id="valorDevuelto">0.00</span></strong></p>
                        <button class="btn btn-danger w-100">Registrar devolución</button>
                        <a href="{{ route('admin.pedidos.show', $orden->id) }}" class="btn btn-outline-secondary w-100 mt-2">Cancelar</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        const calcular = () => {
            let t = 0;
            document.querySelectorAll('.item-cant').forEach(i => t += (parseFloat(i.value) || 0) * parseFloat(i.dataset.precio));
            document.getElementById('valorDevuelto').textContent = t.toFixed(2);
        };
        document.querySelectorAll('.item-cant').forEach(i => i.addEventListener('input', calcular));
    </script>
@endpush
