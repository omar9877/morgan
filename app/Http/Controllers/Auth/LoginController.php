<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use App\Http\Middleware\SoloPersonal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        // El formulario y el envío del login quedan accesibles aunque ya haya una sesión abierta en este
        // navegador: así otro usuario del personal puede ingresar con su cuenta sin tener que "cerrar" la
        // del anterior en otros dispositivos (cada dispositivo/navegador conserva su propia sesión).
        $this->middleware('guest')->except(['logout', 'showLoginForm', 'login']);
        $this->middleware('auth')->only('logout');
    }

    /**
     * Este login es solo para el personal. Las cuentas de CLIENTE ingresan por la tienda (/web/login).
     */
    protected function authenticated(Request $request, $user)
    {
        if (! SoloPersonal::esPersonal($user)) {
            // Solo se descarta la identidad del personal; no se toca nada más de la sesión
            $this->guard()->logout();

            return redirect()->route('login')
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Esta cuenta no pertenece al personal. Si eres cliente, ingresa desde la tienda.']);
        }

        return null; // continúa con la redirección normal al panel
    }

    /**
     * Cierra únicamente la identidad del guard actual (personal en /admin/logout, cliente en /logout).
     * No se invalida toda la sesión: así cerrar la sesión del panel no desconecta al cliente del navegador
     * (ni al revés). Las sesiones de otros trabajadores, en otros dispositivos, nunca se tocan.
     */
    public function logout(Request $request)
    {
        $this->guard()->logout();

        $request->session()->regenerate();      // nuevo id de sesión (evita fijación de sesión)
        $request->session()->regenerateToken(); // nuevo token CSRF

        if ($response = $this->loggedOut($request)) {
            return $response;
        }

        return $request->wantsJson() ? new JsonResponse([], 204) : redirect('/');
    }

    /**
     * Al cerrar sesión desde el panel se vuelve al login del personal.
     */
    protected function loggedOut(Request $request)
    {
        if ($request->is('admin/*')) {
            return redirect()->route('login');
        }

        return null; // clientes: comportamiento original (redirige a '/')
    }
}
