@extends('layouts.admin')

@section('content')
    @php $d = $ajuste->divisa ?? ''; @endphp
    <h1>Compra #{{ $compra->id }}</h1>
    <p class="text-muted">{{ $compra->fecha->format('d/m/Y') }} · {{ $compra->proveedor->nombre }} · Pagada desde {{ $compra->cuenta->nombre }} · Registró {{ optional($compra->usuario)->name }}@if ($compra->referencia) · Ref. {{ $compra->referencia }}@endif @if ($compra->periodo) · Período: <a href="{{ route('admin.periodos.show', $compra->periodo->id) }}">{{ $compra->periodo->nombre }}</a>@endif</p>
    <hr>
    <div class="card"><div class="card-body table-responsive">
        <table class="table">
            <thead><tr><th>Producto</th><th class="text-end">Cantidad</th><th class="text-end">Costo unitario</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody>
                @foreach ($compra->detalles as $x)
                    <tr><td>{{ optional($x->producto)->nombre }}</td><td class="text-end">{{ $x->cantidad }}</td><td class="text-end">{{ number_format($x->costo_unitario, 2) }}</td><td class="text-end">{{ number_format($x->cantidad * $x->costo_unitario, 2) }}</td></tr>
                @endforeach
            </tbody>
            <tfoot><tr><th colspan="3" class="text-end">Total</th><th class="text-end">{{ $d }} {{ number_format($compra->total, 2) }}</th></tr></tfoot>
        </table>
        @if ($compra->notas)<p class="text-muted">{{ $compra->notas }}</p>@endif
        <a href="{{ route('admin.compras.index') }}" class="btn btn-outline-secondary">Volver</a>
    </div></div>
@endsection
