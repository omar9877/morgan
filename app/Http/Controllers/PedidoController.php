<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Orden;
use App\Services\AvisoService;
use App\Services\VentaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Pedidos del panel de administración: ver órdenes, verificar pagos con QR
 * y avanzar el estado de envío.
 */
class PedidoController extends Controller
{
    public function __construct(private VentaService $ventas, private AvisoService $avisos)
    {
    }

    public function index(Request $request)
    {
        // Los pedidos QR sin pago a tiempo se cancelan y devuelven su stock
        $this->ventas->vencerPendientes();

        $ajuste = Ajuste::first();
        $buscar = trim((string) $request->get('buscar'));
        $estado = $request->get('estado');
        $envio = $request->get('envio');
        $metodo = $request->get('metodo');
        $desde = $this->fechaValida($request->get('desde'));
        $hasta = $this->fechaValida($request->get('hasta'));
        $orden = $request->get('orden') === 'antiguos' ? 'antiguos' : 'recientes';

        if (! in_array($estado, [Orden::PAGO_PENDIENTE, Orden::PAGO_COMPLETADO, Orden::PAGO_RECHAZADO], true)) {
            $estado = null;
        }
        if (! in_array($envio, ['Procesando', 'Enviada', 'Entregada', 'Cancelada', Orden::ESTADO_DEVUELTA], true)) {
            $envio = null;
        }

        $metodos = Orden::query()->distinct()->orderBy('metodo_pago')->pluck('metodo_pago')->filter()->values();
        if (! $metodos->contains($metodo)) {
            $metodo = null;
        }

        $query = Orden::with(['usuario' => fn ($q) => $q->withTrashed()])->withCount('detalles')->withSum('detalles as unidades', 'cantidad');

        if ($estado) {
            $query->where('estado_pago', $estado);
        }
        if ($envio) {
            $query->where('estado_orden', $envio);
        }
        if ($metodo) {
            $query->where('metodo_pago', $metodo);
        }
        if ($desde) {
            $query->whereDate('created_at', '>=', $desde);
        }
        if ($hasta) {
            $query->whereDate('created_at', '<=', $hasta);
        }

        if ($buscar !== '') {
            // Los orWhere van agrupados para que no se mezclen con los demás filtros
            $query->where(function ($q) use ($buscar) {
                $q->where('transaccion_id', 'like', '%' . $buscar . '%')
                    ->orWhere('direccion_envio', 'like', '%' . $buscar . '%')
                    ->orWhere('cliente_nombre', 'like', '%' . $buscar . '%')
                    ->orWhereHas('usuario', function ($u) use ($buscar) {
                        $u->withTrashed()->where(function ($w) use ($buscar) {
                            $w->where('name', 'like', '%' . $buscar . '%')
                                ->orWhere('email', 'like', '%' . $buscar . '%');
                        });
                    });

                if (ctype_digit($buscar)) {
                    $q->orWhere('id', (int) $buscar);
                }
            });
        }

        // Los pagos pendientes de verificar salen primero
        $ordenes = $query
            ->orderByRaw('CASE WHEN estado_pago = ? THEN 0 ELSE 1 END', [Orden::PAGO_PENDIENTE])
            ->orderBy('id', $orden === 'antiguos' ? 'asc' : 'desc')
            ->paginate(10)
            ->withQueryString();

        // Resumen para saber de un vistazo qué hay que hacer
        $pagados = Orden::where('estado_pago', Orden::PAGO_COMPLETADO);
        $resumen = [
            'pendientes' => Orden::where('estado_pago', Orden::PAGO_PENDIENTE)->count(),
            'por_preparar' => (clone $pagados)->where('estado_orden', 'Procesando')->count(),
            'en_camino' => (clone $pagados)->where('estado_orden', 'Enviada')->count(),
            'ventas_hoy' => (float) (clone $pagados)->whereDate('pagado_at', today())->sum('total_base'),
            'pedidos_hoy' => (clone $pagados)->whereDate('pagado_at', today())->count(),
        ];
        $pendientes = $resumen['pendientes'];

        return view('admin.pedidos.index', compact('ordenes', 'ajuste', 'pendientes', 'resumen', 'estado', 'envio', 'metodo', 'metodos', 'desde', 'hasta', 'orden', 'buscar'));
    }

