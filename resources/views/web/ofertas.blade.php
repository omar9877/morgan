@extends('layouts.web')

@section('content')
    @php $esPromo = $clase === 'promocion'; @endphp
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0"><i class="bi {{ $esPromo ? 'bi-stars' : 'bi-tag-fill' }}" style="color:var(--c-terracota)"></i> {{ $titulo }}</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li class="current">{{ $titulo }}</li>
                </ol>
            </nav>
        </div>
    </div>

    <section id="ofertas" class="best-sellers section">
        <div class="container" data-aos="fade-up">

            {{-- Pestañas: descuentos / promociones --}}
            <div class="d-flex flex-wrap gap-2 mb-3">
                <a href="{{ route('web.descuentos') }}" class="chip-oferta {{ ! $esPromo ? 'activa' : '' }}"><i class="bi bi-tag-fill"></i> Descuentos</a>
                <a href="{{ route('web.promociones') }}" class="chip-oferta {{ $esPromo ? 'activa' : '' }}"><i class="bi bi-stars"></i> Promociones</a>
            </div>

            {{-- Campañas vigentes --}}
            @if ($vigentes->isNotEmpty())
                <div class="franja-ofertas mb-4">
                    <h3 class="h5 mb-3 position-relative" style="z-index:1">{{ $esPromo ? 'Promociones activas' : 'Descuentos activos' }}</h3>
                    <div class="d-flex flex-wrap gap-2 position-relative" style="z-index:1">
                        <a href="{{ request()->url() }}" class="chip-oferta {{ ! $promocionActual ? 'activa' : '' }}">Todas</a>
                        @foreach ($vigentes as $v)
                            <a href="{{ request()->url() }}?promocion={{ $v->id }}" class="chip-oferta {{ $promocionActual === $v->id ? 'activa' : '' }}">
                                {{ $v->nombre }} <strong>{{ $v->etiqueta($ajuste->divisa) }}</strong>
                                @if ($v->fecha_fin)<small>hasta {{ $v->fecha_fin->format('d/m') }}</small>@endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <p class="mb-0 text-muted">
                    @if ($productos->total())
                        {{ $productos->total() }} {{ $productos->total() === 1 ? 'producto' : 'productos' }} con {{ $esPromo ? 'promoción' : 'descuento' }}. Los precios ya incluyen la rebaja.
                    @endif
                </p>
                <form method="GET" class="d-flex align-items-center gap-2">
                    @if ($promocionActual)<input type="hidden" name="promocion" value="{{ $promocionActual }}">@endif
                    <label for="orden" class="small text-muted mb-0">Ordenar por</label>
                    <select name="orden" id="orden" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach (['recientes' => 'Más recientes', 'precio_asc' => 'Precio: menor a mayor', 'precio_desc' => 'Precio: mayor a menor', 'nombre' => 'Nombre (A-Z)'] as $valor => $etiqueta)
                            <option value="{{ $valor }}" @selected(request('orden', 'recientes') === $valor)>{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="row g-5">
                @forelse ($productos as $producto)
                    @include('web._tarjeta_producto')
                @empty
                    <div class="col-12">
                        <div class="alert alert-info text-center" role="alert">
                            Por ahora no hay productos con {{ $esPromo ? 'promoción' : 'descuento' }}.
                            <a href="{{ route('web.productos') }}" class="alert-link">Ver todos los productos</a>
                        </div>
                    </div>
                @endforelse
            </div>

            @if ($productos->hasPages())
                <div class="d-flex justify-content-between align-items-center mt-5 flex-wrap gap-2">
                    <div class="text-muted">Mostrando {{ $productos->firstItem() }} a {{ $productos->lastItem() }} de {{ $productos->total() }} productos</div>
                    <div>{{ $productos->links('pagination::bootstrap-4') }}</div>
                </div>
            @endif

            <p class="text-center text-muted small mt-5 mb-0">
                ¿Tienes un código de descuento? Escríbelo en tu <a href="{{ url('/carrito') }}">carrito</a> antes de pagar.
            </p>
        </div>
    </section>
@endsection
