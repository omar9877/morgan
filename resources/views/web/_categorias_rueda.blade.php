{{-- Selector de categorías en círculos con foto. Variables: $categorias (con productos_count y foto) y $categoriaActual (o null) --}}
<nav class="rueda" aria-label="Categorías">
    <ul class="rueda__lista">
        <li>
            <a href="{{ route('web.productos') }}" class="rueda__item {{ $categoriaActual ? '' : 'is-activa' }}" @if (! $categoriaActual) aria-current="page" @endif>
                <span class="rueda__foto rueda__foto--todas"><i class="bi bi-grid-fill" aria-hidden="true"></i></span>
                <span class="rueda__nombre">Todas</span>
            </a>
        </li>
        @foreach ($categorias as $cat)
            @php $activa = $categoriaActual && $categoriaActual->id === $cat->id; @endphp
            <li>
                <a href="{{ route('web.categoria', $cat->slug) }}" class="rueda__item {{ $activa ? 'is-activa' : '' }} {{ $cat->productos_count == 0 ? 'rueda__item--vacia' : '' }}" @if ($activa) aria-current="page" @endif>
                    <span class="rueda__foto"><img src="{{ $cat->urlCirculo() }}" alt="" width="128" height="128" loading="lazy"></span>
                    <span class="rueda__nombre">{{ $cat->nombre }} <small class="rueda__cuenta">({{ $cat->productos_count }})</small></span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>
<script>
    // Deja a la vista la categoría activa cuando la lista es más ancha que la pantalla
    (function () {
        var activa = document.querySelector('.rueda__item.is-activa');
        if (activa && activa.scrollIntoView) { activa.scrollIntoView({ inline: 'center', block: 'nearest' }); }
    })();
</script>
