@extends('layouts.admin')

@section('content')
    <h1>Listado de categorías</h1>
    <hr>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4>Categorías registradas
                        <a href="{{ url('/admin/categorias/create') }}" style="float:right" class="btn btn-primary"><i class="bi bi-plus"></i> Crear nueva</a>
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <form action="{{ url('/admin/categorias') }}" method="GET" class="mt-3">
                                <div class="input-group">
                                    <input type="text" name="buscar" class="form-control" placeholder="Buscar..." value="{{ request('buscar') }}">
                                    <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Buscar</button>
                                    @if (request()->filled('buscar'))
                                        <a href="{{ url('/admin/categorias') }}" class="btn btn-success"><i class="bi bi-trash"></i> Limpiar</a>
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
                                <th>Nombre</th>
                                <th>Slug</th>
                                <th>Descripción</th>
                                <th>Productos</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $nro = ($categorias->currentPage() - 1) * $categorias->perPage() + 1; @endphp
                            @forelse ($categorias as $categoria)
                                <tr>
                                    <td style="text-align: center">{{ $nro++ }}</td>
                                    <td class="text-center" style="width:76px">
                                        <img src="{{ $categoria->urlImagenPropia() ?? asset('img/sin-foto.svg') }}" alt="{{ $categoria->nombre }}" loading="lazy"
                                            style="width:56px;height:56px;object-fit:cover;border-radius:10px;border:1px solid var(--ss-border);background:var(--ss-surface)">
                                    </td>
                                    <td>{{ $categoria->nombre }}</td>
                                    <td>{{ $categoria->slug }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit($categoria->descripcion, 80) }}</td>
                                    <td style="text-align: center">{{ $categoria->productos_count }}</td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="{{ url('/admin/categoria/' . $categoria->id) }}" class="btn btn-info btn-sm"><i class="bi bi-eye"></i> Ver</a>
                                            <a href="{{ url('/admin/categoria/' . $categoria->id . '/edit') }}" class="btn btn-success btn-sm"><i class="bi bi-pencil"></i> Editar</a>
                                            <button type="button" class="btn btn-danger btn-sm" onclick="preguntarCategoria{{ $categoria->id }}(event)">
                                                <i class="bi bi-trash"></i> Eliminar
                                            </button>
                                        </div>
                                        <form action="{{ url('/admin/categoria/' . $categoria->id) }}" method="post" id="formCategoria{{ $categoria->id }}" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                        <script>
                                            function preguntarCategoria{{ $categoria->id }}(event) {
                                                event.preventDefault();
                                                Swal.fire({
                                                    title: '¿Desea eliminar esta categoría?',
                                                    text: '',
                                                    icon: 'question',
                                                    showDenyButton: true,
                                                    confirmButtonText: 'Eliminar',
                                                    confirmButtonColor: ssColor('brand'),
                                                    denyButtonColor: ssColor('dark'),
                                                    denyButtonText: 'Cancelar',
                                                }).then((result) => {
                                                    if (result.isConfirmed) {
                                                        document.getElementById('formCategoria{{ $categoria->id }}').submit();
                                                    }
                                                });
                                            }
                                        </script>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">No hay categorías registradas.</td></tr>
                            @endforelse
                        </tbody>
                    </table></div>

                    @if ($categorias->hasPages())
                        <div class="d-flex justify-content-between align-items-center mt-4 px-3">
                            <div class="text-muted">
                                Mostrando {{ $categorias->firstItem() }} a {{ $categorias->lastItem() }} de {{ $categorias->total() }} registros
                            </div>
                            <div>
                                {{ $categorias->links('pagination::bootstrap-4') }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
