{{-- Ícono de la pestaña = logo de Ajustes. Mismo ícono en la tienda, el login y el panel. --}}
@php $__fv = \App\Http\Controllers\FaviconController::version(); @endphp
@if ($__fv !== '0')
    <link rel="icon" type="image/png" href="{{ url('/logo-icono') }}?v={{ $__fv }}">
    <link rel="shortcut icon" type="image/png" href="{{ url('/logo-icono') }}?v={{ $__fv }}">
    <link rel="apple-touch-icon" href="{{ url('/logo-icono') }}?v={{ $__fv }}">
@endif
