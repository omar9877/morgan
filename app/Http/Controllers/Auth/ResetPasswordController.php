<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\ResetsPasswords;
use App\Support\Validacion;

class ResetPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */

    use ResetsPasswords;

    /**
     * Where to redirect users after resetting their password.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /** Misma contraseña segura que en el registro: 8 caracteres, una mayúscula y un número. */
    protected function rules()
    {
        return [
            'token' => 'required',
            'email' => 'required|email',
            'password' => Validacion::clave(),
        ];
    }

    protected function validationErrorMessages()
    {
        return Validacion::mensajes();
    }
}
