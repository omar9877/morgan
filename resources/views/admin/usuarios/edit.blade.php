@extends('layouts.admin')

@section('titulo', 'Editar usuario')

@section('content')
    <h2 class="mb-3">Editar usuario: {{ $usuario->name }}</h2>

    <div class="row">
        <div class="col-lg-9">
            <div class="card">
                <div class="card-header"><h4>Modifica los datos</h4></div>
                <div class="card-body">
                    <form action="{{ url('/admin/usuario/' . $usuario->id) }}" method="POST" novalidate data-validar>
                        @include('admin.usuarios._form', ['usuario' => $usuario])
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
