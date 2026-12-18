@extends('layouts.web')

@section('content')
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0">Lugares donde realizamos envíos</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li class="current">Lugares de envío</li>
                </ol>
            </nav>
        </div>
    </div>

    <section class="section">
        <div class="container" data-aos="fade-up">
            <p class="lead text-center mb-5">
                Enviamos a todo Bolivia por encomienda. Elegimos junto contigo el medio que más te convenga según tu destino.
            </p>

            {{-- Solo los medios que tienen su propia vista; cada tarjeta completa es el enlace --}}
            <div class="row g-4 mb-5">
                @foreach (collect($medios)->filter(fn ($medio) => isset($medio['ruta'])) as $medio)
                    <div class="col-lg-3 col-md-6">
                        <a href="{{ route($medio['ruta'], isset($medio['ruta_param']) ? [$medio['ruta_param']] : []) }}" class="st-medio">
                            <div class="card h-100 text-center shadow-sm">
                                <div class="card-body">
                                    <i class="bi {{ $medio['icono'] }} fs-1"></i>
                                    <h5 class="mt-2">{{ $medio['nombre'] }}</h5>
                                    <p class="text-muted small mb-0">{{ $medio['descripcion'] }}</p>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>

            <h3 class="mb-3">Destinos por departamento</h3>
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Departamento</th>
                            <th>Ciudad de entrega</th>
                            <th>Medios disponibles</th>
                            <th>Tiempo referencial</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($departamentos as $nombre => $destino)
                            <tr>
                                <td class="fw-semibold">{{ $nombre }}</td>
                                <td>{{ $destino['ciudad'] }}</td>
                                <td>
                                    @foreach ($destino['medios'] as $clave)
                                        <span class="badge bg-secondary me-1">{{ $medios[$clave]['nombre'] ?? $clave }}</span>
                                    @endforeach
                                </td>
                                <td>{{ $destino['tiempo'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="alert alert-info mt-4">
                <i class="bi bi-info-circle"></i>
                Los tiempos son referenciales y empiezan a contar desde que confirmamos tu pago. El costo del flete depende del
                destino y lo coordinamos contigo antes de despachar. La entrega a domicilio tiene un costo adicional según tu zona. Cuando enviemos tu pedido te daremos el código de guía.
                @if ($ajuste && $ajuste->whatsappUrl())
                    <a href="{{ $ajuste->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="alert-link">Consúltanos por WhatsApp</a>.
                @endif
            </div>
        </div>
    </section>
@endsection
