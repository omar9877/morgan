{{-- Campos de una tarifa de domicilio. Opcional: $t. Requiere: $ciudades --}}
@php $t = $t ?? null; @endphp
<div class="row g-3">
    <div class="col-md-3">
        <label class="form-label">Ciudad *</label>
        <select name="ciudad" class="form-select" required>
            @foreach ($ciudades as $c)
                <option value="{{ $c }}" @selected(old('ciudad', $t->ciudad ?? '') === $c)>{{ $c }}</option>
            @endforeach
        </select>
        @error('ciudad')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-md-5">
        <label class="form-label">Zona *</label>
        <input type="text" name="zona" class="form-control" maxlength="80" required list="zonasSugeridas" value="{{ old('zona', $t->zona ?? '') }}" placeholder="Ej.: Zona Sur, Centro, Ciudad Satélite">
        @error('zona')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Costo adicional *</label>
        <input type="number" name="costo" class="form-control" step="0.01" min="0" required value="{{ old('costo', isset($t) ? rtrim(rtrim(number_format($t->costo, 2, '.', ''), '0'), '.') : '') }}">
        @error('costo')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Tiempo estimado</label>
        <input type="text" name="tiempo" class="form-control" maxlength="80" value="{{ old('tiempo', $t->tiempo ?? '') }}" placeholder="Ej.: Mismo día">
    </div>
    <div class="col-md-8">
        <label class="form-label">Descripción</label>
        <input type="text" name="descripcion" class="form-control" maxlength="255" value="{{ old('descripcion', $t->descripcion ?? '') }}" placeholder="Ej.: Barrios incluidos, horario de reparto...">
    </div>
    <div class="col-md-3">
        <label class="form-label">Orden</label>
        <input type="number" name="orden" class="form-control" min="0" max="9999" value="{{ old('orden', $t->orden ?? 0) }}">
    </div>
    <div class="col-12 d-flex flex-wrap gap-4 align-items-end">
        <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="activo" value="1" id="activo_dom_{{ $t->id ?? 'nuevo' }}" @checked(old('activo', $t->activo ?? true))>
            <label class="form-check-label" for="activo_dom_{{ $t->id ?? 'nuevo' }}">Visible en la tienda</label>
        </div>
        <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="acepta_tarjeta" value="1" id="tarjeta_dom_{{ $t->id ?? 'nuevo' }}" @checked(old('acepta_tarjeta', $t->acepta_tarjeta ?? false))>
            <label class="form-check-label" for="tarjeta_dom_{{ $t->id ?? 'nuevo' }}">Acepta tarjeta de débito o crédito</label>
        </div>
    </div>
</div>
