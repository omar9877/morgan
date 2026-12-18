{{-- Beneficios escritos por el administrador; no hay textos por defecto. --}}
@if (count($beneficios))
    <section class="portada-seccion" aria-labelledby="titulo-beneficios">
        <div class="container-fluid container-xl">
            <div class="seccion-cab"><h2 id="titulo-beneficios">Comprar con nosotros</h2></div>
            <ul class="beneficios">
                @foreach ($beneficios as $beneficio)
                    <li class="beneficio">
                        <span class="beneficio__icono"><i class="bi {{ $beneficio['icono'] }}" aria-hidden="true"></i></span>
                        <span>
                            <strong class="beneficio__titulo">{{ $beneficio['titulo'] }}</strong>
                            @if (filled($beneficio['texto'] ?? null)) <span class="beneficio__texto">{{ $beneficio['texto'] }}</span> @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
