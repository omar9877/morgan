{{-- Selector de ubicación: departamentos de Bolivia primero (con su capital), luego países vecinos y el resto.
     Parámetros: $name (ubicacion), $id, $valor ("BO|La Paz" o "PE"), $requerido, $clase, $vacio --}}
@php
    $name = $name ?? 'ubicacion';
    $id = $id ?? $name;
    $actual = old($name, $valor ?? '');
    $clase = $clase ?? 'form-select';
    $grupos = \App\Support\Ubicaciones::gruposPaises();
@endphp
<select name="{{ $name }}" id="{{ $id }}" class="{{ $clase }} @error($name) is-invalid @enderror" data-ubicacion @required($requerido ?? false)>
    <option value="">{{ $vacio ?? 'Selecciona tu departamento o país' }}</option>
    <optgroup label="Bolivia · departamentos y capitales">
        @foreach (\App\Support\Ubicaciones::departamentos() as $departamento => $capital)
            <option value="BO|{{ $departamento }}" @selected($actual === 'BO|' . $departamento)>{{ \App\Support\Ubicaciones::etiquetaDepartamento($departamento) }}</option>
        @endforeach
    </optgroup>
    <optgroup label="Países vecinos">
        @foreach ($grupos['vecinos'] as $codigo => $nombre)
            <option value="{{ $codigo }}" @selected($actual === $codigo)>{{ $nombre }}</option>
        @endforeach
    </optgroup>
    <optgroup label="Otros países">
        @foreach ($grupos['otros'] as $codigo => $nombre)
            <option value="{{ $codigo }}" @selected($actual === $codigo)>{{ $nombre }}</option>
        @endforeach
    </optgroup>
</select>
