<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Compra;
use App\Models\MovimientoFinanciero;
use App\Models\MovimientoInventario;
use App\Models\Orden;
use App\Models\Producto;
use App\Services\EstadisticasService;
use App\Support\XlsxWriter;
use Illuminate\Http\Request;

class ReporteController extends Controller
{
    public const TIPOS = [
        'ventas' => 'Ventas del período',
        'productos' => 'Rendimiento de productos',
        'inventario' => 'Inventario actual (valorizado)',
        'movimientos' => 'Movimientos de inventario',
        'finanzas' => 'Movimientos financieros',
        'compras' => 'Compras a proveedores',
    ];

    public function index()
    {
        return view('admin.reportes.index', ['ajuste' => Ajuste::first(), 'tipos' => self::TIPOS]);
    }

    public function generar(Request $request, string $tipo, EstadisticasService $stats)
    {
        abort_unless(isset(self::TIPOS[$tipo]), 404);

        [$desde, $hasta] = $stats->rango($request->desde, $request->hasta, 'dia');
        $reporte = $this->{'reporte' . ucfirst($tipo)}($desde, $hasta, $stats);
        $reporte['titulo'] = self::TIPOS[$tipo];
        $reporte['periodo'] = in_array($tipo, ['inventario'], true) ? 'Al ' . now()->format('d/m/Y H:i') : $desde->format('d/m/Y') . ' al ' . $hasta->format('d/m/Y');
        $reporte['ajuste'] = Ajuste::first();

        if ($request->get('formato') === 'xlsx') {
            $binario = XlsxWriter::generar(self::TIPOS[$tipo], $reporte['columnas'], $reporte['filas'], $reporte['totales']);

            return response($binario, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="reporte-' . $tipo . '-' . now()->format('Ymd-His') . '.xlsx"',
            ]);
        }

        return view('admin.reportes.imprimir', $reporte);
    }

    private function reporteVentas($desde, $hasta): array
    {
        $ordenes = Orden::vendidas()->with(['detalles', 'usuario' => fn ($q) => $q->withTrashed()])
            ->whereBetween('pagado_at', [$desde, $hasta])->orderBy('pagado_at')->get();

        $filas = $ordenes->map(function (Orden $o) {
            $costo = round($o->detalles->sum(fn ($d) => (float) $d->costo * $d->cantidad), 2);

            return [$o->id, $o->pagado_at->format('d/m/Y H:i'), $o->usuario->name, $o->esMostrador() ? 'Mostrador' : 'Online', $o->metodo_pago, $o->estado_orden, round($o->totalBase(), 2), $costo, round($o->totalBase() - $costo, 2)];
        })->all();

        return [
            'columnas' => ['Pedido', 'Fecha de pago', 'Cliente', 'Origen', 'Método', 'Estado', 'Total (base)', 'Costo', 'Ganancia'],
            'filas' => $filas,
            'totales' => ['TOTAL', '', '', '', '', '', round(array_sum(array_column($filas, 6)), 2), round(array_sum(array_column($filas, 7)), 2), round(array_sum(array_column($filas, 8)), 2)],
        ];
    }

    private function reporteProductos($desde, $hasta, EstadisticasService $stats): array
    {
        $todos = collect($stats->productos($desde, $hasta)['todos'])->sortByDesc('unidades')->values();
        $filas = $todos->map(fn ($p) => [$p['nombre'], $p['categoria'], $p['unidades'], $p['ingresos'], $p['beneficio'], $p['stock'], $p['estrellas'] ?? '-', $p['puntaje'] ?? '-'])->all();

        return [
            'columnas' => ['Producto', 'Categoría', 'Unidades vendidas', 'Ingresos', 'Beneficio', 'Stock', 'Estrellas', 'Puntaje'],
            'filas' => $filas,
            'totales' => ['TOTAL', '', (int) $todos->sum('unidades'), round($todos->sum('ingresos'), 2), round($todos->sum('beneficio'), 2), '', '', ''],
        ];
    }

    private function reporteInventario(): array
    {
        $productos = Producto::with(['categoria', 'costos'])->orderBy('nombre')->get();
        $filas = $productos->map(fn (Producto $p) => [$p->codigo, $p->nombre, optional($p->categoria)->nombre, $p->stock, (int) $p->stock_minimo, round($p->costo_total, 2), round($p->stock * $p->costo_total, 2), round((float) $p->precio_venta, 2), (int) $p->vendidas_90d, $p->estrellas ?? '-'])->all();

        return [
            'columnas' => ['Código', 'Producto', 'Categoría', 'Stock', 'Mínimo', 'Costo unitario', 'Valor en stock', 'Precio de venta', 'Vendidas (90 d)', 'Estrellas'],
            'filas' => $filas,
            'totales' => ['TOTAL', '', '', (int) array_sum(array_column($filas, 3)), '', '', round(array_sum(array_column($filas, 6)), 2), '', '', ''],
        ];
    }

    private function reporteMovimientos($desde, $hasta): array
    {
        $movs = MovimientoInventario::with(['producto', 'usuario'])->whereBetween('created_at', [$desde, $hasta])->orderBy('id')->get();
        $filas = $movs->map(fn ($m) => [$m->created_at->format('d/m/Y H:i'), optional($m->producto)->nombre, $m->etiqueta(), $m->cantidad, $m->stock_antes, $m->stock_despues, $m->motivo ?? '', optional($m->usuario)->name ?? 'Sistema'])->all();

        return [
            'columnas' => ['Fecha', 'Producto', 'Tipo', 'Cantidad', 'Stock antes', 'Stock después', 'Motivo', 'Usuario'],
            'filas' => $filas,
            'totales' => [],
        ];
    }

    private function reporteFinanzas($desde, $hasta): array
    {
        $movs = MovimientoFinanciero::vigentes()->with(['cuenta', 'categoria'])->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])->orderBy('fecha')->orderBy('id')->get();
        $filas = $movs->map(fn ($m) => [$m->fecha->format('d/m/Y'), ucfirst($m->tipo), $m->categoria->nombre, $m->concepto, $m->cuenta->nombre, $m->metodo_pago ?? '', $m->tipo === 'ingreso' ? round((float) $m->monto, 2) : 0.0, $m->tipo === 'egreso' ? round((float) $m->monto, 2) : 0.0])->all();
        $ing = round(array_sum(array_column($filas, 6)), 2);
        $egr = round(array_sum(array_column($filas, 7)), 2);

        return [
            'columnas' => ['Fecha', 'Tipo', 'Categoría', 'Concepto', 'Cuenta', 'Método', 'Ingreso', 'Egreso'],
            'filas' => $filas,
            'totales' => ['TOTAL', '', '', 'Balance: ' . number_format($ing - $egr, 2, '.', ''), '', '', $ing, $egr],
        ];
    }

    private function reporteCompras($desde, $hasta): array
    {
        $compras = Compra::with(['proveedor', 'cuenta', 'detalles'])->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])->orderBy('fecha')->get();
        $filas = $compras->map(fn ($c) => [$c->id, $c->fecha->format('d/m/Y'), $c->proveedor->nombre, $c->referencia ?? '', $c->cuenta->nombre, (int) $c->detalles->sum('cantidad'), round((float) $c->total, 2)])->all();

        return [
            'columnas' => ['Compra', 'Fecha', 'Proveedor', 'Referencia', 'Cuenta', 'Unidades', 'Total'],
            'filas' => $filas,
            'totales' => ['TOTAL', '', '', '', '', (int) array_sum(array_column($filas, 5)), round(array_sum(array_column($filas, 6)), 2)],
        ];
    }
}
