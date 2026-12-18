@extends('layouts.admin')

@section('content')
    <h1>Editar proveedor</h1>
    <hr>
    <div class="card" style="max-width:640px">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.proveedores.update', $proveedor->id) }}">
                @csrf @method('PUT')
                @foreach (['nombre' => 'Nombre', 'contacto' => 'Persona de contacto', 'telefono' => 'Teléfono', 'email' => 'Correo', 'direccion' => 'Dirección'] as $campo => $etiqueta)
                    <div class="mb-2">
                        <label class="form-label">{{ $etiqueta }}</label>
                        <input type="{{ $campo === 'email' ? 'email' : 'text' }}" name="{{ $campo }}" value="{{ old($campo, $proveedor->$campo) }}" class="form-control @error($campo) is-invalid @enderror" {{ $campo === 'nombre' ? 'required' : '' }}>
                        @error($campo)<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                @endforeach
                <div class="mb-3"><label class="form-label">Notas</label><textarea name="notas" rows="2" class="form-control">{{ old('notas', $proveedor->notas) }}</textarea></div>
                <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="activo" id="activo" value="1" @checked(old('activo', $proveedor->activo))><label class="form-check-label" for="activo">Proveedor activo</label></div>
                <button class="btn btn-primary">Guardar cambios</button>
                <a href="{{ route('admin.proveedores.index') }}" class="btn btn-outline-secondary">Volver</a>
            </form>
        </div>
    </div>
@endsection
