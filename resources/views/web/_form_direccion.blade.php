{{-- Campos de una dirección. $d = Direccion o null; $departamentos --}}
@php $v = fn ($campo) => old($campo, $d?->{$campo}); @endphp
<div class="row g-2">
    <div class="col-md-6">
        <label class="form-label small">Nombre (Casa, Oficina...)</label>
        <input aria-label="Nombre (Casa, Oficina...)" type="text" name="alias" maxlength="60" class="form-control @error('alias') is-invalid @enderror" value="{{ $v('alias') }}" required>
        @error('alias')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label small">Departamento</label>
        <select aria-label="Departamento" name="departamento" class="form-select @error('departamento') is-invalid @enderror" required>
            <option value="">-- Selecciona --</option>
            @foreach ($departamentos as $dep)<option value="{{ $dep }}" @selected($v('departamento') === $dep)>{{ $dep }}</option>@endforeach
        </select>
        @error('departamento')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label class="form-label small">Calle, número y zona</label>
        <input aria-label="Calle, número y zona" type="text" name="direccion" maxlength="255" class="form-control @error('direccion') is-invalid @enderror" value="{{ $v('direccion') }}" required>
        @error('direccion')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label small">Teléfono de contacto</label>
        <input aria-label="Teléfono de contacto" type="text" name="telefono" maxlength="30" class="form-control @error('telefono') is-invalid @enderror" value="{{ $v('telefono') }}">
        @error('telefono')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label small">Referencia (opcional)</label>
        <input aria-label="Referencia (opcional)" type="text" name="referencia" maxlength="255" class="form-control" value="{{ $v('referencia') }}" placeholder="Frente a la plaza, puerta verde...">
    </div>
</div>
