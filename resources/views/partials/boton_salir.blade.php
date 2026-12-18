{{-- Boton de cerrar sesion SIEMPRE visible (fijo en pantalla, no se desliza con la pagina). Para todos los usuarios y apartados. --}}
@auth
    <form method="POST" action="{{ request()->is('admin*') || request()->is('home') ? route('admin.logout') : route('logout') }}" class="boton-salir-fijo" id="logout-form-fijo">
        @csrf
        <button type="submit" title="Cerrar sesión" aria-label="Cerrar sesión">
            <i class="bi bi-box-arrow-right"></i><span>Cerrar sesión</span>
        </button>
    </form>
@endauth
