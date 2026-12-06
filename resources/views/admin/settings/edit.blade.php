@extends('layouts.admin')
@section('title', 'Configuración')
@section('content')
<h1 class="h4 mb-3">Configuración</h1>
<form method="post" action="{{ route('admin.settings.update') }}" class="card p-4 border-0 shadow-sm" style="max-width:640px">@csrf
@foreach($settings as $key => $value)
    <label class="form-label text-capitalize">{{ str_replace('_', ' ', $key) }}</label>
    <input name="{{ $key }}" class="form-control mb-3" value="{{ $value }}">
@endforeach
<button class="btn btn-primary">Guardar</button>
</form>
@endsection