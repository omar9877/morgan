@if (count($acerca['bloques']) || $acerca['fotos']->isNotEmpty())
    @php $fotosAcerca = $acerca['fotos']->take(3); @endphp
    <section class="portada-seccion" aria-labelledby="titulo-acerca">
        <div class="container-fluid container-xl">
            <div class="acerca {{ $fotosAcerca->isEmpty() ? 'acerca--solo-texto' : '' }}">
                @if ($fotosAcerca->isNotEmpty())
                    <div class="acerca__fotos acerca__fotos--{{ $fotosAcerca->count() }}">
                        @foreach ($fotosAcerca as $foto)
                            <img src="{{ $foto->url() }}" alt="{{ $foto->descripcion ?: 'Fotografía de ' . $ajuste->nombre }}" loading="lazy" class="acerca__foto acerca__foto--{{ $loop->iteration }}">
                        @endforeach
                    </div>
                @endif
                <div class="acerca__texto">
                    <h2 id="titulo-acerca">Acerca de {{ $ajuste->nombre }}</h2>
                    @foreach ($acerca['bloques'] as $bloque)
                        <h3>{{ $bloque['titulo'] }}</h3>
                        <p>{!! nl2br(e($bloque['texto'])) !!}</p>
                    @endforeach
                </div>
            </div>
            @if ($acerca['fotos']->count() > 3)
                <ul class="galeria">
                    @foreach ($acerca['fotos']->slice(3) as $foto)
                        <li><img src="{{ $foto->url() }}" alt="{{ $foto->descripcion ?: 'Fotografía de ' . $ajuste->nombre }}" loading="lazy"></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endif
