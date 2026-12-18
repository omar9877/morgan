@extends('layouts.admin')

@section('content')
    <h1>{{ $empresa->nombre }}</h1>
    <p class="text-muted">{{ \App\Models\EmpresaEncomienda::TIPOS[$empresa->tipo] ?? $empresa->tipo }}</p>
    <hr>

    <div class="card">
        <div class="card-header"><h4>Datos de la empresa</h4></div>
        <div class="card-body">
            <form action="{{ route('admin.envios.empresas.update', $empresa->id) }}" method="POST">
                @csrf @method('PUT')
                @include('admin.envios._form_empresa', ['e' => $empresa])
                <div class="mt-4">
                    <button class="btn btn-primary"><i class="bi bi-check-circle"></i> Guardar datos</button>
                    <a href="{{ route('admin.envios.index', ['tab' => 'empresas']) }}" class="btn btn-secondary">Volver</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h4>Agregar precio por departamento</h4></div>
        <div class="card-body">
            <form action="{{ route('admin.envios.tarifas.store', $empresa->id) }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Departamento *</label>
                        <select name="departamento" class="form-select" required>
                            <option value="">Elegir...</option>
                            @foreach ($departamentos as $d)<option value="{{ $d }}" @selected(old('departamento') === $d)>{{ $d }}</option>@endforeach
                        </select>
                        @error('departamento')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Ciudad de destino</label>
                        <input type="text" name="ciudad_destino" class="form-control" maxlength="80" value="{{ old('ciudad_destino') }}" placeholder="Ej.: Santa Cruz de la Sierra">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Precio *</label>
                        <input type="number" name="precio" class="form-control" step="0.01" min="0" required value="{{ old('precio') }}">
                        @error('precio')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Detalle</label>
                        <input type="text" name="detalle" class="form-control" maxlength="120" value="{{ old('detalle') }}" placeholder="Hasta 5 kg">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Tiempo</label>
                        <input type="text" name="tiempo" class="form-control" maxlength="80" value="{{ old('tiempo') }}" placeholder="1 día">
                    </div>
                </div>
                <button class="btn btn-primary mt-3"><i class="bi bi-plus-circle"></i> Agregar precio</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h4>Precios registrados ({{ $empresa->tarifas->count() }})</h4></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle">
                    <thead><tr><th>Departamento</th><th>Ciudad destino</th><th>Precio</th><th>Detalle</th><th>Tiempo</th><th>Visible</th><th style="width:130px">Acciones</th></tr></thead>
                    <tbody>
                        @forelse ($empresa->tarifas as $t)
                            <tr>
                                <td>
                                    <select name="departamento" form="t{{ $t->id }}" class="form-select form-select-sm">
                                        @foreach ($departamentos as $d)<option value="{{ $d }}" @selected($t->departamento === $d)>{{ $d }}</option>@endforeach
                                    </select>
                                </td>
                                <td><input type="text" name="ciudad_destino" form="t{{ $t->id }}" class="form-control form-control-sm" maxlength="80" value="{{ $t->ciudad_destino }}"></td>
                                <td><input type="number" name="precio" form="t{{ $t->id }}" class="form-control form-control-sm" step="0.01" min="0" required value="{{ rtrim(rtrim(number_format($t->precio, 2, '.', ''), '0'), '.') }}" style="min-width:90px"></td>
                                <td><input type="text" name="detalle" form="t{{ $t->id }}" class="form-control form-control-sm" maxlength="120" value="{{ $t->detalle }}"></td>
                                <td><input type="text" name="tiempo" form="t{{ $t->id }}" class="form-control form-control-sm" maxlength="80" value="{{ $t->tiempo }}"></td>
                                <td class="text-center"><input type="checkbox" name="activo" value="1" form="t{{ $t->id }}" class="form-check-input" @checked($t->activo)></td>
                                <td>
                                    <form id="t{{ $t->id }}" action="{{ route('admin.envios.tarifas.update', $t->id) }}" method="POST" class="d-inline">
                                        @csrf @method('PUT')
                                        <button class="btn btn-success btn-sm" title="Guardar"><i class="bi bi-check-lg"></i></button>
                                    </form>
                                    <form action="{{ route('admin.envios.tarifas.destroy', $t->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar este precio?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm" title="Eliminar"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted">Esta empresa todavía no tiene precios.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
