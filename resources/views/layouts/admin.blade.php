<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') — Olala</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{ route('admin.dashboard') }}">Olala Admin</a>
        <div class="d-flex gap-2">
            <a class="btn btn-sm btn-outline-light" href="{{ route('home') }}" target="_blank">Ver tienda</a>
            <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="btn btn-sm btn-warning">Salir</button></form>
        </div>
    </div>
</nav>
<div class="container mb-5">
    <ul class="nav nav-pills mb-4 flex-wrap gap-1">
        <li class="nav-item"><a class="nav-link" href="{{ route('admin.dashboard') }}">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="{{ route('admin.products.index') }}">Productos</a></li>
        <li class="nav-item"><a class="nav-link" href="{{ route('admin.categories.index') }}">Categorías</a></li>
        <li class="nav-item"><a class="nav-link" href="{{ route('admin.slides.index') }}">Portada</a></li>
        <li class="nav-item"><a class="nav-link" href="{{ route('admin.orders.index') }}">Pedidos</a></li>
        <li class="nav-item"><a class="nav-link" href="{{ route('admin.coupons.index') }}">Cupones</a></li>
        <li class="nav-item"><a class="nav-link" href="{{ route('admin.inventory.index') }}">Inventario</a></li>
        <li class="nav-item"><a class="nav-link" href="{{ route('admin.settings.edit') }}">Configuración</a></li>
    </ul>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    @yield('content')
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>