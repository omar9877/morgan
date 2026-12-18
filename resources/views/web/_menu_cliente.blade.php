{{-- Menú lateral del cliente. Requiere: $ajuste y $activo (perfil | pedidos | recibos | avisos | favoritos | direcciones | configuracion) --}}
@php
    $usuarioMenu = Auth::user();
    $sinLeer = $usuarioMenu->avisos()->whereNull('leido_at')->count();
@endphp
@push('estilos')
    <link href="{{ asset('/assets/css/cliente.css') }}" rel="stylesheet">
@endpush

<div class="mobile-menu d-lg-none mb-4">
    <button class="mobile-menu-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#profileMenu">
        <i class="bi bi-grid"></i>
        <span>Menú</span>
        @if ($sinLeer)<span class="badge bg-danger">{{ $sinLeer }}</span>@endif
    </button>
</div>

<div class="profile-menu collapse d-lg-block" id="profileMenu">
    <div class="user-info">
        <div class="user-avatar">
            @if ($usuarioMenu->fotoUrl())
                <img src="{{ $usuarioMenu->fotoUrl() }}" alt="Foto de {{ $usuarioMenu->name }}" loading="lazy">
            @else
                <span class="cl-avatar">{{ $usuarioMenu->iniciales() }}</span>
            @endif
            <span class="status-badge"><i class="bi bi-shield-check"></i></span>
        </div>
        <h4>{{ $usuarioMenu->name }}</h4>
        <div class="user-status">
            <i class="bi bi-envelope"></i>
            <span>{{ $usuarioMenu->email }}</span>
        </div>
    </div>

    <nav class="menu-nav">
        <ul class="nav flex-column">
            @foreach ([
                'perfil' => ['Mi panel', 'bi-person-circle', url('/dashboard')],
                'pedidos' => ['Mis pedidos', 'bi-bag-check', url('/mis-pedidos')],
                'recibos' => ['Mis recibos', 'bi-receipt', url('/mis-recibos')],
                'avisos' => ['Notificaciones', 'bi-bell', url('/notificaciones')],
                'favoritos' => ['Mis favoritos', 'bi-heart', url('/dashboard') . '#favoritos'],
                'direcciones' => ['Mis direcciones', 'bi-geo-alt', url('/mis-direcciones')],
                'configuracion' => ['Configuración', 'bi-gear', url('/configuracion')],
            ] as $clave => [$etiqueta, $icono, $enlace])
                <li class="nav-item">
                    <a class="nav-link {{ ($activo ?? '') === $clave ? 'active' : '' }}" href="{{ $enlace }}" {{ $clave === 'favoritos' ? 'data-ir-favoritos' : '' }}>
                        <i class="bi {{ $icono }}"></i>
                        <span>{{ $etiqueta }}</span>
                        @if ($clave === 'avisos' && $sinLeer)<span class="badge bg-danger ms-auto">{{ $sinLeer }}</span>@endif
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="menu-footer">
            <a href="{{ route('web.como_comprar') }}" class="help-link">
                <i class="bi bi-question-circle"></i>
                <span>Cómo comprar</span>
            </a>
            <a href="#" class="logout-link"
                onclick="event.preventDefault(); document.getElementById('logout-form-cliente').submit();">
                <i class="bi bi-box-arrow-right"></i>
                <span>Cerrar sesión</span>
            </a>
            <form id="logout-form-cliente" method="POST" action="{{ route('logout') }}" class="d-none">
                @csrf
            </form>
        </div>
    </nav>
</div>
