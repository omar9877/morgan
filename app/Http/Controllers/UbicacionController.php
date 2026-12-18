<?php

namespace App\Http\Controllers;

use App\Models\Visita;
use App\Support\Ubicaciones;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** "¿Desde dónde nos visitas?": el visitante elige su departamento o país y queda para sus próximas visitas. */
class UbicacionController extends Controller
{
    public function guardar(Request $request)
    {
        $datos = $request->validate(['ubicacion' => 'required|string|max:60']);

        $ubicacion = Ubicaciones::separar($datos['ubicacion']);

        if (! $ubicacion) {
            return $request->expectsJson()
                ? response()->json(['mensaje' => 'Elige una ubicación válida.'], 422)
                : back()->with('mensaje', 'Elige una ubicación válida.')->with('icono', 'error');
        }

        $valor = Ubicaciones::juntar($ubicacion['pais'], $ubicacion['departamento']);
        $request->session()->put('ubicacion', $valor);

        // La visita de hoy se corrige con el dato que acaba de dar el visitante
        Visita::where('fecha', now()->toDateString())
            ->where('sesion', hash('sha256', $request->session()->getId()))
            ->update(['pais' => $ubicacion['pais'], 'departamento' => $ubicacion['departamento'], 'origen' => 'declarada']);

        $texto = Ubicaciones::texto($ubicacion['pais'], $ubicacion['departamento']);

        $respuesta = $request->expectsJson()
            ? response()->json(['ok' => true, 'texto' => $texto])
            : back()->with('mensaje', "Mostramos la tienda para: {$texto}")->with('icono', 'success');

        return $respuesta->cookie('strike_ubicacion', $valor, 60 * 24 * 365);
    }
}
