@extends('layouts.web')

@section('titulo', 'Crear cuenta')

@section('content')
    <div class="page-title light-background">
      <div class="container d-lg-flex justify-content-between align-items-center">
        <h1 class="mb-2 mb-lg-0">Crear cuenta</h1>
        <nav class="breadcrumbs">
          <ol>
            <li><a href="{{ url('/') }}">Inicio</a></li>
            <li class="current">Crear cuenta</li>
          </ol>
        </nav>
      </div>
    </div><!-- End Page Title -->

    <!-- Register Section -->
    <section id="register" class="register section">

      <div class="container" data-aos="fade-up" data-aos-delay="100">

        <div class="row justify-content-center">
          <div class="col-lg-10">
            <div class="registration-form-wrapper">
              <div class="form-header text-center">
                <h2>Crear cuenta</h2>
                <p>Crea tu cuenta y empieza a comprar con nosotros</p>
              </div>

              <div class="row">
                <div class="col-lg-8 mx-auto">
                  <form action="{{ url('/web/registro') }}" method="post" novalidate data-validar>
                    @csrf

                    <div class="mb-3">
                      <label for="fullName" class="form-label fw-semibold">Nombre completo</label>
                      <input type="text" class="form-control @error('name') is-invalid @enderror" id="fullName" name="name" value="{{ old('name') }}" placeholder="Ej: Juan Pérez" required autocomplete="name">
                      @error('name')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                      <label for="email" class="form-label fw-semibold">Correo electrónico</label>
                      <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="nombre@dominio.com" required autocomplete="email" data-email>
                      @error('email')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                      <label for="ubicacion_reg" class="form-label fw-semibold">¿De dónde eres?</label>
                      @include('partials.ubicacion_select', ['name' => 'ubicacion', 'id' => 'ubicacion_reg', 'valor' => session('ubicacion', ''), 'requerido' => true])
                      @error('ubicacion')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                      <div class="campo-ayuda">Primero los departamentos de Bolivia con su capital; más abajo, otros países.</div>
                    </div>

                    <div class="mb-3">
                      <label for="telefono" class="form-label fw-semibold">Teléfono o WhatsApp <span class="text-muted fw-normal">(opcional)</span></label>
                      <div class="tel-grupo">
                        <span class="tel-prefijo" data-prefix-for="ubicacion_reg">+591</span>
                        <input type="tel" class="form-control @error('telefono') is-invalid @enderror" id="telefono" name="telefono" value="{{ old('telefono') }}" placeholder="Ej: 71234567" inputmode="tel" autocomplete="tel-national" data-phone data-country="ubicacion_reg">
                      </div>
                      @error('telefono')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                    </div>

                    <div class="row">
                      <div class="col-md-6 mb-3">
                        <label for="password" class="form-label fw-semibold">Contraseña</label>
                        @include('partials.password_campo', ['id' => 'password', 'name' => 'password', 'placeholder' => 'Crea una contraseña', 'requisitos' => true])
                      </div>
                      <div class="col-md-6 mb-3">
                        <label for="confirmPassword" class="form-label fw-semibold">Repite la contraseña</label>
                        @include('partials.password_campo', ['id' => 'confirmPassword', 'name' => 'password_confirmation', 'placeholder' => 'Repite la contraseña', 'confirma' => 'password'])
                      </div>
                    </div>

                    <div class="form-check mb-3">
                      <input class="form-check-input @error('termsCheck') is-invalid @enderror" type="checkbox" id="termsCheck" name="termsCheck" required>
                      <label class="form-check-label" for="termsCheck">
                        Estoy de acuerdo con los <a href="#">Términos de servicio</a> y la <a href="#">Política de privacidad</a>
                      </label>
                      @error('termsCheck')<div class="js-msg" style="display:block">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-check mb-4">
                      <input class="form-check-input" type="checkbox" id="marketingCheck" name="marketingCheck">
                      <label class="form-check-label" for="marketingCheck">
                        Quiero recibir novedades, descuentos y promociones
                      </label>
                    </div>

                    <div class="d-grid mb-4">
                      <button type="submit" class="btn btn-register">Crear cuenta</button>
                    </div>

                    <div class="login-link text-center">
                      <p>¿Ya tienes una cuenta? <a href="{{ url('/web/login') }}">Iniciar sesión</a></p>
                    </div>
                  </form>
                </div>
              </div>

            </div>
          </div>
        </div>

      </div>

    </section><!-- /Register Section -->
@endsection
