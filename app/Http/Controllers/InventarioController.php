<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\HistorialPrecio;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Services\AlertaService;
use App\Services\InventarioService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class InventarioController extends Controller
{
    public function __construct(private InventarioService $inventario)
    {
    }

    public function index(Request $request)
    {
        $ajuste = Ajuste::first();
        $buscar = trim((string) $request->get('buscar'));
        $estado = $request->get('estado');
        $categoriaId = $request->get('categoria');

        $todos = Producto::with(['categoria', 'costos'])->orderBy('nombre')->get()->map(function (Producto $p) {
            $reorden = $p->puntoReorden();
            $p->estado_stock = $p->stock <= 0 ? 'agotado' : ($p->stock <= $reorden ? 'bajo' : 'ok');
            $p->punto_reorden = $reorden;
            $p->cobertura = $p->diasDeCobertura();

            return $p;
        });

        $resumen = [
            'productos' => $todos->count(),
            'unidades' => (int) $todos->sum('stock'),
            'valor' => round($todos->sum(fn ($p) => $p->stock * $p->costo_total), 2),
            'agotados' => $todos->where('estado_stock', 'agotado')->count(),
            'por_reponer' => $todos->where('estado_stock', 'bajo')->count(),
        ];

        $mayorRotacion = $todos->where('vendidas_90d', '>', 0)->sortByDesc('vendidas_90d')->take(5)->values();
        $menorRotacion = $todos->where('stock', '>', 0)->sortBy([['vendidas_90d', 'asc'], ['stock', 'desc']])->take(5)->values();

        $lista = $todos
            ->when($buscar !== '', fn ($c) => $c->filter(fn ($p) => stripos($p->nombre . ' ' . $p->codigo, $buscar) !== false))
            ->when(in_array($estado, ['agotado', 'bajo', 'ok'], true), fn ($c) => $c->where('estado_stock', $estado))
            ->when($categoriaId, fn ($c) => $c->where('categoria_id', (int) $categoriaId))
            ->sortBy(fn ($p) => ['agotado' => 0, 'bajo' => 1, 'ok' => 2][$p->estado_stock] . '-' . $p->nombre)
            ->values();

        $porPagina = 15;
        $pagina = max(1, (int) $request->get('page', 1));
        $productos = new LengthAwarePaginator(
            $lista->forPage($pagina, $porPagina)->values(),
            $lista->count(),
            $porPagina,
            $pagina,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $categorias = Categoria::orderBy('nombre')->get();

        return view('admin.inventario.index', compact('ajuste', 'productos', 'resumen', 'mayorRotacion', 'menorRotacion', 'categorias', 'buscar', 'estado', 'categoriaId'));
    }

    public function movimientos(Request $request)
    {
        $ajuste = Ajuste::first();
        $query = MovimientoInventario::with(['producto', 'usuario'])->latest('id');

        if ($request->filled('producto')) {
            $query->where('producto_id', (int) $request->producto);
        }
        if ($request->filled('tipo') && isset(MovimientoInventario::TIPOS[$request->tipo])) {
            $query->where('tipo', $request->tipo);
        }
        if ($request->filled('desde')) {
            $query->whereDate('created_at', '>=', $request->desde);
        }
        if ($request->filled('hasta')) {
            $query->whereDate('created_at', '<=', $request->hasta);
        }

        $movimientos = $query->paginate(25)->withQueryString();
        $productos = Producto::orderBy('nombre')->get(['id', 'nombre']);

        return view('admin.inventario.movimientos', compact('ajuste', 'movimientos', 'productos'));
    }

    public function historial($id)
    {
        $ajuste = Ajuste::first();
        $producto = Producto::withTrashed()->findOrFail($id);
        $movimientos = MovimientoInventario::with('usuario')->where('producto_id', $producto->id)->latest('id')->paginate(20, ['*'], 'mov');
        $precios = HistorialPrecio::with('usuario')->where('producto_id', $producto->id)->latest('id')->paginate(10, ['*'], 'precios');

        return view('admin.inventario.historial', compact('ajuste', 'producto', 'movimientos', 'precios'));
    }

    public function ajustar(Request $request, $id)
    {
        $datos = $request->validate([
            'stock' => 'required|integer|min:0|max:1000000',
            'motivo' => 'required|string|max:255',
        ], ['motivo.required' => 'Escribe el motivo del ajuste (conteo físico, error de registro, etc.).']);

        $producto = Producto::findOrFail($id);
        $movimiento = $this->inventario->ajustarA($producto, (int) $datos['stock'], trim($datos['motivo']));

        return back()
            ->with('mensaje', $movimiento ? 'Stock ajustado y registrado en el historial' : 'El stock ya tenía ese valor')
            ->with('icono', $movimiento ? 'success' : 'info');
    }

    public function merma(Request $request, $id)
    {
        $datos = $request->validate([
            'unidades' => 'required|integer|min:1|max:1000000',
            'motivo' => 'required|string|max:255',
        ], ['motivo.required' => 'Escribe el motivo (dañado, perdido, vencido, etc.).']);

        try {
            $this->inventario->registrarMerma(Producto::findOrFail($id), (int) $datos['unidades'], trim($datos['motivo']));
        } catch (\DomainException $e) {
            return back()->with('mensaje', $e->getMessage())->with('icono', 'error');
        }

        return back()->with('mensaje', 'Merma registrada: el stock bajó y la pérdida quedó valorizada a costo')->with('icono', 'success');
    }

    public function reposicion(Request $request, $id, AlertaService $alertas)
    {
        $datos = $request->validate([
            'stock_minimo' => 'required|integer|min:0|max:100000',
            'dias_reposicion' => 'required|integer|min:1|max:365',
        ]);

        $producto = Producto::findOrFail($id);
        $producto->update($datos);
        $alertas->evaluarProducto($producto->fresh());

        return back()->with('mensaje', 'Parámetros de reposición guardados')->with('icono', 'success');
    }
}
