<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Compra;
use App\Models\Cuenta;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Services\CompraService;
use Illuminate\Http\Request;

class CompraController extends Controller
{
    public function index(Request $request)
    {
        $ajuste = Ajuste::first();
        $compras = Compra::with(['proveedor', 'cuenta'])->withCount('detalles')
            ->when($request->filled('proveedor'), fn ($q) => $q->where('proveedor_id', (int) $request->proveedor))
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('fecha', '>=', $request->desde))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('fecha', '<=', $request->hasta))
            ->latest('fecha')->latest('id')->paginate(15)->withQueryString();
        $proveedores = Proveedor::orderBy('nombre')->get(['id', 'nombre']);

        return view('admin.compras.index', compact('ajuste', 'compras', 'proveedores'));
    }

    public function create()
    {
        $ajuste = Ajuste::first();
        $proveedores = Proveedor::where('activo', true)->orderBy('nombre')->get();
        $cuentas = Cuenta::where('activa', true)->orderBy('id')->get();
        $productos = Producto::orderBy('nombre')->get()
            ->map(fn ($p) => ['id' => $p->id, 'nombre' => $p->nombre, 'codigo' => $p->codigo, 'stock' => $p->stock, 'costo' => (float) $p->precio_compra])->values();

        return view('admin.compras.create', compact('ajuste', 'proveedores', 'cuentas', 'productos'));
    }

    public function store(Request $request, CompraService $servicio)
    {
        $datos = $request->validate([
            'proveedor_id' => 'required|exists:proveedores,id',
            'fecha' => 'required|date',
            'referencia' => 'nullable|string|max:255',
            'cuenta_id' => 'required|exists:cuentas,id',
            'notas' => 'nullable|string|max:1000',
            'actualizar_precio_venta' => 'nullable|boolean',
            'confirmar_variacion' => 'nullable|boolean',
            'items' => 'required|array|min:1',
            'items.*.producto_id' => 'required|integer|exists:productos,id',
            'items.*.cantidad' => 'required|integer|min:1|max:1000000',
            'items.*.costo_unitario' => 'required|numeric|min:0|max:99999999.99',
        ], ['items.required' => 'Agrega al menos un producto a la compra.']);

        try {
            $compra = $servicio->registrar($datos);
        } catch (\DomainException $e) {
            // Período cerrado o costo sospechoso: no se registra nada y se conservan los datos escritos
            return back()->withInput()->with('mensaje', $e->getMessage())->with('icono', 'error');
        }

        return redirect()->route('admin.compras.show', $compra->id)
            ->with('mensaje', 'Compra registrada: entró al inventario y el pago quedó en finanzas')
            ->with('icono', 'success');
    }

    public function show($id)
    {
        $ajuste = Ajuste::first();
        $compra = Compra::with(['proveedor', 'cuenta', 'usuario', 'periodo', 'detalles.producto'])->findOrFail($id);

        return view('admin.compras.show', compact('ajuste', 'compra'));
    }
}
