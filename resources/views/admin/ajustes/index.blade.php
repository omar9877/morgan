@extends('layouts.admin')

@section('content')
    <h1>Ajustes del sistema</h1>
    <hr>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4>Configuraciones del sistema</h4>
                </div>

                <div class="card-body">
                    <form action="{{ url('/admin/ajustes/create') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="row">

                            {{-- ============ COLUMNA IZQUIERDA: DATOS ============ --}}
                            <div class="col-md-8">
                                <div class="row g-3">

                                    {{-- Nombre --}}
                                    <div class="col-md-6">
                                        <label for="nombre" class="form-label">Nombre (*)</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-building"></i></span>
                                            <input type="text" name="nombre" id="nombre"
                                                class="form-control @error('nombre') is-invalid @enderror"
                                                placeholder="Nombre de la empresa..."
                                                value="{{ old('nombre', $ajuste->nombre ?? '') }}" required>
                                            @error('nombre')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- Descripción --}}
                                    <div class="col-md-6">
                                        <label for="descripcion" class="form-label">Descripción (*)</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-tag"></i></span>
                                            <input type="text" name="descripcion" id="descripcion"
                                                class="form-control @error('descripcion') is-invalid @enderror"
                                                placeholder="Breve descripción de la actividad o sector"
                                                value="{{ old('descripcion', $ajuste->descripcion ?? '') }}" required>
                                            @error('descripcion')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- Sucursal --}}
                                    <div class="col-md-6">
                                        <label for="sucursal" class="form-label">Sucursal (*)</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-shop"></i></span>
                                            <input type="text" name="sucursal" id="sucursal"
                                                class="form-control @error('sucursal') is-invalid @enderror"
                                                placeholder="Ej: Casa Matriz"
                                                value="{{ old('sucursal', $ajuste->sucursal ?? '') }}" required>
                                            @error('sucursal')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- Dirección (corregido: antes mostraba $ajuste->sucursal) --}}
                                    <div class="col-md-6">
                                        <label for="direccion" class="form-label">Dirección (*)</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                                            <textarea name="direccion" id="direccion" rows="1"
                                                class="form-control @error('direccion') is-invalid @enderror"
                                                placeholder="Calle, Número, Ciudad y País" required>{{ old('direccion', $ajuste->direccion ?? '') }}</textarea>
                                            @error('direccion')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- Teléfonos --}}
                                    <div class="col-md-6">
                                        <label for="telefono" class="form-label">Teléfonos (*)</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                            <input type="text" name="telefono" id="telefono"
                                                class="form-control @error('telefono') is-invalid @enderror"
                                                placeholder="Ej: +591 123456, 789012"
                                                value="{{ old('telefono', $ajuste->telefono ?? '') }}" required>
                                            @error('telefono')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- Email --}}
                                    <div class="col-md-6">
                                        <label for="email" class="form-label">Email (*)</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                            <input type="email" name="email" id="email"
                                                class="form-control @error('email') is-invalid @enderror"
                                                placeholder="Ej: info@miempresa.com"
                                                value="{{ old('email', $ajuste->email ?? '') }}" required>
                                            @error('email')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- Divisa (corregido: id y clase de error) --}}
                                    <div class="col-md-6">
                                        <label for="divisa" class="form-label">Divisa (*)</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-currency-dollar"></i></span>
                                            <select name="divisa" id="divisa"
                                                class="form-control @error('divisa') is-invalid @enderror" required>
                                                <option value="">-- Seleccione una divisa --</option>
                                                @foreach ($divisas as $divisa)
                                                    <option value="{{ $divisa['symbol'] }}"
                                                        {{ old('divisa', $ajuste->divisa ?? '') == $divisa['symbol'] ? 'selected' : '' }}>
                                                        {{ $divisa['name'] }} ({{ $divisa['symbol'] }})
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('divisa')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                    {{-- % de ganancia global --}}
                                    <div class="col-md-6">
                                        <label for="porcentaje_ganancia" class="form-label">% de ganancia global (*)</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-percent"></i></span>
                                            <input type="number" step="0.01" min="0" max="99.99" name="porcentaje_ganancia"
                                                id="porcentaje_ganancia"
                                                class="form-control @error('porcentaje_ganancia') is-invalid @enderror"
                                                value="{{ old('porcentaje_ganancia', $ajuste->porcentaje_ganancia ?? 30) }}" required>
                                            @error('porcentaje_ganancia')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <small class="text-muted">Se aplica sobre el costo total (compra + costos adicionales). Cada producto puede tener el suyo.</small>
                                    </div>

                                    {{-- Tipo de cambio --}}
                                    <div class="col-md-6">
                                        <label for="tipo_cambio" class="form-label">Tipo de cambio (moneda base por 1 USD) (*)</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-currency-exchange"></i></span>
                                            <input type="number" step="0.0001" min="0.0001" name="tipo_cambio"
                                                id="tipo_cambio"
                                                class="form-control @error('tipo_cambio') is-invalid @enderror"
                                                value="{{ old('tipo_cambio', $ajuste->tipo_cambio ?? 1) }}" required>
                                            @error('tipo_cambio')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <small class="text-muted">Se usa para cobrar en dólares con PayPal. Con 1 no se convierte nada.</small>
                                    </div>

                                    <div class="col-md-12 mt-2">
                                        <div class="border rounded p-3 bg-light">
                                            <h6 class="mb-1"><i class="bi bi-calculator"></i> Recalcular precios de venta</h6>
                                            <p class="small text-muted mb-2">
                                                Guarda el % de ganancia y el tipo de cambio de arriba y recalcula el precio de venta de
                                                <strong>todos</strong> los productos (costo total x (1 + %)). Reemplaza los precios actuales.
                                            </p>
                                            <div class="form-check mb-3">
                                                <input class="form-check-input" type="checkbox" name="usar_global" id="usar_global" value="1">
                                                <label class="form-check-label" for="usar_global">
                                                    Quitar el % propio de cada producto (todos usarán el % global)
                                                </label>
                                            </div>
                                            <button type="submit" formaction="{{ route('admin.ajustes.recalcular') }}"
                                                class="btn btn-warning"
                                                onclick="return confirm('Se reemplazarán los precios de venta de todos los productos. ¿Continuar?')">
                                                <i class="bi bi-arrow-repeat"></i> Recalcular precios de todos los productos
                                            </button>
                                        </div>
                                    </div>

                                    {{-- WhatsApp --}}
                                    <div class="col-md-6">
                                        <label for="whatsapp" class="form-label">WhatsApp (Opcional)</label>
                                        <div class="input-group">
                                            <span class="input-group-text text-success"><i class="bi bi-whatsapp"></i></span>
                                            <input type="text" name="whatsapp" id="whatsapp" maxlength="255"
                                                class="form-control @error('whatsapp') is-invalid @enderror"
                                                placeholder="Ej: 59171234567 o https://wa.me/59171234567"
                                                value="{{ old('whatsapp', $ajuste->whatsapp ?? '') }}">
                                            @error('whatsapp')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <small class="text-muted d-block">
                                            Número con código de país o enlace de WhatsApp. Si escribes 8 dígitos se agrega el código de Bolivia (591).
                                            Déjalo vacío para ocultar el botón.
                                        </small>
                                        @if (isset($ajuste) && $ajuste->whatsappUrl())
                                            <a href="{{ $ajuste->whatsappUrl() }}" target="_blank" rel="noopener noreferrer"
                                                class="small"><i class="bi bi-box-arrow-up-right"></i> Probar enlace actual</a>
                                        @endif
                                    </div>

                                    {{-- Mensaje inicial de WhatsApp --}}
                                    <div class="col-md-6">
                                        <label for="whatsapp_mensaje" class="form-label">Mensaje inicial de WhatsApp (Opcional)</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-chat-text"></i></span>
                                            <input type="text" name="whatsapp_mensaje" id="whatsapp_mensaje" maxlength="255"
                                                class="form-control @error('whatsapp_mensaje') is-invalid @enderror"
                                                placeholder="Ej: Hola, quisiera información sobre un producto"
                                                value="{{ old('whatsapp_mensaje', $ajuste->whatsapp_mensaje ?? '') }}">
                                            @error('whatsapp_mensaje')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <small class="text-muted">Texto que ya aparece escrito cuando el cliente abre el chat (solo con número).</small>
                                    </div>

                                    {{-- Página web --}}
                                    <div class="col-md-6">
                                        <label for="pagina_web" class="form-label">Página Web (Opcional)</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="bi bi-globe"></i></span>
                                            <input type="url" name="pagina_web" id="pagina_web"
                                                class="form-control @error('pagina_web') is-invalid @enderror"
                                                placeholder="Ej: https://www.miempresa.com"
                                                value="{{ old('pagina_web', $ajuste->pagina_web ?? '') }}">
                                            @error('pagina_web')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                </div>
                            </div>

                            {{-- ============ COLUMNA DERECHA: IMÁGENES ============ --}}
                            <div class="col-md-4">

                                {{-- Logo --}}
                                <div class="mb-4">
                                    <label for="logo" class="form-label">
                                        Logo @if (!isset($ajuste) || !$ajuste->logo) (*) @endif
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-image"></i></span>
                                        <input type="file" name="logo" id="logo"
                                            class="form-control @error('logo') is-invalid @enderror"
                                            accept="image/*" data-max-lado="1000" data-preview="preview-logo"
                                            @if (!isset($ajuste) || !$ajuste->logo) required @endif>
                                        @error('logo')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="text-center">
                                        <img id="preview-logo" alt="Logo actual" class="img-fluid mt-2"
                                            style="max-width: 200px; {{ isset($ajuste) && $ajuste->logo ? '' : 'display:none;' }}"
                                            @if (isset($ajuste) && $ajuste->logo) src="{{ asset('storage/' . $ajuste->logo) }}" @endif>
                                    </div>
                                </div>

                                {{-- Imagen de login --}}
                                <div class="mb-4">
                                    <label for="imagen_login" class="form-label">
                                        Imagen de Login @if (!isset($ajuste) || !$ajuste->imagen_login) (*) @endif
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-camera"></i></span>
                                        <input type="file" name="imagen_login" id="imagen_login"
                                            class="form-control @error('imagen_login') is-invalid @enderror"
                                            accept="image/*" data-max-lado="1600" data-preview="preview-login"
                                            @if (!isset($ajuste) || !$ajuste->imagen_login) required @endif>
                                        @error('imagen_login')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="text-center">
                                        <img id="preview-login" alt="Imagen de login actual" class="img-fluid mt-2"
                                            style="max-width: 200px; {{ isset($ajuste) && $ajuste->imagen_login ? '' : 'display:none;' }}"
                                            @if (isset($ajuste) && $ajuste->imagen_login) src="{{ asset('storage/' . $ajuste->imagen_login) }}" @endif>
                                    </div>
                                </div>

                                {{-- QR de pago --}}
                                <div class="mb-4">
                                    <label for="qr_pago" class="form-label">QR de pago (Opcional)</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-qr-code"></i></span>
                                        <input type="file" name="qr_pago" id="qr_pago"
                                            class="form-control @error('qr_pago') is-invalid @enderror"
                                            accept="image/*" data-max-lado="1200" data-png="1" data-preview="preview-qr">
                                        @error('qr_pago')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <small class="text-muted d-block">Es el QR que verá el cliente al pulsar "Pagar con QR" en el carrito. Cualquier formato y tamaño: se ajusta solo.</small>
                                    @if (isset($ajuste) && $ajuste->qr_pago)
                                        <div class="form-check mt-1">
                                            <input class="form-check-input" type="checkbox" name="eliminar_qr" id="eliminar_qr" value="1">
                                            <label class="form-check-label" for="eliminar_qr">Quitar el QR actual</label>
                                        </div>
                                    @endif
                                    <div class="text-center">
                                        <img id="preview-qr" alt="QR actual" class="img-fluid mt-2"
                                            style="max-width: 200px; {{ isset($ajuste) && $ajuste->qr_pago ? '' : 'display:none;' }}"
                                            @if (isset($ajuste) && $ajuste->qr_pago) src="{{ asset('storage/' . $ajuste->qr_pago) }}" @endif>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <hr>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Guardar Configuración
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Previsualización genérica: cualquier input con data-preview="id-de-la-img" --}}
    <script>
        document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
            input.addEventListener('change', function (e) {
                const img = document.getElementById(input.dataset.preview);
                const file = e.target.files[0];

                if (file) {
                    img.src = URL.createObjectURL(file);
                    img.style.display = 'inline-block';
                }
            });
        });
    </script>
@endsection