    /** Devuelve la fecha (Y-m-d) si es válida; si no, null. */
    private function fechaValida($valor): ?string
    {
        if (! is_string($valor) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)) {
            return null;
        }

        [$a, $m, $d] = array_map('intval', explode('-', $valor));

        return checkdate($m, $d, $a) ? $valor : null;
    }

    public function show($id)
    {
        $ajuste = Ajuste::first();

        $orden = Orden::with([
            'usuario' => fn ($q) => $q->withTrashed(),
            'verificador' => fn ($q) => $q->withTrashed(),
            'detalles.producto.imagenes',
            'devoluciones',
        ])->findOrFail($id);

        return view('admin.pedidos.show', compact('orden', 'ajuste'));
    }

    /** Confirma un pago con QR: la orden pasa a "Procesando" y se registra el ingreso en finanzas. */
    public function confirmar($id)
    {
        if (! $this->ventas->confirmarPago((int) $id)) {
            return redirect()->back()
                ->with('mensaje', 'Este pedido ya no está pendiente de verificación')
                ->with('icono', 'error');
        }

        return redirect()->route('admin.pedidos.show', $id)
            ->with('mensaje', 'Pago confirmado. El pedido pasó a "Procesando"')
            ->with('icono', 'success');
    }

    /** Rechaza un pago con QR: se cancela la orden y se devuelve el stock reservado. */
    public function rechazar(Request $request, $id)
    {
        $request->validate([
            'nota_admin' => 'nullable|string|max:255',
        ]);

        $nota = $request->filled('nota_admin') ? trim($request->nota_admin) : null;

        if (! $this->ventas->cancelarPendiente((int) $id, $nota, Auth::id())) {
            return redirect()->back()
                ->with('mensaje', 'Este pedido ya no está pendiente de verificación')
                ->with('icono', 'error');
        }

        return redirect()->route('admin.pedidos.show', $id)
            ->with('mensaje', 'Pago rechazado. El stock fue devuelto')
            ->with('icono', 'success');
    }

    /** Cambia el estado de envío de una orden ya pagada. */
    public function estado(Request $request, $id)
    {
        $request->validate([
            'estado_orden' => 'required|in:' . implode(',', Orden::ESTADOS_ORDEN),
        ]);

        $orden = Orden::findOrFail($id);

        if ($orden->estado_pago !== Orden::PAGO_COMPLETADO) {
            return redirect()->back()
                ->with('mensaje', 'Solo se puede cambiar el estado de un pedido pagado')
                ->with('icono', 'error');
        }

        $anterior = $orden->estado_orden;
        $orden->update(['estado_orden' => $request->estado_orden]);

        if ($anterior !== $orden->estado_orden) {
            $url = route('web.pedidos.show', $orden->id);
            match ($orden->estado_orden) {
                'Enviada' => $this->avisos->crear($orden->usuario_id, 'pedido_enviado', 'Tu pedido va en camino', "El pedido #{$orden->id} ya fue enviado.", $url),
                'Entregada' => $this->avisos->crear($orden->usuario_id, 'pedido_entregado', 'Pedido entregado', "El pedido #{$orden->id} fue entregado. ¡Gracias por tu compra!", $url),
                default => $this->avisos->crear($orden->usuario_id, 'pedido_preparacion', 'Estamos preparando tu pedido', "El pedido #{$orden->id} está en preparación.", $url),
            };
        }

        return redirect()->route('admin.pedidos.show', $id)
            ->with('mensaje', 'Estado actualizado')
            ->with('icono', 'success');
    }
}
