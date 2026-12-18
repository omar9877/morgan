@extends('layouts.admin')

@section('content')
    <h1>Nuevo banner</h1>
    <hr>
    <div class="row"><div class="col-lg-10"><div class="card"><div class="card-body">
        <form action="{{ route('admin.banners.store') }}" method="POST" enctype="multipart/form-data">
            @include('admin.banners._form')
        </form>
    </div></div></div></div>
@endsection
