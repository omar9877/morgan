{{-- Campos de un punto de entrega. Opcional: $punto (al editar). Requiere: $ciudades, $zonas, $idFotos --}}
@php $p = $punto ?? null; @endphp
<div class="row g-3">
    <div class="col-md-3">
        <label class="form-label">Ciudad *</label>
        <select name="ciudad" class="form-select" required>
            @foreach ($ciudades as $c)
                <option value="{{ $c }}" @selected(old('ciudad', $p->ciudad ?? '') === $c)>{{ $c }}</option>
            @endforeach
        </select>
        @error('ciudad')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Zona *</label>
        <input type="text" name="zona" class="form-control" list="zonasSugeridas" maxlength="80" required
            value="{{ old('zona', $p->zona ?? '') }}" placeholder="Ej.: Sopocachi, Ceja, Villa Adela">
        <datalist id="zonasSugeridas">@foreach ($zonas as $z)<option value="{{ $z }}">@endforeach</datalist>
        @error('zona')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Nombre del lugar *</label>
        <input type="text" name="nombre" class="form-control" maxlength="120" required value="{{ old('nombre', $p->nombre ?? '') }}" placeholder="Ej.: Plaza Abaroa, frente al kiosco">
        @error('nombre')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-md-8">
        <label class="form-label">Dirección *</label>
        <input type="text" name="direccion" class="form-control" maxlength="255" required value="{{ old('direccion', $p->direccion ?? '') }}">
        @error('direccion')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Horario</label>
        <input type="text" name="horario" class="form-control" maxlength="120" value="{{ old('horario', $p->horario ?? '') }}" placeholder="Ej.: Lun a Sáb 10:00 a 19:00">
        @error('horario')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-12">
        <label class="form-label">Enlace de Google Maps</label>
        <input type="url" name="maps_url" class="form-control" maxlength="500" value="{{ old('maps_url', $p->maps_url ?? '') }}" placeholder="https://maps.app.goo.gl/...">
        <small class="text-muted">En Google Maps: Compartir → Copiar enlace.</small>
        @error('maps_url')<small class="text-danger d-block">{{ $message }}</small>@enderror
    </div>
    <div class="col-12">
        <label class="form-label">Referencia / indicaciones</label>
        <textarea name="referencia" class="form-control" rows="2" maxlength="1000" placeholder="Ej.: Esquina de la farmacia, junto al semáforo">{{ old('referencia', $p->referencia ?? '') }}</textarea>
        @error('referencia')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="col-12">
        <label class="form-label">Fotos del lugar</label>
        @include('admin.envios._pegar_fotos', ['id' => $idFotos])
    </div>
    <div class="col-md-3">
        <label class="form-label">Orden</label>
        <input type="number" name="orden" class="form-control" min="0" max="9999" value="{{ old('orden', $p->orden ?? 0) }}">
        <small class="text-muted">Menor número = aparece primero.</small>
    </div>
    <div class="col-12 d-flex flex-wrap gap-4 align-items-end">
        <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="activo" value="1" id="activo_{{ $idFotos }}" @checked(old('activo', $p->activo ?? true))>
            <label class="form-check-label" for="activo_{{ $idFotos }}">Visible en la tienda</label>
        </div>
        <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="acepta_tarjeta" value="1" id="tarjeta_{{ $idFotos }}" @checked(old('acepta_tarjeta', $p->acepta_tarjeta ?? false))>
            <label class="form-check-label" for="tarjeta_{{ $idFotos }}">Acepta tarjeta de débito o crédito</label>
        </div>
    </div>
</div>
