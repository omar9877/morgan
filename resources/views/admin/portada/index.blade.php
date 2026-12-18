@extends('layouts.admin')

@section('content')
    <h1>Personalización de página principal</h1>
    <p class="text-muted">Cambia el orden de las secciones, los textos y las fotografías sin tocar código. Los cambios se ven en la tienda al guardar.</p>
    <hr>

    <ul class="nav nav-tabs mb-3" id="pestanas" role="tablist">
        @foreach (['secciones' => 'Secciones', 'banners' => 'Banners', 'beneficios' => 'Beneficios', 'acerca' => 'Acerca de nosotros', 'redes' => 'Redes sociales'] as $clave => $titulo)
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $loop->first ? 'active' : '' }}" id="tab-{{ $clave }}" data-bs-toggle="tab" data-bs-target="#{{ $clave }}" type="button" role="tab">{{ $titulo }}</button>
            </li>
        @endforeach
    </ul>

    <div class="tab-content">

        {{-- ================= SECCIONES: orden y visibilidad ================= --}}
        <div class="tab-pane fade show active" id="secciones" role="tabpanel">
            <div class="card"><div class="card-body">
                <p class="text-muted">Arrastra cada sección o usa las flechas para ordenarlas. Desmarca <strong>Visible</strong> para ocultarla. Las secciones sin contenido real (por ejemplo, sin ofertas vigentes) se ocultan solas aunque estén visibles.</p>
                <form action="{{ route('admin.portada.guardar', 'secciones') }}" method="POST">
                    @csrf @method('PUT')
                    <ul data-ordenable class="d-grid gap-2" style="max-width:640px">
                        @foreach ($secciones as $fila)
                            <li draggable="true" class="border rounded p-2 d-flex align-items-center gap-3 bg-white">
                                <input type="hidden" name="orden[]" value="{{ $fila['clave'] }}">
                                <span class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-secondary" data-mover="subir" aria-label="Subir"><i class="bi bi-arrow-up"></i></button>
                                    <button type="button" class="btn btn-outline-secondary" data-mover="bajar" aria-label="Bajar"><i class="bi bi-arrow-down"></i></button>
                                </span>
                                <span class="flex-grow-1">{{ $nombresSecciones[$fila['clave']] }}</span>
                                <div class="form-check mb-0">
                                    <input class="form-check-input" type="checkbox" name="visible[]" value="{{ $fila['clave'] }}" id="vis-{{ $fila['clave'] }}" @checked($fila['visible'])>
                                    <label class="form-check-label" for="vis-{{ $fila['clave'] }}">Visible</label>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <button class="btn btn-primary mt-3" type="submit"><i class="bi bi-save"></i> Guardar secciones</button>
                    <a href="{{ url('/') }}" target="_blank" rel="noopener" class="btn btn-outline-secondary mt-3">Ver la tienda</a>
                </form>
            </div></div>
        </div>

        {{-- ================= BANNERS ================= --}}
        <div class="tab-pane fade" id="banners" role="tabpanel">
            <div class="card"><div class="card-body">
                <p>Hay <strong>{{ $totalBanners }}</strong> banner(es), <strong>{{ $bannersVigentes }}</strong> vigente(s) ahora.
                    @if ($bannersVigentes === 0) Sin banners vigentes, la portada muestra el encabezado con productos. @endif</p>
                <a href="{{ route('admin.banners.index') }}" class="btn btn-primary"><i class="bi bi-images"></i> Administrar banners</a>
                <a href="{{ route('admin.banners.create') }}" class="btn btn-outline-primary">Nuevo banner</a>
            </div></div>
        </div>

        {{-- ================= BENEFICIOS ================= --}}
        <div class="tab-pane fade" id="beneficios" role="tabpanel">
            <div class="card"><div class="card-body">
                <p class="text-muted">Escribe solo servicios que la tienda realmente ofrece. Las filas sin título no se muestran, y si no hay ninguna la sección se oculta.</p>
                <form action="{{ route('admin.portada.guardar', 'beneficios') }}" method="POST">
                    @csrf @method('PUT')
                    @foreach ($beneficios as $i => $b)
                        <div class="row g-2 mb-2 align-items-end">
                            <div class="col-md-3">
                                @if ($i === 0) <label class="form-label">Icono</label> @endif
                                <select name="beneficios[{{ $i }}][icono]" class="form-select">
                                    @foreach ($iconos as $clase => $nombre)
                                        <option value="{{ $clase }}" @selected(($b['icono'] ?? 'bi-star') === $clase)>{{ $nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                @if ($i === 0) <label class="form-label">Título</label> @endif
                                <input type="text" name="beneficios[{{ $i }}][titulo]" class="form-control" maxlength="60" value="{{ $b['titulo'] ?? '' }}" placeholder="Ej.: Atención por WhatsApp">
                            </div>
                            <div class="col-md-6">
                                @if ($i === 0) <label class="form-label">Texto corto</label> @endif
                                <input type="text" name="beneficios[{{ $i }}][texto]" class="form-control" maxlength="160" value="{{ $b['texto'] ?? '' }}">
                            </div>
                        </div>
                    @endforeach
                    @error('beneficios.*') <small class="text-danger">{{ $message }}</small> @enderror
                    <button class="btn btn-primary mt-3" type="submit"><i class="bi bi-save"></i> Guardar beneficios</button>
                </form>
            </div></div>
        </div>

        {{-- ================= ACERCA DE NOSOTROS ================= --}}
        <div class="tab-pane fade" id="acerca" role="tabpanel">
            <div class="card mb-3"><div class="card-body">
                <h5>Textos</h5>
                <form action="{{ route('admin.portada.guardar', 'acerca') }}" method="POST">
                    @csrf @method('PUT')
                    @foreach (['quienes_somos' => 'Quiénes somos', 'historia' => 'Historia', 'mision' => 'Misión', 'vision' => 'Visión', 'valores' => 'Valores'] as $campo => $titulo)
                        <div class="mb-3">
                            <label for="acerca-{{ $campo }}" class="form-label">{{ $titulo }}</label>
                            <textarea name="{{ $campo }}" id="acerca-{{ $campo }}" rows="3" class="form-control">{{ old($campo, $acerca[$campo] ?? '') }}</textarea>
                            @error($campo) <small class="text-danger">{{ $message }}</small> @enderror
                        </div>
                    @endforeach
                    <button class="btn btn-primary" type="submit"><i class="bi bi-save"></i> Guardar textos</button>
                </form>
            </div></div>

            @include('admin.portada._fotos', ['tipo' => 'acerca', 'fotos' => $fotosAcerca, 'titulo' => 'Fotografías de "Acerca de nosotros"', 'conEnlace' => false])
        </div>

        {{-- ================= REDES SOCIALES ================= --}}
        <div class="tab-pane fade" id="redes" role="tabpanel">
            <div class="card mb-3"><div class="card-body">
                <h5>Enlaces</h5>
                <form action="{{ route('admin.portada.guardar', 'redes') }}" method="POST">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        @foreach ($redesLista as $clave => [$nombre, $icono])
                            <div class="col-md-6">
                                <label for="red-{{ $clave }}" class="form-label"><i class="bi {{ $icono }}"></i> {{ $nombre }}</label>
                                <input type="url" name="{{ $clave }}" id="red-{{ $clave }}" class="form-control" placeholder="https://..." value="{{ old($clave, $redes[$clave] ?? '') }}">
                                @error($clave) <small class="text-danger">{{ $message }}</small> @enderror
                            </div>
                        @endforeach
                    </div>
                    <button class="btn btn-primary mt-3" type="submit"><i class="bi bi-save"></i> Guardar enlaces</button>
                </form>
            </div></div>

            @include('admin.portada._fotos', ['tipo' => 'redes', 'fotos' => $fotosRedes, 'titulo' => 'Galería de publicaciones', 'conEnlace' => true])
        </div>
    </div>

    @include('admin.portada._ordenable')
    <script>
        // Abre la pestaña indicada en la dirección (#acerca, #redes, ...) para volver donde se estaba
        (function () {
            var hash = location.hash.replace('#', '');
            var boton = hash && document.getElementById('tab-' + hash);
            if (boton && window.bootstrap) { bootstrap.Tab.getOrCreateInstance(boton).show(); }
        })();
    </script>
@endsection
