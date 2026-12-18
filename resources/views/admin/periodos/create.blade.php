@extends('layouts.admin')

@section('content')
    <h1>Nuevo período</h1>
    <p class="text-muted">Normalmente no hace falta: al registrar una compra se abre solo un período de 30 días con su fecha. Úsalo si quieres cargar los gastos antes de comprar o fijar las fechas tú.</p>
    <hr>
    <div class="row"><div class="col-lg-6"><div class="card"><div class="card-body">
        <form action="{{ route('admin.periodos.store') }}" method="POST">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="nombre">Nombre</label>
                <input type="text" name="nombre" id="nombre" class="form-control @error('nombre') is-invalid @enderror" maxlength="100"
                    value="{{ old('nombre', 'Período ' . \Carbon\Carbon::parse($inicio)->format('d/m/Y')) }}" required>
                @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="fecha_inicio">Desde</label>
                    <input type="date" name="fecha_inicio" id="fecha_inicio" class="form-control @error('fecha_inicio') is-invalid @enderror" value="{{ old('fecha_inicio', $inicio) }}" required>
                    @error('fecha_inicio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="fecha_fin">Hasta</label>
                    <input type="date" name="fecha_fin" id="fecha_fin" class="form-control @error('fecha_fin') is-invalid @enderror" value="{{ old('fecha_fin', $fin) }}" required>
                    @error('fecha_fin')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <small class="text-muted d-block mb-3">Los períodos no pueden cruzarse entre sí.</small>
            <a href="{{ route('admin.periodos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            <button class="btn btn-primary">Crear período</button>
        </form>
    </div></div></div></div>
@endsection
