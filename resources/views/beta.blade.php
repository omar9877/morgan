<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Acceso a la versión beta</title>
    <style>
        body { margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; background:#FDFBE8; font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif; color:#2b3550; }
        .caja { background:#fff; border-radius:16px; padding:32px 28px; width:min(92vw,380px); box-shadow:0 10px 30px rgba(67,90,134,.15); text-align:center; }
        h1 { font-size:1.35rem; margin:0 0 6px; }
        p { margin:0 0 18px; color:#5b6580; font-size:.95rem; }
        input { width:100%; box-sizing:border-box; padding:12px 14px; border:1px solid #c9cfdd; border-radius:10px; font-size:1rem; margin-bottom:12px; }
        button { width:100%; padding:12px; border:0; border-radius:10px; background:#D66F45; color:#fff; font-size:1rem; font-weight:600; cursor:pointer; }
        .error { color:#b42318; font-size:.9rem; margin-bottom:10px; }
    </style>
</head>
<body>
    <div class="caja">
        <h1>{{ config('app.name') }} · versión beta</h1>
        <p>Este sitio está en pruebas. Escribe el código de acceso que te compartieron.</p>
        @if ($errors->any())
            <div class="error">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('beta.entrar') }}">
            @csrf
            <input type="password" name="codigo" placeholder="Código de acceso" autocomplete="off" autofocus required>
            <button type="submit">Entrar</button>
        </form>
    </div>
</body>
</html>
