@extends('layouts.web')

@push('estilos')
    <link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css" rel="stylesheet">
@endpush

@section('content')
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0">Configuración</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li class="current">Configuración</li>
                </ol>
            </nav>
        </div>
    </div>

    <section id="account" class="account section">
        <div class="container" data-aos="fade-up" data-aos-delay="100">
            <div class="row g-4">
                <div class="col-lg-3">
                    @include('web._menu_cliente', ['activo' => 'configuracion'])
                </div>

                <div class="col-lg-9">
                    {{-- Foto de perfil --}}
                    <div class="cl-card mb-4">
                        <div class="cl-head"><h5>Foto de perfil</h5></div>
                        <div class="cl-body">
                            <div class="d-flex align-items-center gap-4 flex-wrap">
                                @if ($usuario->fotoUrl())
                                    <img src="{{ $usuario->fotoUrl() }}" alt="Tu foto" class="cl-avatar grande" id="fotoActual">
                                @else
                                    <span class="cl-avatar grande" id="fotoActual">{{ $usuario->iniciales() }}</span>
                                @endif
                                <div>
                                    <form method="POST" action="{{ route('web.configuracion.foto') }}" enctype="multipart/form-data" id="formFoto">
                                        @csrf
                                        <input type="file" id="fotoArchivo" accept="image/*" data-max-lado="2400" class="d-none">
                                        <input type="file" name="foto" id="fotoRecortada" class="d-none">
                                        <button type="button" class="btn btn-dark" id="elegirFoto"><i class="bi bi-camera"></i> {{ $usuario->foto ? 'Cambiar foto' : 'Subir foto' }}</button>
                                    </form>
                                    @if ($usuario->foto)
                                        <form method="POST" action="{{ route('web.configuracion.foto.eliminar') }}" class="mt-2">@csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Quitar foto</button></form>
                                    @endif
                                    <p class="small text-muted mt-2 mb-0">Cualquier formato y tamaño: se ajusta sola. Podrás ver y recortar la imagen antes de guardarla.</p>
                                    @error('foto')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Datos personales y de envío --}}
                    <div class="cl-card mb-4">
                        <div class="cl-head"><h5>Datos personales y de contacto</h5></div>
                        <div class="cl-body">
                            <form method="POST" action="{{ route('web.configuracion.datos') }}" novalidate data-validar>
                                @csrf
                                @method('PUT')
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="name" class="form-label">Nombre completo</label>
                                        <input type="text" name="name" id="name" maxlength="255"
                                            class="form-control @error('name') is-invalid @enderror"
                                            value="{{ old('name', $usuario->name) }}" required>
                                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="email_actual" class="form-label">Correo electrónico</label>
                                        <input type="email" id="email_actual" class="form-control" value="{{ $usuario->email }}" disabled>
                                        <small class="text-muted">Para cambiarlo usa la sección "Cambiar correo".</small>
                                    </div>
                                    <div class="col-md-12">
                                        <label for="ubicacion_cfg" class="form-label">¿De dónde eres?</label>
                                        @include('partials.ubicacion_select', ['name' => 'ubicacion', 'id' => 'ubicacion_cfg', 'valor' => $usuario->ubicacion()])
                                        @error('ubicacion')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                                        <small class="text-muted">Departamentos de Bolivia con su capital, países vecinos y otros países.</small>
                                    </div>
                                    @php $paisCfg = $usuario->pais ?: \App\Support\Ubicaciones::BASE; @endphp
                                    <div class="col-md-6">
                                        <label for="whatsapp" class="form-label"><i class="bi bi-whatsapp text-success"></i> WhatsApp</label>
                                        <div class="tel-grupo">
                                            <span class="tel-prefijo" data-prefix-for="ubicacion_cfg">+{{ \App\Support\Ubicaciones::prefijo($paisCfg) }}</span>
                                            <input type="tel" name="whatsapp" id="whatsapp" maxlength="30" inputmode="tel" data-phone data-country="ubicacion_cfg"
                                                class="form-control @error('whatsapp') is-invalid @enderror"
                                                value="{{ old('whatsapp', \App\Support\Ubicaciones::telefonoParaFormulario($paisCfg, $usuario->whatsapp)) }}" placeholder="Ej: 71234567">
                                        </div>
                                        @error('whatsapp')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="telefono" class="form-label">Teléfono</label>
                                        <div class="tel-grupo">
                                            <span class="tel-prefijo" data-prefix-for="ubicacion_cfg">+{{ \App\Support\Ubicaciones::prefijo($paisCfg) }}</span>
                                            <input type="tel" name="telefono" id="telefono" maxlength="30" inputmode="tel" data-phone data-country="ubicacion_cfg"
                                                class="form-control @error('telefono') is-invalid @enderror"
                                                value="{{ old('telefono', \App\Support\Ubicaciones::telefonoParaFormulario($paisCfg, $usuario->telefono)) }}" placeholder="Ej: 71234567">
                                        </div>
                                        @error('telefono')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="direccion" class="form-label">Dirección principal</label>
                                        <input type="text" name="direccion" id="direccion" maxlength="255"
                                            class="form-control @error('direccion') is-invalid @enderror"
                                            value="{{ old('direccion', $usuario->direccion) }}" placeholder="Calle, número, zona">
                                        @error('direccion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-12"><small class="text-muted">¿Entregas en varios lugares? Guarda todas tus direcciones en <a href="{{ route('web.direcciones.index') }}">Mis direcciones</a>.</small></div>
                                </div>
                                <button type="submit" class="btn btn-dark mt-3">Guardar datos</button>
                            </form>
                        </div>
                    </div>

                    {{-- Cambiar correo con verificación --}}
                    <div class="cl-card mb-4">
                        <div class="cl-head"><h5>Cambiar correo</h5></div>
                        <div class="cl-body">
                            @if ($usuario->email_nuevo && $usuario->email_nuevo_expira_at?->isFuture())
                                <div class="alert alert-info small">Esperamos que confirmes <strong>{{ $usuario->email_nuevo }}</strong> con el enlace que te enviamos. Vence {{ $usuario->email_nuevo_expira_at->diffForHumans() }}.</div>
                            @endif
                            @unless ($correoListo)
                                <div class="alert alert-warning small">Por ahora no podemos verificar correos nuevos porque la tienda aún no tiene configurado el envío de correos.</div>
                            @endunless
                            <form method="POST" action="{{ route('web.configuracion.correo') }}" novalidate data-validar>
                                @csrf
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="email_nuevo" class="form-label">Nuevo correo</label>
                                        <input type="email" name="email_nuevo" id="email_nuevo" maxlength="255" data-email placeholder="nombre@dominio.com" class="form-control @error('email_nuevo') is-invalid @enderror" value="{{ old('email_nuevo') }}" required>
                                        @error('email_nuevo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label for="clave_correo" class="form-label">Tu contraseña (para confirmar que eres tú)</label>
                                        @include('partials.password_campo', ['id' => 'clave_correo', 'name' => 'clave_actual', 'placeholder' => 'Tu contraseña actual', 'autocomplete' => 'current-password'])
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-outline-dark mt-3" @disabled(! $correoListo)>Enviar enlace de verificación</button>
                            </form>
                        </div>
                    </div>

                    {{-- Cambiar contraseña --}}
                    <div class="cl-card">
                        <div class="cl-head"><h5>Cambiar contraseña</h5></div>
                        <div class="cl-body">
                            <form method="POST" action="{{ route('web.configuracion.clave') }}" novalidate data-validar>
                                @csrf
                                @method('PUT')
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label for="clave_actual" class="form-label">Contraseña actual</label>
                                        @include('partials.password_campo', ['id' => 'clave_actual', 'name' => 'clave_actual', 'placeholder' => 'Contraseña actual', 'autocomplete' => 'current-password'])
                                    </div>
                                    <div class="col-md-4">
                                        <label for="password_nueva" class="form-label">Nueva contraseña</label>
                                        @include('partials.password_campo', ['id' => 'password_nueva', 'name' => 'password', 'placeholder' => 'Nueva contraseña', 'requisitos' => true])
                                    </div>
                                    <div class="col-md-4">
                                        <label for="password_confirmation" class="form-label">Repite la nueva</label>
                                        @include('partials.password_campo', ['id' => 'password_confirmation', 'name' => 'password_confirmation', 'placeholder' => 'Repite la nueva', 'confirma' => 'password_nueva'])
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-outline-dark mt-3">Cambiar contraseña</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Ventana para ver y recortar la foto antes de guardarla --}}
    <div class="modal fade" id="modalRecorte" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Ajusta tu foto</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
                <div class="modal-body">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-8"><div class="cl-recorte"><img id="imagenRecorte" alt="Foto a recortar"></div></div>
                        <div class="col-md-4 text-center">
                            <div id="vistaCirculo" class="mx-auto" style="width:120px;height:120px;overflow:hidden;border-radius:50%;border:3px solid var(--ss-border)"></div>
                            <p class="small text-muted mt-2">Así se verá tu foto</p>
                            <div class="btn-group btn-group-sm mt-1">
                                <button type="button" class="btn btn-outline-dark" id="zoomMenos" aria-label="Alejar"><i class="bi bi-zoom-out"></i></button>
                                <button type="button" class="btn btn-outline-dark" id="girar" aria-label="Girar"><i class="bi bi-arrow-clockwise"></i></button>
                                <button type="button" class="btn btn-outline-dark" id="zoomMas" aria-label="Acercar"><i class="bi bi-zoom-in"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-dark" id="guardarRecorte"><i class="bi bi-check-lg"></i> Usar esta foto</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js"></script>
    <script>
        (function () {
            const elegir = document.getElementById('elegirFoto');
            const entrada = document.getElementById('fotoArchivo');
            const salida = document.getElementById('fotoRecortada');
            const formulario = document.getElementById('formFoto');
            const imagen = document.getElementById('imagenRecorte');
            const modalEl = document.getElementById('modalRecorte');
            let recortador = null;

            elegir.addEventListener('click', () => entrada.click());

            entrada.addEventListener('change', () => {
                const archivo = entrada.files[0];
                if (!archivo) return;
                if (!archivo.type.startsWith('image/')) {
                    Swal.fire({icon: 'error', title: 'Elige un archivo de imagen.'});
                    entrada.value = '';
                    return;
                }
                imagen.src = URL.createObjectURL(archivo);
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            });

            modalEl.addEventListener('shown.bs.modal', () => {
                if (recortador) recortador.destroy();
                recortador = new Cropper(imagen, {aspectRatio: 1, viewMode: 1, autoCropArea: 1, preview: '#vistaCirculo', dragMode: 'move'});
            });
            modalEl.addEventListener('hidden.bs.modal', () => {
                if (recortador) { recortador.destroy(); recortador = null; }
                entrada.value = '';
            });

            document.getElementById('zoomMas').addEventListener('click', () => recortador && recortador.zoom(0.1));
            document.getElementById('zoomMenos').addEventListener('click', () => recortador && recortador.zoom(-0.1));
            document.getElementById('girar').addEventListener('click', () => recortador && recortador.rotate(90));

            document.getElementById('guardarRecorte').addEventListener('click', () => {
                if (!recortador) return;
                recortador.getCroppedCanvas({width: 600, height: 600, imageSmoothingQuality: 'high'}).toBlob(blob => {
                    if (!blob) { Swal.fire({icon: 'error', title: 'No se pudo preparar la imagen.'}); return; }
                    const transferencia = new DataTransfer();
                    transferencia.items.add(new File([blob], 'foto.jpg', {type: 'image/jpeg'}));
                    salida.files = transferencia.files;
                    formulario.submit();
                }, 'image/jpeg', 0.9);
            });
        })();
    </script>
@endpush
