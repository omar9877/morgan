<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Alerta;
use App\Models\Categoria;
use App\Models\Orden;
use App\Models\Producto;
use App\Models\User;
use App\Services\AlertaService;
use App\Services\EstadisticasService;
use App\Models\Cupon;
use App\Models\Promocion;
use App\Services\FinanzasService;
use App\Services\GeoEstadisticasService;
use Spatie\Permission\Models\Role;

class AdminController extends Controller
{
    public function index(EstadisticasService $stats, FinanzasService $finanzas, AlertaService $alertas, GeoEstadisticasService $geo)
    {
        $alertas->sincronizarSiHaceFalta();

        $hoy = $stats->totales($stats->serie(now()->startOfDay(), now()->endOfDay(), 'dia'));
        $mes = $stats->totales($stats->serie(now()->startOfMonth(), now()->endOfDay(), 'mes'));

        $kpis = [
            'ventas_hoy' => $hoy['ingresos'],
            'pedidos_hoy' => $hoy['pedidos'],
            'ventas_mes' => $mes['ingresos'],
            'beneficio_mes' => $mes['beneficio_neto'],
            'margen_mes' => $mes['margen'],
            'saldo' => $finanzas->saldoTotal(),
            'por_verificar' => Orden::where('estado_pago', Orden::PAGO_PENDIENTE)->count(),
            'agotados' => Producto::where('stock', '<=', 0)->count(),
            'por_reponer' => Alerta::activas()->whereIn('tipo', ['por_agotarse', 'stock_bajo'])->count(),
        ];

        // Pedidos de la tienda en línea por estado (cada pedido cuenta en un solo estado)
        $online = Orden::where('origen', 'web');
        $pagados = (clone $online)->where('estado_pago', Orden::PAGO_COMPLETADO);
        $pedidosEstado = [
            'recibidos' => (clone $online)->count(),
            'pendientes' => (clone $online)->where('estado_pago', Orden::PAGO_PENDIENTE)->count(),
            'preparacion' => (clone $pagados)->where('estado_orden', 'Procesando')->count(),
            'enviados' => (clone $pagados)->where('estado_orden', 'Enviada')->count(),
            'entregados' => (clone $pagados)->where('estado_orden', 'Entregada')->count(),
            'cancelados' => (clone $online)->where(fn ($q) => $q->where('estado_orden', 'Cancelada')->orWhere('estado_pago', Orden::PAGO_RECHAZADO))->count(),
        ];

        // Descuentos activos y dónde están los clientes (solo para quien puede verlos)
        $ofertas = null;
        if (auth()->user()->can('promociones.gestionar')) {
            $ofertas = [
                'promociones' => Promocion::vigentes()->count(),
                'productos' => Producto::conOferta()->count(),
                'cupones' => Cupon::where('activo', true)->whereDate('fecha_inicio', '<=', now()->toDateString())
                    ->where(fn ($q) => $q->whereNull('fecha_fin')->orWhereDate('fecha_fin', '>=', now()->toDateString()))->count(),
                'usos' => (int) Cupon::sum('usos_count'),
            ];
        }

        $geografia = null;
        if (auth()->user()->can('estadisticas.ver')) {
            $datosGeo = $geo->datos(now()->subDays(29)->startOfDay(), now()->endOfDay());
            $geografia = [
                'kpis' => $datosGeo['kpis'],
                'departamentos' => array_slice($datosGeo['departamentos'], 0, 4),
                'maximo' => max(1, (float) collect($datosGeo['departamentos'])->max('ingresos')),
            ];
        }

        return view('admin.index', [
            'ofertas' => $ofertas,
            'geografia' => $geografia,
            'ajuste' => Ajuste::first(),
            'kpis' => $kpis,
            'pedidosEstado' => $pedidosEstado,
            'alertas' => Alerta::activas()->orderByRaw("CASE prioridad WHEN 'alta' THEN 1 WHEN 'media' THEN 2 ELSE 3 END")->latest('id')->take(8)->get(),
            'masVendidos' => Producto::where('vendidas_90d', '>', 0)->orderByDesc('vendidas_90d')->take(5)->get(),
            'total_roles' => Role::count(),
            'total_usuarios' => User::whereDoesntHave('roles', fn ($q) => $q->where('name', 'SUPER ADMIN'))->count(),
            'total_categorias' => Categoria::count(),
            'total_productos' => Producto::count(),
        ]);
    }
}
