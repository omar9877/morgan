@extends('layouts.admin')

@section('content')
    <h1>Listado de usuario</h1>
    <hr>

    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4>Usuarios registrados
                        <a href="{{ url('/admin/usuarios/create') }}" style="float:right" class="btn btn-primary"><i class="bi bi-plus"></i> Crear nuevo</a>
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <form action="{{ url('/admin/usuarios') }}" method="GET" class="mt-3">
                                <div class="input-group">
                                    <input type="text" name="buscar" class="form-control" placeholder="Buscar..." value="{{ $_REQUEST['buscar'] ?? '' }}">
                                    <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Buscar</button>
                                    @if (isset($_REQUEST['buscar']))
                                        <a href="{{ url('/admin/usuarios') }}" class="btn btn-success">
                                        <i class="bi bi-trash"></i> Limpiar</a>
                                    @endif
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="table-responsive"><table class="table table-bordered table-hover table-striped table-sm">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Rol del usuario</th>
                                <th>Nombre del usuario</th>
                                <th>Email</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $nro = ($usuarios->currentPage() - 1) * $usuarios->perPage() + 1;
                            @endphp
                            @foreach ($usuarios as $usuario)
                                <tr>
                                    <td style="text-align: center">{{ $nro++ }}</td>
                                    <td>{{ $usuario->roles->pluck('name')->implode(', ') }}</td>
                                    <td>{{ $usuario->name }}</td>
                                    <td>{{ $usuario->email }}</td>
                                    <th>
                                        @if ($usuario->estado == 0)
                                            <span class="badge bg-danger">Inactivo</span>
                                        @else
                                            <span class="badge bg-success">Activo</span>
                                            
                                        @endif
                                    </th>

                                    <td class="text-center">

                                        @if ($usuario->estado == 1)

                                        <a href="{{ url('/admin/usuario/' . $usuario->id) }}" class="btn btn-info btn-sm"><i
                                                class="bi bi-eye"></i> Ver</a>
                                        <a href="{{ url('/admin/usuario/' . $usuario->id . '/edit') }}"
                                            class="btn btn-success btn-sm"><i class="bi bi-pencil"></i> Editar</a>
                                        <form action="{{ url('/admin/usuario/' . $usuario->id) }}" method="post"
                                            id="miFormulario{{ $usuario->id }}" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm"
                                                onclick="preguntar{{ $usuario->id }}(event)">
                                                <i class="bi bi-trash"></i> Eliminar
                                            </button>
                                        </form>
                                        <script>
                                            function preguntar{{ $usuario->id }}(event) {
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
                                                        document.getElementById('miFormulario{{ $usuario->id }}').submit();
                                                    }
                                                });
                                            }
                                        </script>
                                        @else
                                            <form action="{{ url('/admin/usuario/' . $usuario->id.'/restaurar') }}" method="post"
                                                id="miFormulario{{ $usuario->id }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-warning btn-sm"
                                                    onclick="preguntar{{ $usuario->id }}(event)">
                                                    <i class="bi bi-arrow-clockwise"></i> Restaurar
                                                </button>
                                            </form>
                                            <script>
                                                function preguntar{{ $usuario->id }}(event) {
                                                    event.preventDefault();
                                                    Swal.fire({
                                                        title: '¿Desea restaurar este registro?',
                                                        text: '',
                                                        icon: 'question',
                                                        showDenyButton: true,
                                                        confirmButtonText: 'Restaurar',
                                                        confirmButtonColor: ssColor('brand'),
                                                        denyButtonColor: ssColor('dark'),
                                                        denyButtonText: 'Cancelar',
                                                    }).then((result) => {
                                                        if (result.isConfirmed) {
                                                            document.getElementById('miFormulario{{ $usuario->id }}').submit();
                                                        }
                                                    });
                                                }
                                            </script>
                                        @endif

                                        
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

                    @if ($usuarios->hasPages())
                        <div class="d-flex justify-content-between align-items-center mt-4 px-3">
                            <div class="text-muted">
                                Mostrando {{ $usuarios->firstItem() }} a {{ $usuarios->lastItem() }} de {{ $usuarios->total() }} registros
                            </div>
                            <div>
                                {{ $usuarios->links('pagination::bootstrap-4') }}
                            </div>
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
    

@endsection