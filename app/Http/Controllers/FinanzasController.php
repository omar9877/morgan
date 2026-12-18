<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\CategoriaFinanciera;
use App\Models\Cuenta;
use App\Models\MovimientoFinanciero;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FinanzasController extends Controller
{
    /** Grupos que se registran a mano; los demás los generan ventas, compras y devoluciones. */
    private const GRUPOS_MANUALES = ['gasto_operativo', 'retiro', 'otro'];

    public function index(Request $request)
    {
        $ajuste = Ajuste::first();

        try {
            $desde = $request->filled('desde') ? Carbon::parse($request->desde)->startOfDay() : now()->startOfMonth();
            $hasta = $request->filled('hasta') ? Carbon::parse($request->hasta)->endOfDay() : now()->endOfDay();
        } catch (\Throwable $e) {
            $desde = now()->startOfMonth();
            $hasta = now()->endOfDay();
        }

        $base = MovimientoFinanciero::query()
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->when(in_array($request->tipo, ['ingreso', 'egreso'], true), fn ($q) => $q->where('tipo', $request->tipo))
            ->when($request->filled('cuenta'), fn ($q) => $q->where('cuenta_id', (int) $request->cuenta))
            ->when($request->filled('categoria'), fn ($q) => $q->where('categoria_financiera_id', (int) $request->categoria));

        $movimientos = (clone $base)->with(['cuenta', 'categoria', 'usuario'])
            ->latest('fecha')->latest('id')->paginate(20)->withQueryString();

        $vigentes = (clone $base)->vigentes();
        $ingresos = (float) (clone $vigentes)->where('tipo', 'ingreso')->sum('monto');
        $egresos = (float) (clone $vigentes)->where('tipo', 'egreso')->sum('monto');

        $porGrupo = (clone $vigentes)->with('categoria')->get()
            ->groupBy(fn ($m) => $m->tipo . '|' . $m->categoria->grupo)
            ->map(fn ($g) => ['tipo' => $g->first()->tipo, 'grupo' => CategoriaFinanciera::GRUPOS[$g->first()->categoria->grupo] ?? $g->first()->categoria->grupo, 'monto' => round($g->sum('monto'), 2)])
            ->values();

        $cuentas = Cuenta::orderBy('id')->get()->each(fn ($c) => $c->saldo_actual = $c->saldo());
        $saldoTotal = round($cuentas->where('activa', true)->sum('saldo_actual'), 2);
        $categorias = CategoriaFinanciera::orderBy('tipo')->orderBy('nombre')->get();
        $categoriasManuales = $categorias->whereIn('grupo', self::GRUPOS_MANUALES)->values();

        return view('admin.finanzas.index', [
            'ajuste' => $ajuste, 'movimientos' => $movimientos, 'cuentas' => $cuentas, 'saldoTotal' => $saldoTotal,
            'ingresos' => round($ingresos, 2), 'egresos' => round($egresos, 2), 'porGrupo' => $porGrupo,
            'categorias' => $categorias, 'categoriasManuales' => $categoriasManuales,
            'desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString(),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'tipo' => 'required|in:ingreso,egreso',
            'cuenta_id' => 'required|exists:cuentas,id',
            'categoria_financiera_id' => 'required|exists:categorias_financieras,id',
            'fecha' => 'required|date',
            'concepto' => 'required|string|max:255',
            'monto' => 'required|numeric|gt:0',
            'metodo_pago' => 'nullable|string|max:30',
            'nota' => 'nullable|string|max:500',
        ]);

        $categoria = CategoriaFinanciera::findOrFail($datos['categoria_financiera_id']);

        if ($categoria->tipo !== $datos['tipo'] || ! in_array($categoria->grupo, self::GRUPOS_MANUALES, true)) {
            return back()->withInput()
                ->with('mensaje', 'Esa categoría no se puede usar a mano: las ventas, compras y devoluciones se registran solas desde sus módulos.')
                ->with('icono', 'error');
        }

        MovimientoFinanciero::create($datos + ['usuario_id' => auth()->id()]);

        return back()->with('mensaje', 'Movimiento registrado')->with('icono', 'success');
    }

    public function anular($id)
    {
        $movimiento = MovimientoFinanciero::findOrFail($id);

        if ($movimiento->esAutomatico()) {
            return back()->with('mensaje', 'Este movimiento viene de una venta, compra o devolución. No se anula aquí.')->with('icono', 'error');
        }

        if (! $movimiento->estaAnulado()) {
            $movimiento->update(['anulado_at' => now()]);
        }

        return back()->with('mensaje', 'Movimiento anulado (queda en el historial)')->with('icono', 'success');
    }

    public function cuentaStore(Request $request)
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:255',
            'tipo' => ['required', Rule::in(['efectivo', 'banco', 'paypal', 'otro'])],
            'saldo_inicial' => 'required|numeric',
        ]);
        Cuenta::create($datos + ['activa' => true]);

        return back()->with('mensaje', 'Cuenta creada')->with('icono', 'success');
    }

    public function cuentaUpdate(Request $request, $id)
    {
        $datos = $request->validate(['nombre' => 'required|string|max:255', 'saldo_inicial' => 'required|numeric']);
        Cuenta::findOrFail($id)->update($datos + ['activa' => $request->boolean('activa')]);

        return back()->with('mensaje', 'Cuenta actualizada')->with('icono', 'success');
    }

    public function categoriaStore(Request $request)
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:255',
            'tipo' => 'required|in:ingreso,egreso',
            'grupo' => ['required', Rule::in(self::GRUPOS_MANUALES)],
        ]);
        CategoriaFinanciera::create($datos + ['sistema' => false]);

        return back()->with('mensaje', 'Categoría creada')->with('icono', 'success');
    }
}
