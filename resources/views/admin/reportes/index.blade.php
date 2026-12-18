@extends('layouts.admin')

@section('content')
    <h1>Reportes</h1>
    <p class="text-muted">Descarga en Excel (.xlsx) o abre la versión para imprimir y guardar como PDF.</p>
    <hr>
    <div class="row">
        @foreach ($tipos as $clave => $titulo)
            <div class="col-lg-4 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5>{{ $titulo }}</h5>
                        <form method="GET" target="_blank" action="{{ route('admin.reportes.generar', $clave) }}">
                            @if ($clave !== 'inventario')
                                <div class="row g-2 mb-2">
                                    <div class="col-6"><input type="date" name="desde" class="form-control form-control-sm" value="{{ now()->startOfMonth()->toDateString() }}"></div>
                                    <div class="col-6"><input type="date" name="hasta" class="form-control form-control-sm" value="{{ now()->toDateString() }}"></div>
                                </div>
                            @else
                                <p class="small text-muted">Estado actual del inventario.</p>
                            @endif
                            <button type="submit" name="formato" value="xlsx" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel"></i> Excel</button>
                            <button type="submit" name="formato" value="imprimir" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer"></i> Imprimir / PDF</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
