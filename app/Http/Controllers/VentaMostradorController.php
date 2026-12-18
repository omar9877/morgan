<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Producto;
use App\Services\VentaService;
use App\Support\Ubicaciones;
use Illuminate\Http\Request;

/** Ventas fuera de la tienda online: mostrador, WhatsApp, Marketplace. */
class VentaMostradorController extends Controller
{
    public function create()
    {
        $ajuste = Ajuste::first();
        $productos = Producto::with(['costos', 'promociones'])->where('stock', '>', 0)->orderBy('nombre')->get()
            ->map(fn ($p) => ['id' => $p->id, 'nombre' => $p->nombre, 'codigo' => $p->codigo, 'stock' => $p->stock, 'precio' => $p->precioFinal(), 'precio_lista' => (float) $p->precio_venta])
            ->values();

        return view('admin.mostrador.create', compact('ajuste', 'productos'));
    }

    public function store(Request $request, VentaService $ventas)
    {
        $datos = $request->validate([
            'cliente_nombre' => 'nullable|string|max:255',
            'metodo_pago' => 'required|in:EFECTIVO,QR,TRANSFERENCIA',
            'nota' => 'nullable|string|max:255',
            'cupon' => 'nullable|string|max:40',
            'ubicacion' => 'nullable|string|max:60',
            'items' => 'required|array|min:1',
            'items.*.producto_id' => 'required|integer|exists:productos,id',
            'items.*.cantidad' => 'required|integer|min:1|max:100000',
            'items.*.precio' => 'nullable|numeric|min:0',
        ], ['items.required' => 'Agrega al menos un producto a la venta.']);

        $ubicacion = Ubicaciones::separar($datos['ubicacion'] ?? null) ?? ['pais' => 'BO', 'departamento' => 'La Paz'];
        $datos['pais'] = $ubicacion['pais'];
        $datos['departamento'] = $ubicacion['departamento'];

        try {
            $orden = $ventas->registrarMostrador($datos);
        } catch (\DomainException $e) {
            return back()->withInput()->with('mensaje', $e->getMessage())->with('icono', 'error');
        }

        return redirect()->route('admin.pedidos.show', $orden->id)
            ->with('mensaje', 'Venta registrada. El stock bajó y el ingreso quedó en finanzas')
            ->with('icono', 'success');
    }
}
