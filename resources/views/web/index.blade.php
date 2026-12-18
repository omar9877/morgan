@extends('layouts.web')

@section('content')
    @php
        $divisa = $ajuste->divisa ?? '';
        $descripcionTienda = trim((string) ($ajuste->descripcion ?? ''));
        $hayProductos = $ofertas->isNotEmpty() || $masVendidos->isNotEmpty() || $nuevos->isNotEmpty();
    @endphp

    {{-- Las secciones salen en el orden y con la visibilidad que se eligen en Admin > Personalización de portada.
         Cada una vive en resources/views/web/portada/_<clave>.blade.php y se oculta sola si no tiene contenido real. --}}
    @foreach ($secciones as $fila)
        @if ($fila['visible'])
            @include('web.portada._' . ($fila['clave']))
        @endif
    @endforeach

    @unless ($hayProductos || $banners->isNotEmpty())
        <section class="portada-vacia">
            <h2>Estamos preparando el catálogo</h2>
            <p>Todavía no hay productos disponibles. Vuelve pronto o escríbenos desde la página de contacto.</p>
            <a href="{{ route('web.contacto') }}" class="btn-portada btn-portada--primario">Ir a contacto</a>
        </section>
    @endunless
@endsection
