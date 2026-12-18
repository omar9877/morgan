{{-- Formulario compartido de creación y edición de usuarios. $usuario es null al crear. --}}
@php
    $editando = isset($usuario) && $usuario;
    $pais = $editando ? ($usuario->pais ?: \App\Support\Ubicaciones::BASE) : \App\Support\Ubicaciones::BASE;
    $rolActual = old('rol', $editando ? $usuario->roles->pluck('name')->first() : null);
@endphp
@csrf
@if ($editando) @method('PUT') @endif

<div class="row g-3">
    <div class="col-12">
        <label for="rol" class="form-label">Rol (*)</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-shield-check"></i></span>
            <select name="rol" id="rol" class="form-select @error('rol') is-invalid @enderror" required>
                <option value="">Selecciona un rol...</option>
                @foreach ($roles as $rol)
                    @if ($rol->name !== 'SUPER ADMIN')
                        <option value="{{ $rol->name }}" @selected($rolActual === $rol->name)>{{ $rol->name }}</option>
                    @endif
                @endforeach
            </select>
        </div>
        @error('rol')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="name" class="form-label">Nombre (*)</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person-badge-fill"></i></span>
            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $editando ? $usuario->name : '') }}" placeholder="Nombre completo" required>
        </div>
        @error('name')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="email" class="form-label">Correo electrónico (*)</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $editando ? $usuario->email : '') }}" placeholder="nombre@dominio.com" required data-email>
        </div>
        @error('email')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="ubicacion_usuario" class="form-label">Departamento o país</label>
        @include('partials.ubicacion_select', ['name' => 'ubicacion', 'id' => 'ubicacion_usuario', 'valor' => $editando ? $usuario->ubicacion() : '', 'vacio' => 'Sin especificar'])
        @error('ubicacion')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="telefono" class="form-label">Teléfono <span class="text-muted fw-normal">(opcional)</span></label>
        <div class="tel-grupo">
            <span class="tel-prefijo" data-prefix-for="ubicacion_usuario">+{{ \App\Support\Ubicaciones::prefijo($pais) }}</span>
            <input type="tel" name="telefono" id="telefono" class="form-control @error('telefono') is-invalid @enderror" inputmode="tel" placeholder="Ej: 71234567"
                value="{{ old('telefono', $editando ? \App\Support\Ubicaciones::telefonoParaFormulario($pais, $usuario->telefono) : '') }}" data-phone data-country="ubicacion_usuario">
        </div>
        @error('telefono')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="password" class="form-label">Contraseña {{ $editando ? '(déjala vacía para no cambiarla)' : '(*)' }}</label>
        @include('partials.password_campo', ['id' => 'password', 'name' => 'password', 'placeholder' => $editando ? 'Nueva contraseña (opcional)' : 'Contraseña', 'requisitos' => true, 'requerido' => ! $editando])
    </div>

    <div class="col-md-6">
        <label for="password_confirmation" class="form-label">Repetir contraseña {{ $editando ? '' : '(*)' }}</label>
        @include('partials.password_campo', ['id' => 'password_confirmation', 'name' => 'password_confirmation', 'placeholder' => 'Repite la contraseña', 'confirma' => 'password', 'requerido' => ! $editando])
    </div>
</div>

@if (auth()->user()->hasRole('SUPER ADMIN'))
    @php
        $todosPermisos = \Spatie\Permission\Models\Permission::orderBy('name')->get();
        $propios = $editando ? $usuario->getDirectPermissions()->pluck('name')->all() : [];
        $marcados = old('permisos', $propios);
        $delRol = $editando ? $usuario->getPermissionsViaRoles()->pluck('name')->all() : [];
    @endphp
    <div class="mt-4">
        <h6 class="mb-1"><i class="bi bi-key-fill"></i> Permisos propios de este usuario</h6>
        <p class="text-muted small mb-2">Se suman a los de su rol. Marca solo los apartados a los que quieres que tenga acceso extra.</p>
        <input type="hidden" name="permisos_enviados" value="1">
        <div class="row g-2">
            @foreach ($todosPermisos as $permiso)
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="permisos[]" value="{{ $permiso->name }}" id="perm_{{ $loop->index }}" @checked(in_array($permiso->name, $marcados, true))>
                        <label class="form-check-label" for="perm_{{ $loop->index }}">
                            {{ $permiso->name }}
                            @if (in_array($permiso->name, $delRol, true)) <span class="badge bg-secondary">ya lo da su rol</span> @endif
                        </label>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

<hr>
<div class="d-flex justify-content-end gap-2">
    <a href="{{ url('/admin/usuarios') }}" class="btn btn-outline-secondary">Cancelar</a>
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $editando ? 'Actualizar usuario' : 'Registrar usuario' }}</button>
</div>
