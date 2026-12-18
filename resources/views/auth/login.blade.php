@php
    $ajuste = \App\Models\Ajuste::first();
    $imagen_login = ($ajuste && !empty($ajuste->imagen_login)) ? 'storage/' . $ajuste->imagen_login : null;
@endphp
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - {{ $ajuste->nombre ?? env('APP_NAME') }}</title>
    @include('partials.favicon')
    <link rel="stylesheet" href="./assets/compiled/css/app.css">
    <link rel="stylesheet" href="./assets/compiled/css/app-dark.css">
    <link rel="stylesheet" href="./assets/compiled/css/auth.css">
    <link rel="stylesheet" href="{{ asset('assets/css/strike-paleta.css') }}?v=3">
    <style>
        /* Acceso del personal: usa solo las variables del sistema de diseño */
        body { background: var(--ss-bg); font-family: var(--ss-font-body); color: var(--ss-text); }
        #auth-left { background: var(--ss-bg); }
        #auth-left .auth-title { font-family: var(--ss-font-display); font-weight: 800; font-size: var(--ss-fs-h1); line-height: .95; text-transform: uppercase; color: var(--ss-text); }
        #auth-left .auth-subtitle { color: var(--ss-text-soft); font-size: var(--ss-fs-lg); }
        .btn-primary.btn-block { width: 100%; }
        .form-control-icon i { color: var(--ss-text-soft); }
        .form-control:focus + .form-control-icon i, .form-control:focus ~ .form-control-icon i { color: var(--ss-brand-text); }
        .pw-ojo-abs { position: absolute; top: 0; right: 0; height: 100%; width: var(--ss-tap); border: 0; background: transparent; color: var(--ss-text-soft); font-size: 1.15rem; border-radius: 0 var(--ss-r-md) var(--ss-r-md) 0; z-index: 5; }
        .pw-ojo-abs:hover { color: var(--ss-brand-text); }
        .form-check-input { margin-top: 0; }
        #auth-left a { display: inline-flex; align-items: center; min-height: var(--ss-tap); }
        #auth #auth-right { background: var(--ss-dark); position: relative; overflow: hidden; }
        #auth-right::after { content: ""; position: absolute; inset: 0 0 0 auto; width: 18%; background: linear-gradient(112deg, transparent 0 22%, var(--ss-accent) 22% 36%, transparent 36% 44%, var(--ss-brand) 44% 100%); }
    </style>
<link rel="stylesheet" href="{{ asset('assets/css/morgan-ui.css') }}?v=2">
</head>

<body>
    <script src="assets/static/js/initTheme.js"></script>
    <div id="auth">
        
<div class="row h-100">
    <div class="col-lg-5 col-12">
        <div id="auth-left">

            <div>
                <a href="index.html">
                    @if ($ajuste)
                        <img src="{{ asset('storage/'.$ajuste->logo) }}" style="width: 100px" alt="Logo de {{ $ajuste->nombre }}">
                    @else
                        @include('partials.marca')
                    @endif
                    <br> <br>
                </a>
            </div>

            <h1 class="auth-title">{{ $ajuste->nombre ?? env('APP_NAME')}}.</h1>
            <p class="auth-subtitle mb-5">Ingreso al sistema</p>

            @auth
                <div class="alert alert-light-info mb-4">
                    Hay una sesión activa de <b>{{ Auth::user()->name }}</b> en este navegador.
                    <a href="{{ route('home') }}">Continuar como {{ Auth::user()->name }}</a>.
                    <br><small>Si ingresas con otra cuenta, solo se reemplaza en este navegador; las sesiones de otras personas o dispositivos no se cierran.</small>
                </div>
            @endauth

            <form method="POST" action="{{ route('login') }}" novalidate data-validar>
                        @csrf
                <div class="form-group position-relative has-icon-left mb-4">
<input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" placeholder="correo@dominio.com" required autocomplete="email" autofocus data-email>

                                @error('email')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                    <div class="form-control-icon">
                        <i class="bi bi-person"></i>
                    </div>
                </div>
                <div class="form-group position-relative has-icon-left mb-4">
                     <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" placeholder="Contraseña" required autocomplete="current-password">
                     <button type="button" class="pw-ojo-abs" data-toggle-password="password" aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña"><i class="bi bi-eye"></i></button>

                                @error('password')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                    <div class="form-control-icon">
                        <i class="bi bi-shield-lock"></i>
                    </div>
                </div>
                <div class="form-check form-check-lg d-flex align-items-end">
                    <input class="form-check-input me-2" type="checkbox" value="" id="flexCheckDefault">
                    <label class="form-check-label text-gray-600" for="flexCheckDefault">
                        Mantenme conectado
                    </label>
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-lg shadow-lg mt-5">Acceso</button>
            </form>
            <div class="text-center mt-5 text-lg fs-4">
                <p><a class="font-bold" href="{{ route('password.request') }}">Olvidaste la contraseña?</a></p>
                <p class="text-gray-600"><a href="{{ route('web.index') }}">&larr; Volver al sitio web</a></p>
            </div>
        </div>
            </div>
                 <div class="col-lg-7 d-none d-lg-block">
                     <div id="auth-right">
                
                     <div style="background-image: url('{{ asset($imagen_login) }}');
                        background-size: cover;
                        background-position: center;
                        background-repeat: no-repeat;
                        height: 100%;
                        width: 100%;">

                    </div>

                 </div>
              </div>
          </div>
        </div>
        @include('partials.validaciones')
</body>

</html>
