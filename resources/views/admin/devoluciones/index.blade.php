@extends('layouts.admin')

@section('content')
    @php $d = $ajuste->divisa ?? ''; @endphp
    <h1>Devoluciones</h1>
    <hr>
    <div class="card"><div class="card-body table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Fecha</th><th>Pedido</th><th>Productos</th><th>Motivo</th><th class="text-end">Reembolsado</th><th>Registró</th></tr></thead>
            <tbody>
                @forelse ($devoluciones as $dev)
                    <tr>
                        <td>{{ $dev->fecha->format('d/m/Y') }}</td>
                        <td><a href="{{ route('admin.pedidos.show', $dev->orden_id) }}">#{{ $dev->orden_id }}</a></td>
                        <td class="small">@foreach ($dev->detalles as $x){{ $x->cantidad }} × {{ optional($x->producto)->nombre }} {!! $x->vuelve_al_inventario ? '' : '<span class="badge bg-danger">dañado</span>' !!}<br>@endforeach</td>
                        <td>{{ $dev->motivo }}</td>
                        <td class="text-end">{{ $d }} {{ number_format($dev->monto_reembolsado, 2) }}</td>
                        <td class="small">{{ optional($dev->usuario)->name }}</td>
                    </tr>
                @empty <tr><td colspan="6" class="text-center text-muted">Todavía no hay devoluciones.</td></tr> @endforelse
            </tbody>
        </table>
        {{ $devoluciones->links('pagination::bootstrap-4') }}
    </div></div>
@endsection
