<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Cuenta;
use App\Models\Devolucion;
use App\Models\Orden;
use App\Services\DevolucionService;
use Illuminate\Http\Request;

class DevolucionController extends Controller
{
    public function __construct(private DevolucionService $servicio)
    {
    }

    public function index()
    {
        $ajuste = Ajuste::first();
        $devoluciones = Devolucion::with(['orden', 'detalles.producto', 'usuario'])->latest('id')->paginate(15);

        return view('admin.devoluciones.index', compact('ajuste', 'devoluciones'));
    }

    public function create($id)
    {
        $ajuste = Ajuste::first();
        $orden = Orden::with(['detalles.producto', 'usuario' => fn ($q) => $q->withTrashed()])->findOrFail($id);

        if ($orden->estado_pago !== Orden::PAGO_COMPLETADO) {
            return redirect()->route('admin.pedidos.show', $id)
                ->with('mensaje', 'Solo se pueden devolver productos de un pedido pagado')->with('icono', 'error');
        }

        $pendientes = $this->servicio->pendientesDeDevolver($orden);
        $cuentas = Cuenta::where('activa', true)->orderBy('id')->get();
        $cuentaSugerida = Cuenta::paraTipo(Orden::tipoCuentaPorMetodo((string) $orden->metodo_pago))->id;

        return view('admin.devoluciones.create', compact('ajuste', 'orden', 'pendientes', 'cuentas', 'cuentaSugerida'));
    }

    public function store(Request $request, $id)
    {
        $datos = $request->validate([
            'motivo' => 'required|string|max:255',
            'fecha' => 'required|date',
            'cuenta_id' => 'nullable|exists:cuentas,id',
            'monto_reembolsado' => 'nullable|numeric|min:0',
            'notas' => 'nullable|string|max:500',
            'items' => 'required|array',
            'items.*.cantidad' => 'nullable|integer|min:0',
            'items.*.vuelve' => 'nullable|boolean',
        ]);

        $orden = Orden::findOrFail($id);

        try {
            $this->servicio->registrar($orden, $datos);
        } catch (\DomainException $e) {
            return back()->withInput()->with('mensaje', $e->getMessage())->with('icono', 'error');
        }

        return redirect()->route('admin.pedidos.show', $id)
            ->with('mensaje', 'Devolución registrada: inventario y finanzas actualizados')
            ->with('icono', 'success');
    }
}
