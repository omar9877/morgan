<?php

namespace App\Http\Controllers;

use App\Models\Alerta;
use App\Services\AlertaService;
use Illuminate\Http\Request;

class AlertaController extends Controller
{
    public function index(Request $request, AlertaService $servicio)
    {
        $servicio->sincronizarSiHaceFalta();

        $estado = $request->get('estado', 'activas');
        $query = Alerta::with(['producto', 'orden']);

        $estado === 'resueltas' ? $query->whereNotNull('resuelta_at') : $query->activas();

        if (in_array($request->prioridad, ['alta', 'media', 'baja'], true)) {
            $query->where('prioridad', $request->prioridad);
        }
        if ($request->filled('tipo') && isset(Alerta::TIPOS[$request->tipo])) {
            $query->where('tipo', $request->tipo);
        }

        $alertas = $query
            ->orderByRaw("CASE prioridad WHEN 'alta' THEN 1 WHEN 'media' THEN 2 ELSE 3 END")
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $conteo = [
            'alta' => Alerta::activas()->where('prioridad', 'alta')->count(),
            'media' => Alerta::activas()->where('prioridad', 'media')->count(),
            'baja' => Alerta::activas()->where('prioridad', 'baja')->count(),
        ];

        return view('admin.alertas.index', compact('alertas', 'conteo', 'estado'));
    }

    public function sincronizar(AlertaService $servicio)
    {
        $servicio->sincronizar();

        return back()->with('mensaje', 'Alertas actualizadas')->with('icono', 'success');
    }

    public function leer($id)
    {
        Alerta::findOrFail($id)->update(['leida_at' => now()]);

        return back();
    }

    public function leerTodas()
    {
        Alerta::activas()->whereNull('leida_at')->update(['leida_at' => now()]);

        return back()->with('mensaje', 'Todas las alertas se marcaron como leídas')->with('icono', 'success');
    }

    public function resolver($id)
    {
        Alerta::findOrFail($id)->update(['resuelta_at' => now(), 'leida_at' => now()]);

        return back();
    }
}
