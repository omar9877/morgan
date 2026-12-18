<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\CierreCaja;
use App\Models\Cuenta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Cierre de caja: se compara lo que dice el sistema con lo que realmente hay en cada cuenta. */
class CierreCajaController extends Controller
{
    public function index()
    {
        $cuentas = Cuenta::where('activa', true)->orderBy('id')->get()->each(function (Cuenta $c) {
            $c->saldo_actual = $c->saldo();
            $c->ultimo_cierre = CierreCaja::where('cuenta_id', $c->id)->latest('fecha')->latest('id')->first();
        });

        return view('admin.cierres.index', [
            'ajuste' => Ajuste::first(),
            'cuentas' => $cuentas,
            'cierres' => CierreCaja::with(['cuenta', 'usuario'])->latest('fecha')->latest('id')->paginate(15),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'cuenta_id' => 'required|exists:cuentas,id',
            'fecha' => 'required|date|before_or_equal:today',
            'saldo_contado' => 'required|numeric|min:0|max:999999999',
            'observacion' => 'nullable|string|max:500',
        ], [
            'saldo_contado.required' => 'Escribe cuánto dinero contaste.',
            'fecha.before_or_equal' => 'La fecha del cierre no puede ser futura.',
        ]);

        $cuenta = Cuenta::findOrFail($datos['cuenta_id']);
        // El saldo del sistema se calcula aquí: nunca se acepta el que mande el navegador
        $sistema = $cuenta->saldo();
        $contado = round((float) $datos['saldo_contado'], 2);

        $cierre = CierreCaja::create([
            'cuenta_id' => $cuenta->id,
            'fecha' => $datos['fecha'],
            'saldo_sistema' => $sistema,
            'saldo_contado' => $contado,
            'diferencia' => round($contado - $sistema, 2),
            'observacion' => filled($datos['observacion'] ?? null) ? trim($datos['observacion']) : null,
            'usuario_id' => Auth::id(),
        ]);

        $texto = abs((float) $cierre->diferencia) < 0.01
            ? 'Cierre registrado: la caja cuadra.'
            : 'Cierre registrado con una diferencia de ' . number_format((float) $cierre->diferencia, 2, '.', '') . '. Revisa los movimientos de la cuenta.';

        return redirect()->route('admin.cierres.index')->with('mensaje', $texto)->with('icono', abs((float) $cierre->diferencia) < 0.01 ? 'success' : 'warning');
    }
}
