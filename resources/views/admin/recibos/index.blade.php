@extends('layouts.admin')

@section('content')
    <h1>Recibos</h1>
    <p class="text-muted">Recibos comerciales de las ventas pagadas (no son facturas fiscales). Se emiten solos cuando se confirma el pago.</p>
    <hr>

    @if (! $pdfDisponible)
        <div class="alert alert-warning">Falta instalar la librería de PDF: ejecuta <code>composer require dompdf/dompdf</code>. Mientras tanto los recibos se pueden ver e imprimir (Guardar como PDF desde el navegador).</div>
    @endif
    <div class="row mb-3">
        <div class="col-md-6"><span class="badge {{ $correoListo ? 'bg-success' : 'bg-secondary' }}">Correo: {{ $correoListo ? 'configurado' : 'sin configurar' }}</span>
            <span class="badge {{ $whatsappListo ? 'bg-success' : 'bg-secondary' }}">WhatsApp: {{ $whatsappListo ? 'configurado' : 'sin configurar' }}</span></div>
    </div>
    @include('recibos._selector_formato')

    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.recibos.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4"><label class="form-label">Buscar</label>
                    <input type="text" name="buscar" class="form-control" placeholder="Recibo, pedido, cliente, correo o referencia" value="{{ $buscar }}"></div>
                <div class="col-md-2"><label class="form-label">Desde</label><input type="date" name="desde" class="form-control" value="{{ request('desde') }}"></div>
                <div class="col-md-2"><label class="form-label">Hasta</label><input type="date" name="hasta" class="form-control" value="{{ request('hasta') }}"></div>
                <div class="col-md-2"><label class="form-label">Envío</label>
                    <select name="envio" class="form-select">
                        <option value="">Todos</option>
                        <option value="fallido" @selected($canalEstado === 'fallido')>Con envíos fallidos</option>
                        <option value="no_configurado" @selected($canalEstado === 'no_configurado')>Canal sin configurar</option>
                    </select></div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-search"></i> Buscar</button>
                    <a href="{{ route('admin.recibos.index') }}" class="btn btn-outline-secondary">Limpiar</a>
                </div>
            </form>

            <div class="table-responsive mt-3">
                <table class="table table-bordered table-hover table-striped table-sm align-middle">
                    <thead><tr><th>Recibo</th><th>Pedido</th><th>Fecha</th><th>Cliente</th><th>Método</th><th class="text-end">Importe</th><th>Correo</th><th>WhatsApp</th><th style="min-width:210px">Acciones</th></tr></thead>
                    <tbody>
                        @forelse ($recibos as $recibo)
                            @php
                                $correo = $recibo->ultimoEnvio('correo');
                                $wa = $recibo->ultimoEnvio('whatsapp');
                            @endphp
                            <tr>
                                <td><strong>{{ $recibo->numero }}</strong></td>
                                <td><a href="{{ route('admin.pedidos.show', $recibo->orden_id) }}">#{{ $recibo->orden_id }}</a></td>
                                <td>{{ $recibo->emitido_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $recibo->datos['cliente']['nombre'] ?? '—' }}</td>
                                <td>{{ $recibo->metodo_pago }}</td>
                                <td class="text-end">{{ $recibo->divisa }} {{ number_format((float) $recibo->total, 2, '.', '') }}</td>
                                @foreach ([$correo, $wa] as $envio)
                                    <td>
                                        @if ($envio)
                                            <span class="badge {{ $envio->clase() }}" @if ($envio->error) title="{{ $envio->error }}" @endif>{{ $envio->etiqueta() }}</span>
                                            @if ($envio->intentos > 1)<small class="text-muted">· {{ $envio->intentos }} intentos</small>@endif
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td>
                                    <a href="{{ route('admin.recibos.ver', $recibo->id) }}" target="_blank" class="js-formato btn btn-sm btn-outline-primary" title="Ver"><i class="bi bi-eye"></i></a>
                                    <a href="{{ route('admin.recibos.imprimir', $recibo->id) }}" target="_blank" class="js-formato btn btn-sm btn-outline-secondary" title="Imprimir"><i class="bi bi-printer"></i></a>
                                    <a href="{{ route('admin.recibos.pdf', $recibo->id) }}" class="js-formato btn btn-sm btn-outline-danger" title="PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                                    @can('recibos.gestionar')
                                        @if ($recibo->usuario_id)
                                            <form method="POST" action="{{ route('admin.recibos.reenviar', $recibo->id) }}" class="d-inline">@csrf
                                                <input type="hidden" name="canal" value="correo"><button class="btn btn-sm btn-outline-dark" title="Reenviar por correo"><i class="bi bi-envelope"></i></button></form>
                                            <form method="POST" action="{{ route('admin.recibos.reenviar', $recibo->id) }}" class="d-inline" @if (! $whatsappListo) target="_blank" @endif>@csrf
                                                <input type="hidden" name="canal" value="whatsapp"><button class="btn btn-sm btn-outline-success" title="Enviar por WhatsApp"><i class="bi bi-whatsapp"></i></button></form>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">No hay recibos con esos filtros.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $recibos->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection
