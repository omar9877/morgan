<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo', 'Panel')</title>
    
    
    
    @include('partials.favicon')
    


    <link rel="stylesheet" href="{{ asset('assets/compiled/css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/compiled/css/app-dark.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/static/css/pages/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/moto.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/strike-admin.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/strike-paleta.css') }}?v=3">
    <link rel="preload" href="{{ asset('assets/fonts/saira-condensed-latin-800-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('assets/fonts/inter-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>

<script>
      /* Lee los colores del sistema de diseño (strike-paleta.css) para gráficos y alertas */
      window.ssColor = function (n) { return getComputedStyle(document.documentElement).getPropertyValue('--ss-' + n).trim(); };
      window.ssAlpha = function (n, a) { var h = window.ssColor(n).replace('#', ''); if (h.length === 3) { h = h.replace(/./g, '$&$&'); } var v = parseInt(h, 16); return 'rgba(' + (v >> 16 & 255) + ',' + (v >> 8 & 255) + ',' + (v & 255) + ',' + a + ')'; };
    </script>
<script>
      /* Tablas "apilables": en celular cada fila se muestra como tarjeta con su título de columna */
      document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('table.table-apilar').forEach(function (t) {
          var h = [].map.call(t.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
          t.querySelectorAll('tbody tr').forEach(function (tr) {
            [].forEach.call(tr.children, function (td, i) {
              if (td.tagName === 'TD' && h[i] && !td.hasAttribute('data-label')) { td.setAttribute('data-label', h[i]); }
            });
          });
        });
      });
    </script>
<link rel="stylesheet" href="{{ asset('assets/css/movil.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/morgan-ui.css') }}?v=2">
</head>

<body>
    <a class="skip-link" href="#main">Saltar al contenido</a>
    <script src="{{ asset('assets/static/js/initTheme.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <div id="app">
        <div id="sidebar">
            <div class="sidebar-wrapper active">
    <div class="sidebar-header position-relative">
        <div class="d-flex justify-content-between align-items-center">
            <div class="logo">
                <a href="{{ url('/admin') }}">
           
                    @include('partials.marca')
                </a>
            </div>
            <div class="theme-toggle d-flex gap-2  align-items-center mt-2">
                <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" aria-hidden="true"
                    role="img" class="iconify iconify--system-uicons" width="20" height="20"
                    preserveAspectRatio="xMidYMid meet" viewBox="0 0 21 21">
                    <g fill="none" fill-rule="evenodd" stroke="currentColor" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path
                            d="M10.5 14.5c2.219 0 4-1.763 4-3.982a4.003 4.003 0 0 0-4-4.018c-2.219 0-4 1.781-4 4c0 2.219 1.781 4 4 4zM4.136 4.136L5.55 5.55m9.9 9.9l1.414 1.414M1.5 10.5h2m14 0h2M4.135 16.863L5.55 15.45m9.899-9.9l1.414-1.415M10.5 19.5v-2m0-14v-2"
                            opacity=".3"></path>
                        <g transform="translate(-210 -1)">
                            <path d="M220.5 2.5v2m6.5.5l-1.5 1.5"></path>
                            <circle cx="220.5" cy="11.5" r="4"></circle>
                            <path d="m214 5l1.5 1.5m5 14v-2m6.5-.5l-1.5-1.5M214 18l1.5-1.5m-4-5h2m14 0h2"></path>
                        </g>
                    </g>
                </svg>
                <div class="form-check form-switch fs-6">
                    <input class="form-check-input  me-0" type="checkbox" aria-label="Cambiar entre modo claro y oscuro" id="toggle-dark" style="cursor: pointer">
                    <label class="form-check-label"></label>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" aria-hidden="true"
                    role="img" class="iconify iconify--mdi" width="20" height="20" preserveAspectRatio="xMidYMid meet"
                    viewBox="0 0 24 24">
                    <path fill="currentColor"
                        d="m17.75 4.09l-2.53 1.94l.91 3.06l-2.63-1.81l-2.63 1.81l.91-3.06l-2.53-1.94L12.44 4l1.06-3l1.06 3l3.19.09m3.5 6.91l-1.64 1.25l.59 1.98l-1.7-1.17l-1.7 1.17l.59-1.98L15.75 11l2.06-.05L18.5 9l.69 1.95l2.06.05m-2.28 4.95c.83-.08 1.72 1.1 1.19 1.85c-.32.45-.66.87-1.08 1.27C15.17 23 8.84 23 4.94 19.07c-3.91-3.9-3.91-10.24 0-14.14c.4-.4.82-.76 1.27-1.08c.75-.53 1.93.36 1.85 1.19c-.27 2.86.69 5.83 2.89 8.02a9.96 9.96 0 0 0 8.02 2.89m-1.64 2.02a12.08 12.08 0 0 1-7.8-3.47c-2.17-2.19-3.33-5-3.49-7.82c-2.81 3.14-2.7 7.96.31 10.98c3.02 3.01 7.84 3.12 10.98.31Z">
                    </path>
                </svg>
            </div>
            <div class="sidebar-toggler  x">
                <a href="#" class="sidebar-hide d-xl-none d-block"><i class="bi bi-x bi-middle"></i></a>
            </div>
        </div>
    </div>
    <div class="sidebar-menu">
        <ul class="menu">
            @php
                $secciones = [
                    'Menu' => [
                        ['/admin', 'bi-house-fill', 'Inicio', 'admin', null, true],
                        ['/admin/alertas', 'bi-bell', 'Alertas', 'admin/alertas*', 'alertas.ver', false],
                    ],
                    'Inventario' => [
                        ['/admin/inventario', 'bi-boxes', 'Inventario', 'admin/inventario', 'inventario.ver', false],
                        ['/admin/inventario/movimientos', 'bi-arrow-left-right', 'Movimientos', 'admin/inventario/movimientos', 'inventario.ver', false],
                        ['/admin/productos', 'bi-box-seam', 'Productos', 'admin/producto*', 'productos.gestionar', false],
                        ['/admin/categorias', 'bi-tags', 'Categorías', 'admin/categoria*', 'categorias.gestionar', false],
                    ],
                    'Ventas' => [
                        ['/admin/pedidos', 'bi-receipt', 'Pedidos', 'admin/pedido*', 'pedidos.gestionar', false],
                        ['/admin/envios', 'bi-truck-flatbed', 'Envíos y entregas', 'admin/envios*', 'envios.gestionar', false],
                        ['/admin/recibos', 'bi-file-earmark-text', 'Recibos', 'admin/recibo*', 'recibos.ver', false],
                        ['/admin/ventas/mostrador', 'bi-cash-coin', 'Venta de mostrador', 'admin/ventas*', 'ventas.registrar', false],
                        ['/admin/devoluciones', 'bi-arrow-return-left', 'Devoluciones', 'admin/devoluciones*', 'devoluciones.gestionar', false],
                        ['/admin/promociones', 'bi-tag-fill', 'Descuentos y promociones', 'admin/promocion*', 'promociones.gestionar', false],
                        ['/admin/cupones', 'bi-ticket-perforated', 'Cupones', 'admin/cupon*', 'promociones.gestionar', false],
                    ],
                    'Compras' => [
                        ['/admin/proveedores', 'bi-truck', 'Proveedores', 'admin/proveedor*', 'proveedores.gestionar', false],
                        ['/admin/compras', 'bi-bag-plus', 'Compras', 'admin/compra*', 'compras.gestionar', false],
                        ['/admin/periodos', 'bi-cash-stack', 'Gastos por período', 'admin/periodo*', 'compras.gestionar', false],
                    ],
                    'Finanzas y análisis' => [
                        ['/admin/finanzas', 'bi-wallet2', 'Finanzas', 'admin/finanzas*', 'finanzas.ver', false],
                        ['/admin/conciliacion', 'bi-patch-check', 'Conciliación de pagos', 'admin/conciliacion*', 'finanzas.ver', false],
                        ['/admin/cierres-caja', 'bi-calculator', 'Cierre de caja', 'admin/cierres-caja*', 'finanzas.ver', false],
                        ['/admin/estadisticas', 'bi-graph-up-arrow', 'Estadísticas', 'admin/estadisticas*', 'estadisticas.ver', false],
                        ['/admin/geografia', 'bi-geo-alt', 'Geografía de clientes', 'admin/geografia*', 'estadisticas.ver', false],
                        ['/admin/simulacion', 'bi-cpu', 'Simulación (datos ficticios)', 'admin/simulacion*', 'simulacion.gestionar', false],
                        ['/admin/reportes', 'bi-file-earmark-spreadsheet', 'Reportes', 'admin/reportes*', 'reportes.ver', false],
                        ['/admin/bitacora', 'bi-journal-text', 'Bitácora', 'admin/bitacora*', 'bitacora.ver', false],
                    ],
                    'Sistema' => [
                        ['/admin/roles', 'bi-shield-check', 'Roles', 'admin/rol*', 'roles.gestionar', false],
                        ['/admin/portada', 'bi-layout-text-window-reverse', 'Personalización de portada', 'admin/portada*', 'portada.gestionar', false],
                        ['/admin/banners', 'bi-images', 'Banners', 'admin/banner*', 'portada.gestionar', false],
                        ['/admin/usuarios', 'bi-person-add', 'Usuarios', 'admin/usuario*', 'usuarios.gestionar', false],
                        ['/admin/respaldos', 'bi-hdd-fill', 'Respaldos', 'admin/respaldos*', 'respaldos.gestionar', false],
                    ],
                ];
            @endphp

            @foreach ($secciones as $titulo => $items)
                @php
                    $visibles = array_filter($items, fn ($i) => $i[4] === null || auth()->user()->can($i[4]));
                @endphp
                @if (count($visibles))
                    <li class="sidebar-title">{{ $titulo }}</li>
                    @foreach ($visibles as [$ruta, $icono, $etiqueta, $patron, $permiso, $exacto])
                        <li class="sidebar-item {{ ($exacto ? request()->is(ltrim($ruta, '/')) || request()->is('home') : request()->is($patron)) ? 'active' : '' }}">
                            <a href="{{ url($ruta) }}" class="sidebar-link">
                                <i class="bi {{ $icono }}"></i>
                                <span>{{ $etiqueta }}</span>
                                @if ($ruta === '/admin/alertas' && ($alertas_sin_leer ?? 0) > 0)
                                    <span class="badge {{ ($alertas_urgentes ?? 0) > 0 ? 'bg-danger' : 'bg-warning text-dark' }} ms-2">{{ $alertas_sin_leer }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                @endif
            @endforeach

            @can('ajustes.gestionar')
            <li class="sidebar-title">Ajustes</li>
            
            <li
                class="sidebar-item{{ request()->is('admin/ajustes*') ? ' active' : '' }} ">
                <a href="{{ url( '/admin/ajustes') }}" class='sidebar-link'>
                    <i class="bi bi-gear-fill"></i>
                    <span>Configuración</span>
                </a>
                

            </li>
            @endcan

            <li class="sidebar-item has-sub">
    <a href="#" class="sidebar-link">
        <i class="bi bi-person-circle"></i>
        <span>{{ Auth::user()->name}}</span>
    </a>

    <ul class="submenu">

        <li class="submenu-item">
            <a href="{{ route('admin.logout') }}" 
               class="submenu-link"
               onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                Cerrar sesión
            </a>

            <form id="logout-form" 
                  action="{{ route('admin.logout') }}" 
                  method="POST" 
                  style="display: none;">
                @csrf
                @method('POST')
            </form>
        </li>

    </ul>
</li>
            
        </ul>
    </div>
</div>
        </div>
        <div id="main">
            <header class="mb-3">
                <a href="#" class="burger-btn d-block d-xl-none">
                    <i class="bi bi-justify fs-3"></i>
                </a>
            </header>
            
<div class="page-heading">
    <h3></h3>
</div> 
<div class="page-content"> 
    @yield('content')
</div>

           {{--  <footer>
    <div class="footer clearfix mb-0 text-muted">
        <div class="float-start">
            <p>2023 &copy; {{ \App\Models\Ajuste::first()->nombre ?? config('app.name') }}</p>
        </div>
        <div class="float-end">
            <p>Crafted with <span class="text-danger"><i class="bi bi-heart-fill icon-mid"></i></span>
                by <a href="https://saugi.me">Saugi</a></p>
        </div>
    </div>
</footer> --}}
        </div>
    </div>
    @include('partials.boton_salir')
    <script>
        // Las tablas anchas se deslizan solas en el celular en vez de apretar la pantalla
        document.querySelectorAll('table.table').forEach(function (t) {
            if (!t.closest('.table-responsive')) {
                var w = document.createElement('div');
                w.className = 'table-responsive';
                t.parentNode.insertBefore(w, t);
                w.appendChild(t);
            }
        });
    </script>
    <script src="{{ url('/assets/static/js/components/dark.js') }}"></script>
    <script src="{{ url('/assets/extensions/perfect-scrollbar/perfect-scrollbar.min.js') }}"></script>
    
    
    <script src="{{ url('/assets/compiled/js/app.js') }}"></script>
    

    
<!-- Need: Apexcharts -->
    <script src="{{ url('/assets/extensions/apexcharts/apexcharts.min.js') }}"></script>
    <script src="{{ url('/assets/static/js/pages/dashboard.js') }}"></script>

    @include('partials.validaciones')

    <script src="{{ asset('assets/js/auto-imagen.js') }}"></script>
    <script src="{{ asset('assets/js/strike-ui.js') }}"></script>
    @stack('scripts')

    @if ( ($mensaje = Session::get('mensaje')) && ($icono = Session::get('icono')) )
        <script>
        Swal.fire({
            position: "center",
            icon: @json($icono),
            title: @json($mensaje),
            showConfirmButton: false,
            timer: 4000
            });
        </script>
    @endif
    


</body>

</html>