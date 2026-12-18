{{-- Campos de una empresa de encomiendas. Opcional: $e --}}
@php $e = $e ?? null; $idc = $e->id ?? 'nuevo'; @endphp
<div class="row g-3">
    <div class="col-md-5">
        <label class="form-label">Nombre de la empresa *</label>
        <input type="text" name="nombre" class="form-control" maxlength="120" required value="{{ old('nombre', $e->nombre ?? '') }}">
        @error('nombre')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Tipo *</label>
        <select name="tipo" class="form-select" required>
            @foreach (\App\Models\EmpresaEncomienda::TIPOS as $clave => $titulo)
                <option value="{{ $clave }}" @selected(old('tipo', $e->tipo ?? '') === $clave)>{{ $titulo }}</option>
            @endforeach
        </select>
        @error('tipo')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Teléfono</label>
        <input type="text" name="telefono" class="form-control" maxlength="60" value="{{ old('telefono', $e->telefono ?? '') }}">
    </div>
    <div class="col-md-8">
        <label class="form-label">Dónde se despacha (oficina / terminal)</label>
        <input type="text" name="direccion_origen" class="form-control" maxlength="255" value="{{ old('direccion_origen', $e->direccion_origen ?? '') }}" placeholder="Ej.: Terminal de Buses de La Paz, oficina 12">
    </div>
    <div class="col-md-4">
        <label class="form-label">Enlace de Google Maps</label>
        <input type="url" name="maps_url" class="form-control" maxlength="500" value="{{ old('maps_url', $e->maps_url ?? '') }}" placeholder="https://maps.app.goo.gl/...">
        @error('maps_url')<small class="text-danger d-block">{{ $message }}</small>@enderror
    </div>
    <div class="col-12">
        <label class="form-label">Notas</label>
        <textarea name="notas" class="form-control" rows="2" maxlength="1000" placeholder="Horarios, requisitos, límite de peso...">{{ old('notas', $e->notas ?? '') }}</textarea>
    </div>
    <div class="col-12">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="activo" value="1" id="activo_emp_{{ $idc }}" @checked(old('activo', $e->activo ?? true))>
            <label class="form-check-label" for="activo_emp_{{ $idc }}">Visible en la tienda</label>
        </div>
    </div>
</div>
