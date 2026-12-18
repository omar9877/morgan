@extends('layouts.admin')

@section('titulo', 'Registrar usuario')

@section('content')
    <h2 class="mb-3">Registrar usuario</h2>

    <div class="row">
        <div class="col-lg-9">
            <div class="card">
                <div class="card-header"><h4>Llena los datos</h4></div>
                <div class="card-body">
                    <form action="{{ url('/admin/usuarios/create') }}" method="POST" novalidate data-validar>
                        @include('admin.usuarios._form', ['usuario' => null])
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
