@extends('layouts.admin')

@section('content')
<h1>Datos del producto: {{ $producto->nombre }}
    <div style="float: right">
        <a href="{{ url('/admin/productos') }}" class="btn btn-secondary">Volver</a>
    </div>
</h1>   
 <hr>
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4>LLene los campos del formulario</h4>
                </div>
                <div class="card-body">


                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="categoria_id">Categoría</label>
                                <p><i class="bi bi-tags"></i> {{ $producto->categoria->nombre }}</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="nombre">Nombre del Producto</label>
                                <p><i class="bi bi-box"></i> {{ $producto->nombre }}</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="codigo">Código</label>
                                <p><i class="bi bi-upc-scan"></i> {{ $producto->codigo }}</p>
                            </div>
                        </div>
                    </div>


                        <div class="row">
                            <div class="col-md-4">
                               <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="descripcion_corta">Descripción Corta</label>
                                            <p style="white-space: pre-line; word-break: break-word;"><i class="bi bi-text-left"></i> {{ $producto->descripcion_corta }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="precio_compra">Precio de Compra</label>
                                            <p><i class="bi bi-currency-dollar"></i> {{ $producto->precio_compra }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="precio_venta">Precio de Venta</label>
                                            <p><i class="bi bi-currency-dollar"></i> {{ $producto->precio_venta }}</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="stock">Stock </label>
                                            <p><i class="bi bi-boxes"></i> {{ $producto->stock }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                           <div class="col-md-8">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="descripcion_larga">Descripción Larga (*)</label>
                                            <p>{!! \App\Support\HtmlSeguro::limpiar($producto->descripcion_larga) !!}</p>
                                        </div>

                                    </div>
                                </div>
                            </div>
                       
                        </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4>Imagenes del producto
                    <div style="float: right">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                            data-bs-target="#exampleModal">
                            <i class="bi bi-plus"></i>Cargar imágenes
                        </button>
                    </div>
                </h4>
            </div>
            <div class="card-body">
                <!-- Button trigger modal -->

                <!-- Modal -->
                <div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel"
                    aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="exampleModalLabel">Cargar imágenes del producto</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <form action="{{ route('admin.productos.upload_imagen', $producto->id) }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <div class="row">
                                        <div class="col-md-12">
                                            @include('admin.envios._pegar_fotos', [
                                                'id' => 'imagenesProducto', 'name' => 'imagenes[]', 'max' => 20, 'required' => true,
                                                'accept' => 'image/*',
                                            ])
                                        </div>
                                    </div>
                                    <hr>
                                    <div class="row">
                                        <div class="col-md-12">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                                            <button type="submit" class="btn btn-primary">Guardar</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    @foreach ($producto->imagenes as $imagen)
                        <div class="col-md-3" style="margin-bottom: 20px;">
                            <div class="card">
                                <img src="{{ asset('storage/' . $imagen->imagen) }}" class="card-img-top"
                                    alt="Imagen del producto">
<br>
                                        <form action="{{ url('/admin/producto/imagen/' . $imagen->id.'/destroy_imagen') }}" method="post"
                                            id="miFormulario{{ $imagen->id }}" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm btn-block"
                                                onclick="preguntar{{ $imagen->id }}(event)">
                                                <i class="bi bi-trash"></i> Borrar imagen
                                            </button>
                                        </form>
                                        <script>
                                            function preguntar{{ $imagen->id }}(event) {
                                                event.preventDefault();
                                                Swal.fire({
                                                    title: '¿Desea eliminar este registro?',
                                                    text: '',
                                                    icon: 'question',
                                                    showDenyButton: true,
                                                    confirmButtonText: 'Sí, eliminar',
                                                    confirmButtonColor: ssColor('brand'),
                                                    denyButtonColor: ssColor('dark'),
                                                    denyButtonText: 'Cancelar',
                                                }).then((result) => {
                                                    if (result.isConfirmed) {
                                                        // JavaScript puro para enviar el formulario
                                                        document.getElementById('miFormulario{{ $imagen->id }}').submit();
                                                    }
                                                });
                                            }
                                        </script>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

@endsection 