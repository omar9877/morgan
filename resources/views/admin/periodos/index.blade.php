@extends('layouts.admin')

@section('content')
    @php $d = $ajuste->divisa ?? ''; @endphp
    <div class="d-flex justify-content-between align-items-center">
        <h1>Gastos por período</h1>
        <a href="{{ route('admin.periodos.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo período</a>
    </div>
    <p class="text-muted">
        Cada período (unos 30 días) agrupa las compras de esas fechas con sus gastos de viaje y fijos. Los gastos se reparten entre los
        productos comprados en proporción a su valor, y de ahí sale el costo real de cada producto. Las compras se registran en
        <a href="{{ route('admin.compras.index') }}">Compras</a> y entran solas al período de su fecha.
    </p>
    <hr>
    <div class="card"><div class="card-body">
        <div class="table-responsive"><table class="table align-middle">
            <thead><tr><th>Período</th><th>Fechas</th><th>Estado</th><th class="text-center">Compras</th><th class="text-end">Total compra</th><th class="text-end">Gastos viaje</th><th class="text-end">Gastos fijos</th><th class="text-end">Gastos / compra</th><th></th></tr></thead>
            <tbody>
                @forelse ($periodos as $p)
                    <tr>
                        <td><a href="{{ route('admin.periodos.show', $p->id) }}">{{ $p->nombre }}</a></td>
                        <td>{{ $p->fecha_inicio->format('d/m/Y') }} – {{ $p->fecha_fin->format('d/m/Y') }}</td>
                        <td>@if ($p->estaCerrado())<span class="badge bg-secondary">Cerrado</span>@else<span class="badge bg-success">Abierto</span>@endif</td>
                        <td class="text-center">{{ $p->compras_count }}</td>
                        <td class="text-end">{{ $d }} {{ number_format($p->total_compra, 2) }}</td>
                        <td class="text-end">{{ number_format($p->gastos_viaje, 2) }}</td>
                        <td class="text-end">{{ number_format($p->gastos_fijos, 2) }}</td>
                        <td class="text-end">{{ number_format($p->factorTotal() * 100, 2) }}%</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.periodos.show', $p->id) }}" class="btn btn-sm btn-outline-primary">Ver</a>
                            @if (! $p->estaCerrado() && $p->compras_count === 0)
                                <form action="{{ route('admin.periodos.destroy', $p->id) }}" method="POST" class="d-inline form-eliminar">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Eliminar"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted">Todavía no hay períodos. Se crean solos al registrar una compra, o puedes crear uno aquí.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        {{ $periodos->links('pagination::bootstrap-4') }}
    </div></div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('.form-eliminar').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                Swal.fire({ title: '¿Eliminar este período?', icon: 'question', showDenyButton: true, confirmButtonText: 'Eliminar', denyButtonText: 'Cancelar' })
                    .then(function (r) { if (r.isConfirmed) { form.submit(); } });
            });
        });
    </script>
@endpush
