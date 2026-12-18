@extends('layouts.admin')

@section('content')
    @php $d = $ajuste->divisa ?? ''; @endphp
    <h1>Proveedores</h1>
    <hr>
    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h4 class="mb-0">Nuevo proveedor</h4></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.proveedores.store') }}">
                        @csrf
                        @foreach (['nombre' => 'Nombre', 'contacto' => 'Persona de contacto', 'telefono' => 'Teléfono', 'email' => 'Correo', 'direccion' => 'Dirección'] as $campo => $etiqueta)
                            <div class="mb-2">
                                <label class="form-label">{{ $etiqueta }}</label>
                                <input type="{{ $campo === 'email' ? 'email' : 'text' }}" name="{{ $campo }}" value="{{ old($campo) }}" class="form-control @error($campo) is-invalid @enderror" {{ $campo === 'nombre' ? 'required' : '' }}>
                                @error($campo)<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endforeach
                        <div class="mb-3"><label class="form-label">Notas</label><textarea name="notas" rows="2" class="form-control">{{ old('notas') }}</textarea></div>
                        <button class="btn btn-primary w-100">Guardar proveedor</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <form method="GET" class="input-group mb-3"><input type="text" name="buscar" value="{{ $buscar }}" class="form-control" placeholder="Buscar proveedor..."><button class="btn btn-primary">Buscar</button></form>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead><tr><th>Proveedor</th><th>Contacto</th><th class="text-center">Compras</th><th class="text-end">Total comprado</th><th></th></tr></thead>
                            <tbody>
                                @forelse ($proveedores as $p)
                                    <tr>
                                        <td><strong>{{ $p->nombre }}</strong> @unless ($p->activo)<span class="badge bg-secondary">Inactivo</span>@endunless</td>
                                        <td class="small">{{ $p->contacto }}<br>{{ $p->telefono }} {{ $p->email }}</td>
                                        <td class="text-center"><a href="{{ route('admin.compras.index', ['proveedor' => $p->id]) }}">{{ $p->compras_count }}</a></td>
                                        <td class="text-end">{{ $d }} {{ number_format((float) $p->total_comprado, 2) }}</td>
                                        <td class="text-end text-nowrap">
                                            <a href="{{ route('admin.proveedores.edit', $p->id) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                                            <form method="POST" action="{{ route('admin.proveedores.destroy', $p->id) }}" class="d-inline" onsubmit="return confirm('¿Eliminar este proveedor? Sus compras anteriores se conservan.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Eliminar</button></form>
                                        </td>
                                    </tr>
                                @empty <tr><td colspan="5" class="text-center text-muted">Todavía no hay proveedores.</td></tr> @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $proveedores->links('pagination::bootstrap-4') }}
                </div>
            </div>
        </div>
    </div>
@endsection
