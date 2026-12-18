@extends('layouts.admin')

@section('titulo', 'Respaldos')

@section('content')
    <h2 class="mb-3">Respaldos de la base de datos</h2>

    @unless ($soportado)
        <div class="alert alert-warning">Esta pantalla funciona con MySQL / MariaDB. Tu base actual no es compatible.</div>
    @endunless

    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0">Crear respaldo ahora</h5></div>
                <div class="card-body">
                    <p class="text-muted">Guarda una copia completa de la base de datos (productos, ventas, usuarios, finanzas).</p>
                    <form method="POST" action="{{ url('/admin/respaldos/crear') }}">
                        @csrf
                        <button class="btn btn-primary" @disabled(! $soportado)><i class="bi bi-hdd-fill"></i> Crear respaldo</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0">Subir un respaldo</h5></div>
                <div class="card-body">
                    <p class="text-muted">Sube el archivo <strong>.sql</strong> que exportas de tu base de datos (phpMyAdmin u otro) o un <strong>.sql.gz</strong> descargado de aquí. Se verifica antes de guardarlo y luego lo restauras desde la lista.</p>
                    <form method="POST" action="{{ url('/admin/respaldos/subir') }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2">
                        @csrf
                        <input type="file" name="archivo" accept=".sql,.gz" class="form-control" style="max-width:320px" required>
                        <button class="btn btn-outline-primary" @disabled(! $soportado)><i class="bi bi-upload"></i> Subir</button>
                    </form>
                    @error('archivo')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Respaldos guardados</h5></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr><th>Archivo</th><th>Fecha</th><th>Tamano</th><th class="text-end">Acciones</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($archivos as $a)
                            <tr>
                                <td>{{ $a['nombre'] }}</td>
                                <td>{{ $a['fecha'] }}</td>
                                <td>{{ $a['kb'] }} KB</td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ url('/admin/respaldos/' . $a['nombre'] . '/descargar') }}" class="btn btn-sm btn-success"><i class="bi bi-download"></i> Descargar</a>
                                    <form method="POST" action="{{ url('/admin/respaldos/' . $a['nombre'] . '/restaurar') }}" class="d-inline"
                                        onsubmit="var t = prompt('Esto REEMPLAZA los datos actuales por los de este respaldo. Antes se guarda una copia automatica.\n\nEscribe RESTAURAR para continuar:'); if (t !== 'RESTAURAR') { return false; } this.confirmacion.value = t; return true;">
                                        @csrf
                                        <input type="hidden" name="confirmacion" value="">
                                        <button class="btn btn-sm btn-warning" @disabled(! $soportado)><i class="bi bi-arrow-counterclockwise"></i> Restaurar</button>
                                    </form>
                                    <form method="POST" action="{{ url('/admin/respaldos/' . $a['nombre']) }}" class="d-inline" onsubmit="return confirm('Eliminar este respaldo?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">Todavia no hay respaldos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="text-muted small mt-3 mb-0">Las fotos de productos y comprobantes no van dentro del respaldo: viven en <code>storage/app/public</code>. Copia esa carpeta aparte si quieres todo.</p>
        </div>
    </div>
@endsection
