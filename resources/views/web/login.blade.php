@extends('layouts.web')

@section('titulo', 'Acceso')

@section('content')
    <!-- Page Title -->
    <div class="page-title light-background">
      <div class="container d-lg-flex justify-content-between align-items-center">
        <h1 class="mb-2 mb-lg-0">Acceso</h1>
      </div>
    </div><!-- End Page Title -->

    <!-- Login Section -->
    <section id="login" class="login section">

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row justify-content-center">
          <div class="col-lg-6 col-md-9">
            <div class="auth-container" data-aos="fade-in" data-aos-delay="200">

              <!-- Login Form -->
              <div class="auth-form login-form active">
                <div class="form-header">
                  <h3>Bienvenido de nuevo</h3>
                  <p>Inicia sesión en tu cuenta</p>
                </div>

                @if ($errors->has('login_error'))
                  <div class="alert alert-danger py-2" role="alert"><i class="bi bi-exclamation-circle"></i> {{ $errors->first('login_error') }}</div>
                @endif

                <form action="{{ url('/web/login') }}" method="POST" class="auth-form-content" novalidate data-validar>
                  @csrf
                  <div class="mb-3">
                    <div class="input-group">
                      <span class="input-icon"><i class="bi bi-envelope"></i></span>
                      <input type="email" name="email" id="login_email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="nombre@dominio.com" required autocomplete="email" data-email>
                    </div>
                    @error('email')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                  </div>

                  <div class="mb-3">
                    <label for="login_password" class="visually-hidden">Contraseña</label>
                    @include('partials.password_campo', ['id' => 'login_password', 'name' => 'password', 'placeholder' => 'Tu contraseña', 'autocomplete' => 'current-password'])
                  </div>

                  <div class="form-options mb-4">
                    <div class="remember-me">
                      <input type="checkbox" id="rememberLogin">
                      <label for="rememberLogin">Acuérdate de mí</label>
                    </div>
                    @if (Route::has('password.request'))
                      <a href="{{ route('password.request') }}" class="forgot-password">¿Olvidaste tu contraseña?</a>
                    @endif
                  </div>

                  <button type="submit" class="auth-btn primary-btn mb-3">
                    Iniciar sesión
                    <i class="bi bi-arrow-right"></i>
                  </button>

                  <div class="switch-form">
                    <span>¿No tienes cuenta?</span>
                    <a href="{{ url('/web/registro') }}" class="switch-btn">Crear una cuenta</a>
                  </div>
                  <div class="text-center mt-3">
                    <a href="{{ route('login') }}">¿Eres usuario del sistema? Accede aquí</a>
                  </div>
                </form>
              </div>

            </div>
          </div>
        </div>

      </div>

    </section><!-- /Login Section -->
@endsection
