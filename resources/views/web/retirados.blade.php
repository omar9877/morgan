@extends('layouts.web')

@section('content')
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0">Productos retirados y agotados</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li><a href="{{ route('web.productos') }}">Productos</a></li>
                    <li class="current">Retirados y agotados</li>
                </ol>
            </nav>
        </div>
    </div>

    <section class="best-sellers section">
        <div class="container" data-aos="fade-up">
            <p class="text-muted">
                Aquí están los productos que ya no se pueden comprar: los <strong>agotados</strong> (se acabó el stock)
                y los <strong>retirados</strong> (ya no los vendemos). Si buscas alguno, escríbenos y vemos si podemos conseguirlo.
                @if ($ajuste && $ajuste->whatsappUrl())
                    <a href="{{ $ajuste->whatsappUrl() }}" target="_blank" rel="noopener noreferrer">Consultar por WhatsApp</a>.
                @endif
            </p>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div class="d-flex flex-wrap gap-2">
                    @foreach ([null => 'Todos', 'agotado' => 'Agotados', 'retirado' => 'Retirados'] as $valor => $titulo)
                        <a href="{{ request()->fullUrlWithQuery(['estado' => $valor, 'page' => null]) }}"
                            class="btn btn-sm {{ ($estado ?? null) === $valor ? 'btn-dark' : 'btn-outline-dark' }}">{{ $titulo }}</a>
                    @endforeach
                </div>
                <form method="GET" class="d-flex gap-2">
                    @if ($estado)<input type="hidden" name="estado" value="{{ $estado }}">@endif
                    <input type="search" name="q" value="{{ $buscar }}" class="form-control form-control-sm" placeholder="Buscar..." maxlength="60" aria-label="Buscar en retirados y agotados">
                    <button class="btn btn-sm btn-dark" type="submit"><i class="bi bi-search"></i></button>
                </form>
            </div>

            <div class="row g-5">
                @forelse ($productos as $producto)
                    @include('web._tarjeta_retirado')
                @empty
                    <div class="col-12">
                        <div class="alert alert-info text-center" role="alert">
                            No hay productos retirados ni agotados {{ $buscar !== '' ? 'que coincidan con tu búsqueda' : 'por ahora' }}.
                            <a href="{{ route('web.productos') }}" class="alert-link">Ver productos disponibles</a>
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
        </div>
    </section>
@endsection
