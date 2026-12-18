<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Http\Middleware\SoloPersonal;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Support\Ubicaciones;
use App\Support\Validacion;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;


use Illuminate\Http\Request;


class DashboardController extends Controller
{
    public function index()
    {
        if (Auth::check()) {
            $ajuste = Ajuste::first();
            return view('web.dashboard', compact('ajuste'));
        } else {
            return redirect('/web/login');
        }
    }

    public function login()
    {
        $ajuste = Ajuste::first();
        return view('web.login', compact('ajuste'));
    }
   public function autenticacion(Request $request)
    {
        //return response()->json($request->all());
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ], [
            'email.required' => 'Escribe tu correo electrónico.',
            'email.email' => 'Escribe un correo válido, por ejemplo nombre@dominio.com.',
            'password.required' => 'Escribe tu contraseña.',
        ]);
        $credentials = $request->only('email', 'password');

        // Una cuenta del personal no puede iniciar sesión como comprador: su identidad es la del panel
        $proveedor = Auth::guard('web')->getProvider();
        $usuario = $proveedor->retrieveByCredentials($credentials);
        if ($usuario && $proveedor->validateCredentials($usuario, $credentials) && SoloPersonal::esPersonal($usuario)) {
            return redirect('/web/login')->withErrors([
                'login_error' => 'Esta cuenta pertenece al personal de la empresa. Ingresa desde «¿Eres usuario del sistema? Accede aquí».',
            ]);
        }

        if (Auth::attempt($credentials)) {
            // Autenticación exitosa
            return redirect()->intended('/dashboard');
        } else {
            // Autenticación fallida
            return redirect('/web/login')->withInput($request->only('email'))->withErrors(['login_error' => 'Correo o contraseña incorrectos. Revisa tus datos e inténtalo de nuevo.']);
        }
    }
    public function registro()
    {
        $ajuste = Ajuste::first();
        return view('web.registro', compact('ajuste'));
    }
    
    public function crear_cuenta(Request $request)
    {
        $ubicacion = Ubicaciones::separar($request->input('ubicacion'));

        $validador = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => Validacion::correo([Rule::unique('users', 'email')]),
            'password' => Validacion::clave(),
            'ubicacion' => 'required|string|max:60',
            'telefono' => 'nullable|string|max:30',
            'termsCheck' => 'accepted',
        ], Validacion::mensajes() + [
            'ubicacion.required' => 'Elige tu departamento de Bolivia o tu país.',
            'termsCheck.accepted' => 'Debes aceptar los términos y la política de privacidad.',
        ]);

        $validador->after(function ($v) use ($ubicacion) {
            if (! $ubicacion && ! $v->errors()->has('ubicacion')) {
                $v->errors()->add('ubicacion', 'Elige un departamento de Bolivia o un país de la lista.');
            }
        });

        if ($ubicacion) {
            Validacion::telefonoPorPais($validador, 'telefono', $ubicacion['pais']);
        }

        $validador->validate();

        $user = new User();
        $user->name = trim($request->input('name'));
        $user->email = $request->input('email');
        $user->password = bcrypt($request->input('password'));
        $user->pais = $ubicacion['pais'];
        $user->departamento = $ubicacion['departamento'];
        $user->telefono = Ubicaciones::formatearTelefono($ubicacion['pais'], $request->input('telefono'));
        $user->save();

        $user->assignRole('CLIENTE');

        // Iniciar sesión automáticamente después del registro
        Auth::login($user);

        $request->session()->put('ubicacion', Ubicaciones::juntar($ubicacion['pais'], $ubicacion['departamento']));

        return redirect('/dashboard');
    }
}
