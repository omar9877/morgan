{{-- Favoritos dentro del panel del cliente. Requiere: $favoritos (con producto.imagenes) y $ajuste --}}
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div>
        <h3 class="mb-0">Mis favoritos</h3>
        <p class="text-muted mb-0">Los productos que guardaste. Agrégalos al carrito cuando quieras.</p>
    </div>
    <a href="{{ route('web.productos') }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-plus-lg"></i> Buscar más productos</a>
</div>

@if ($favoritos->isEmpty())
    <div class="fav-vacio">
        <i class="bi bi-heart"></i>
        <h4 class="mt-2 mb-1">Todavía no guardaste favoritos</h4>
        <p class="text-muted mb-3">Toca el corazón en cualquier producto y aparecerá aquí.</p>
        <a href="{{ route('web.productos') }}" class="btn btn-dark">Ver productos</a>
    </div>
@else
    <div class="fav-grid">
        @foreach ($favoritos as $favorito)
            @php
                $producto = $favorito->producto;
                $imagen = $producto->imagenes->first()->imagen ?? '';
                $agotado = $producto->stock <= 0;
            @endphp
            <article class="fav-card">
                <div class="foto">
                    <a href="{{ url('/producto/' . $producto->id) }}" tabindex="-1" aria-hidden="true">
                        <img src="{{ asset('storage/' . $imagen) }}" alt="" loading="lazy">
                    </a>
                    <form action="{{ url('/favorito/' . $favorito->id) }}" method="post" class="form-quitar-favorito" data-nombre="{{ $producto->nombre }}">
                        @csrf
                        @method('DELETE')
                        <button class="quitar" type="submit" aria-label="Quitar {{ $producto->nombre }} de favoritos" title="Quitar de favoritos">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                    <span class="stock {{ $agotado ? 'agotado' : '' }}">{{ $agotado ? 'Agotado' : $producto->stock . ' disponibles' }}</span>
                </div>
                <div class="cuerpo">
                    <h4><a href="{{ url('/producto/' . $producto->id) }}">{{ $producto->nombre }}</a></h4>
                    <div>@include('web._estrellas')</div>
                    <div class="precio">@include('web._precio')</div>
                    <form action="{{ url('/carrito/agregar') }}" method="post">
                        @csrf
                        <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                        <input type="hidden" name="cantidad" value="1">
                        <button class="btn btn-dark w-100" @disabled($agotado)>
                            <i class="bi bi-bag-plus"></i> {{ $agotado ? 'Agotado' : 'Agregar al carrito' }}
                        </button>
                    </form>
                </div>
            </article>
        @endforeach
    </div>
@endif
