@extends('layouts.web')

@section('content')
    <div class="page-title light-background">
        <div class="container d-lg-flex justify-content-between align-items-center">
            <h1 class="mb-2 mb-lg-0">Notificaciones</h1>
            <nav class="breadcrumbs">
                <ol>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li class="current">Notificaciones</li>
                </ol>
            </nav>
        </div>
    </div>

    <section id="account" class="account section">
        <div class="container" data-aos="fade-up" data-aos-delay="100">
            <div class="row g-4">
                <div class="col-lg-3">@include('web._menu_cliente', ['activo' => 'avisos'])</div>

                <div class="col-lg-9">
                    <div class="cl-card">
                        <div class="cl-head">
                            <h5>Tus avisos @if ($sinLeer)<span class="badge bg-danger">{{ $sinLeer }} nuevos</span>@endif</h5>
                            @if ($sinLeer)
                                <form method="POST" action="{{ route('web.avisos.leer_todas') }}">@csrf
                                    <button class="btn btn-sm btn-outline-dark">Marcar todas como leídas</button></form>
                            @endif
                        </div>
                        <div class="cl-body">
                            @forelse ($avisos as $aviso)
                                <a href="{{ route('web.avisos.abrir', $aviso->id) }}" class="cl-aviso {{ $aviso->leido_at ? '' : 'nuevo' }}">
                                    <span class="ico"><i class="bi {{ $aviso->icono() }}"></i></span>
                                    <span>
                                        <strong class="d-block">{{ $aviso->titulo }}</strong>
                                        @if ($aviso->mensaje)<span class="small text-muted">{{ $aviso->mensaje }}</span>@endif
                                        <small class="d-block">{{ $aviso->created_at->format('d/m/Y H:i') }}</small>
                                    </span>
                                </a>
                            @empty
                                <div class="cl-vacio"><i class="bi bi-bell"></i>No tienes notificaciones todavía.</div>
                            @endforelse
                        </div>
                    </div>
                    @if ($avisos->hasPages())<div class="d-flex justify-content-center mt-4">{{ $avisos->links('pagination::bootstrap-5') }}</div>@endif
                </div>
            </div>
        </div>
    </section>
@endsection
