<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Aviso;
use Illuminate\Support\Facades\Auth;

/** Notificaciones del cliente dentro de la tienda. */
class AvisoController extends Controller
{
    public function index()
    {
        return view('web.avisos', [
            'ajuste' => Ajuste::first(),
            'avisos' => Aviso::where('usuario_id', Auth::id())->latest('id')->paginate(15),
            'sinLeer' => Aviso::where('usuario_id', Auth::id())->sinLeer()->count(),
        ]);
    }

    /** Marca la notificación como leída y lleva al cliente a lo que avisa. */
    public function abrir($id)
    {
        $aviso = Aviso::where('usuario_id', Auth::id())->findOrFail($id);

        if (! $aviso->leido_at) {
            $aviso->update(['leido_at' => now()]);
        }

        return $aviso->url && str_starts_with($aviso->url, url('/')) ? redirect($aviso->url) : redirect()->route('web.avisos.index');
    }

    public function leerTodos()
    {
        Aviso::where('usuario_id', Auth::id())->sinLeer()->update(['leido_at' => now()]);

        return redirect()->route('web.avisos.index')->with('mensaje', 'Marcaste todas como leídas.')->with('icono', 'success');
    }
}
