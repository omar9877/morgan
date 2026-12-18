@if (count($redes['enlaces']) || $redes['fotos']->isNotEmpty())
    <section class="portada-seccion" aria-labelledby="titulo-redes">
        <div class="container-fluid container-xl">
            <div class="seccion-cab"><h2 id="titulo-redes">Síguenos en redes</h2></div>
            @if (count($redes['enlaces']))
                <ul class="redes">
                    @foreach ($redes['enlaces'] as $red)
                        <li><a href="{{ $red['url'] }}" target="_blank" rel="noopener noreferrer" class="red"><i class="bi {{ $red['icono'] }}" aria-hidden="true"></i> {{ $red['nombre'] }}</a></li>
                    @endforeach
                </ul>
            @endif
            @if ($redes['fotos']->isNotEmpty())
                <ul class="galeria">
                    @foreach ($redes['fotos']->take(8) as $foto)
                        <li>
                            @if ($foto->enlace)
                                <a href="{{ $foto->enlace }}" target="_blank" rel="noopener noreferrer"><img src="{{ $foto->url() }}" alt="{{ $foto->descripcion ?: 'Publicación en redes' }}" loading="lazy"></a>
                            @else
                                <img src="{{ $foto->url() }}" alt="{{ $foto->descripcion ?: 'Publicación en redes' }}" loading="lazy">
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endif
