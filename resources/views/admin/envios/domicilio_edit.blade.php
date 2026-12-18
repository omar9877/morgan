@extends('layouts.admin')

@section('content')
    <h1>Editar entrega a domicilio</h1>
    <hr>
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('admin.envios.domicilio.update', $tarifa->id) }}" method="POST">
                        @csrf @method('PUT')
                        @include('admin.envios._form_domicilio', ['t' => $tarifa])
                        <div class="mt-4">
                            <button class="btn btn-primary"><i class="bi bi-check-circle"></i> Guardar cambios</button>
                            <a href="{{ route('admin.envios.index', ['tab' => 'domicilio']) }}" class="btn btn-secondary">Volver</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
