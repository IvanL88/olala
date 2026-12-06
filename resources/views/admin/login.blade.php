<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>Admin Olala</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light d-flex align-items-center min-vh-100">
<form class="card p-4 shadow-sm mx-auto" style="width:min(400px,92vw)" method="post" action="{{ route('admin.login.submit') }}">@csrf
    <h1 class="h5 fw-bold mb-3">Olala Admin</h1>
    @if(session('error'))<div class="alert alert-danger py-2">{{ session('error') }}</div>@endif
    <input type="email" name="email" class="form-control mb-2" placeholder="Email" required>
    <input type="password" name="password" class="form-control mb-3" placeholder="Contraseña" required>
    <button class="btn btn-dark w-100">Ingresar</button>
</form>
</body></html>