@extends('layouts.admin')

@section('content')
    <style>
        .desc-corta { max-width: 240px; min-width: 150px; word-break: break-word; }
    </style>
    <h1>Listado de productos</h1>
    <hr>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4>Productos registrados
                        <a href="{{ url('/admin/productos/create') }}" style="float:right" class="btn btn-primary"><i class="bi bi-plus"></i> Crear nuevo</a>
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <form action="{{ url('/admin/productos') }}" method="GET" class="mt-3">
                                <div class="input-group">
                                    <input type="text" name="buscar" class="form-control" placeholder="Buscar..." value="{{ $_REQUEST['buscar'] ?? '' }}">
                                    <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Buscar</button>
                                    @if (isset($_REQUEST['buscar']))
                                        <a href="{{ url('/admin/productos') }}" class="btn btn-success">
                                        <i class="bi bi-trash"></i> Limpiar</a>
                                    @endif
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="table-responsive"><table class="table table-bordered table-hover table-striped table-sm table-apilar">
                        <thead>
                           <tr>
                                <th>Nro</th>
                                <th>Foto</th>
                                <th>Categoría</th>
                                <th>Nombre</th>
                                <th>Código</th>
                                <th>Descripción corta</th>
                                <th>Precio de compra</th>
                                <th>Costo total</th>
                                <th>Precio de venta</th>
                                <th>Stock</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $nro = ($productos->currentPage() - 1) * $productos->perPage() + 1;
                            @endphp
                            @foreach ($productos as $producto)
                                <tr>
                                    <td style="text-align: center">{{ $nro++ }}</td>
                                    <td class="text-center" style="width:76px">
                                        <a href="{{ url('/admin/producto/' . $producto->id) }}" title="Ver {{ $producto->nombre }}">
                                            <img src="{{ $producto->urlImagen() }}" alt="{{ $producto->nombre }}" loading="lazy"
                                                style="width:56px;height:56px;object-fit:cover;border-radius:10px;border:1px solid var(--ss-border);background:var(--ss-surface)">
                                        </a>
                                    </td>
                                    <td>{{ $producto->categoria->nombre}}</td>
                                    <td>{{ $producto->nombre }}</td>
                                    <td>{{ $producto->codigo }}</td>
                                    <td class="desc-corta" title="{{ $producto->descripcion_corta }}">{{ \Illuminate\Support\Str::limit(trim(strip_tags((string) $producto->descripcion_corta)), 70) }}@if (mb_strlen(trim(strip_tags((string) $producto->descripcion_corta))) > 70)<a href="{{ url('/admin/producto/' . $producto->id) }}" class="d-block small">Ver completa</a>@endif</td>
                                    <td>{{ $ajuste->divisa.".".$producto->precio_compra }}</td>
                                    <td>{{ $ajuste->divisa.".".number_format($producto->costo_total, 2, '.', '') }}</td>
                                    <td>{{ $ajuste->divisa.".".$producto->precio_venta }} <small class="text-muted">(+{{ rtrim(rtrim(number_format($producto->porcentajeAplicado($ajuste), 2, '.', ''), '0'), '.') }}%)</small></td>
                                    <td style="text-align: center">{{ $producto->stock }}</td>

                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="{{ url('/admin/producto/' . $producto->id) }}"
                                                class="btn btn-info btn-sm"><i class="bi bi-eye"></i> Ver</a>
                                            <a href="{{ url('/admin/producto/' . $producto->id.'/imagenes') }}"
                                                class="btn btn-warning btn-sm"><i class="bi bi-card-image"></i> Imágenes</a>
                                            <a href="{{ url('/admin/producto/' . $producto->id . '/edit') }}"
                                                class="btn btn-success btn-sm"><i class="bi bi-pencil"></i> Editar</a>
                                            <button type="submit" class="btn btn-danger btn-sm"
                                                onclick="preguntar{{ $producto->id }}(event)">
                                                <i class="bi bi-trash"></i> Eliminar
                                            </button>
                                        </div>
                                        <form action="{{ url('/admin/producto/' . $producto->id) }}" method="post"
                                            id="miFormulario{{ $producto->id }}" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                        <script>
                                            function preguntar{{ $producto->id }}(event) {
                                                event.preventDefault();
                                                Swal.fire({
                                                    title: '¿Desea eliminar este registro?',
                                                    text: '',
                                                    icon: 'question',
                                                    showDenyButton: true,
                                                    confirmButtonText: 'Eliminar',
                                                    confirmButtonColor: ssColor('brand'),
                                                    denyButtonColor: ssColor('dark'),
                                                    denyButtonText: 'Cancelar',
                                                }).then((result) => {
                                                    if (result.isConfirmed) {
                                                        // JavaScript puro para enviar el formulario
                                                        document.getElementById('miFormulario{{ $producto->id }}').submit();
                                                    }
                                                });
                                            }
                                        </script>
                                        

                                        
                                    </td>

                                   {{--  <td class="text-center">
                                        <a href="{{ url('/admin/usuario/' . $usuario->id) }}" class="btn btn-info btn-sm"><i class="bi bi-eye"></i> Ver</a>
                                        <a href="{{ url('/admin/usuario/' . $usuario->id . '/edit') }}" class="btn btn-success btn-sm"><i class="bi bi-pencil"></i> Editar</a>
                                        <form action="{{ url('/admin/usuario/' . $usuario->id) }}" method="POST" style="display:inline-block;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('¿Estás seguro de que deseas eliminar este rol?')">
                                                <i class="bi bi-trash"></i> Eliminar</button>
                                        </form>
                                    </td> --}}
                                </tr>
                            @endforeach
                        </tbody>
                    </table></div>

                    @if ($productos->hasPages())
                        <div class="d-flex justify-content-between align-items-center mt-4 px-3">
                            <div class="text-muted">
                                Mostrando {{ $productos->firstItem() }} a {{ $productos->lastItem() }} de {{ $productos->total() }} registros
                            </div>
                            <div>
                                {{ $productos->links('pagination::bootstrap-4') }}
                            </div>
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
    

@endsection