{{-- Campo de contraseña con botón ojo y (opcional) lista de requisitos.
     Parámetros: $id, $name, $placeholder, $requisitos (bool), $confirma (id del campo original), $requerido, $autocomplete --}}
@php
    $name = $name ?? 'password';
    $id = $id ?? $name;
    $requisitos = $requisitos ?? false;
    $requerido = $requerido ?? true;
@endphp
<div class="pw-wrap input-group">
    <input type="password" name="{{ $name }}" id="{{ $id }}" class="form-control @error($name) is-invalid @enderror"
        placeholder="{{ $placeholder ?? 'Contraseña' }}" autocomplete="{{ $autocomplete ?? 'new-password' }}"
        @if ($requisitos) data-password-rules @endif
        @if (! empty($confirma)) data-confirm-for="{{ $confirma }}" @endif
        @required($requerido)>
    <button type="button" class="btn pw-ojo" data-toggle-password="{{ $id }}" aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña">
        <i class="bi bi-eye"></i>
    </button>
</div>
@error($name)<div class="js-msg" style="display:block" role="alert">{{ $message }}</div>@enderror
@if ($requisitos)
    <div class="pw-fuerza" id="{{ $id }}_fuerza" data-nivel="0" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
    <ul class="pw-reglas" id="{{ $id }}_reglas" aria-live="polite">
        <li data-rule="largo"><i class="bi bi-circle"></i> Al menos 8 caracteres</li>
        <li data-rule="mayuscula"><i class="bi bi-circle"></i> Una letra mayúscula (A-Z)</li>
        <li data-rule="numero"><i class="bi bi-circle"></i> Un número (0-9)</li>
    </ul>
@endif
