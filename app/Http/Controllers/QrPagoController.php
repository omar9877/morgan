<?php

namespace App\Http\Controllers;

use App\Support\ImagenOptimizada;
use App\Models\Ajuste;
use App\Models\Carrito;
use App\Models\DetalleOrden;
use App\Models\Orden;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Services\AlertaService;
use App\Services\DescuentoService;
use App\Services\InventarioService;
use App\Support\Ubicaciones;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Pago con QR: el cliente paga desde su banco y avisa con el botón "Ya pagué".
 * Se crea la orden como "Pendiente de verificación" y se reserva el stock;
 * el personal confirma o rechaza el pago desde Admin > Pedidos.
 */
class QrPagoController extends Controller
{
    public function __construct(private InventarioService $inventario, private AlertaService $alertas, private DescuentoService $descuentos)
    {
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'direccion_envio' => 'required|string|max:255',
            'referencia' => 'required|string|max:100',
            'ubicacion_envio' => 'required|string|max:60',
            'monto_pagado' => 'required|numeric|gt:0',
            'comprobante' => ImagenOptimizada::reglas(),
        ], [
            'monto_pagado.required' => 'Escribe el monto que pagaste.',
            'monto_pagado.numeric' => 'El monto pagado debe ser un número.',
            'comprobante.mimes' => 'El comprobante debe ser una imagen (JPG, PNG, WEBP, GIF, BMP, AVIF...).',
            'comprobante.max' => 'La imagen del comprobante pesa demasiado (máximo 60 MB).',
            'direccion_envio.required' => 'Escribe los datos del envío.',
            'direccion_envio.max' => 'Los datos del envío son demasiado largos (máximo 255 caracteres).',
            'ubicacion_envio.required' => 'Elige el departamento o país de destino del envío.',
            'referencia.required' => 'Escribe el número de comprobante o referencia de tu pago.',
            'referencia.max' => 'La referencia es demasiado larga (máximo 100 caracteres).',
        ]);

        if ($validator->fails()) {
            return $this->volverAlCarrito($validator->errors()->first(), 'error')->withInput();
        }

        $destino = Ubicaciones::separar($request->input('ubicacion_envio'));

        if (! $destino) {
            return $this->volverAlCarrito('Elige un destino de envío válido (departamento de Bolivia o país).', 'error')->withInput();
        }

        $ajuste = Ajuste::first();

        if (! $ajuste || ! $ajuste->qrUrl()) {
            return $this->volverAlCarrito('El pago con QR no está disponible por ahora.', 'error');
        }

        $referencia = trim($request->input('referencia'));
        $direccion = trim($request->input('direccion_envio'));
        $montoPagado = round((float) $request->input('monto_pagado'), 2);
        $comprobante = $request->hasFile('comprobante') ? ImagenOptimizada::guardar($request->file('comprobante'), 'comprobantes', 1600) : null;

        try {
            $orden = DB::transaction(function () use ($ajuste, $referencia, $direccion, $montoPagado, $comprobante, $destino) {
                $usuarioId = Auth::id();

                // Bloquea las filas del carrito: un doble clic no puede crear dos órdenes
                $items = Carrito::where('usuario_id', $usuarioId)->lockForUpdate()->get();

                if ($items->isEmpty()) {
                    throw new \DomainException('Tu carrito está vacío.');
                }

                // La misma referencia no puede registrarse dos veces
                if (Orden::where('metodo_pago', 'QR')->where('transaccion_id', $referencia)->exists()) {
                    throw new \DomainException('Esa referencia ya fue registrada. Revisa el número de tu comprobante.');
                }

                $productos = Producto::with(['costos', 'promociones'])
                    ->whereIn('id', $items->pluck('producto_id'))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($items as $item) {
                    $producto = $productos->get($item->producto_id);

                    if (! $producto) {
                        throw new \DomainException('Un producto de tu carrito ya no está disponible.');
                    }

                    if ($producto->stock < $item->cantidad) {
                        throw new \DomainException("Stock insuficiente para {$producto->nombre}. Disponible: {$producto->stock}.");
                    }
                }

                // El total se calcula en el servidor: precio vigente con promociones y cupón
                $calculo = $this->descuentos->calcular(
                    $items->map(fn ($i) => ['producto' => $productos->get($i->producto_id), 'cantidad' => (int) $i->cantidad])->all(),
                    session('cupon_codigo'),
                    Auth::user()
                );

                if (session()->has('cupon_codigo') && $calculo['error']) {
                    session()->forget('cupon_codigo');
                    throw new \DomainException($calculo['error'] . ' Revisa el total actualizado de tu carrito.');
                }

                $total = $calculo['total'];

                // El monto que dijo haber pagado debe coincidir con el total de la compra
                if (abs($montoPagado - round($total, 2)) > 0.01) {
                    throw new \DomainException('El monto pagado (' . number_format($montoPagado, 2, '.', '') . ') no coincide con el total de tu compra (' . number_format($total, 2, '.', '') . '). Paga y escribe el monto exacto.');
                }

                $orden = Orden::create([
                    'usuario_id' => $usuarioId,
                    'total' => round($total, 2),
                    'total_base' => round($total, 2),
                    'divisa' => $ajuste->divisa,
                    'metodo_pago' => 'QR',
                    'origen' => 'web',
                    'monto_pagado' => $montoPagado,
                    'comprobante' => $comprobante,
                    'comprobante_subido_at' => $comprobante ? now() : null,
                    'vence_at' => now()->addHours((int) config('tienda.horas_vencimiento_qr', 24)),
                    'tipo_cambio' => null,
                    'estado_pago' => Orden::PAGO_PENDIENTE,
                    'estado_orden' => 'Pendiente',
                    'transaccion_id' => $referencia,
                    'direccion_envio' => $direccion,
                    'pais' => $destino['pais'],
                    'departamento' => $destino['departamento'],
                ]);

                foreach ($calculo['lineas'] as $linea) {
                    $producto = $linea['producto'];

                    DetalleOrden::create([
                        'orden_id' => $orden->id,
                        'producto_id' => $producto->id,
                        'cantidad' => $linea['cantidad'],
                        'precio' => $linea['precio_final'],
                        'precio_lista' => $linea['precio_lista'],
                        'promocion_id' => $linea['promocion']?->id,
                        'costo' => $producto->costoParaVenta(), // costo al momento de la venta
                    ]);

                    // Se reserva el stock mientras se verifica el pago (queda registrado como movimiento)
                    $this->inventario->mover($producto->id, MovimientoInventario::VENTA, -$linea['cantidad'], [
                        'motivo' => "Pedido QR #{$orden->id} (reserva hasta verificar el pago)",
                        'origen_tipo' => 'orden',
                        'origen_id' => $orden->id,
                    ]);
                }

                $this->descuentos->registrarUso($orden, $calculo, Auth::user());

                Carrito::where('usuario_id', $usuarioId)->delete();
                session()->forget('cupon_codigo');

                return $orden;
            });

            $this->alertas->pagoPendiente($orden);
        } catch (\DomainException $e) {
            $this->borrarComprobante($comprobante);

            return $this->volverAlCarrito($e->getMessage(), 'error');
        } catch (\Throwable $e) {
            $this->borrarComprobante($comprobante);

            // Dos envíos simultáneos con la misma referencia: lo frena el índice único de la base de datos
            if ($e instanceof \Illuminate\Database\QueryException && in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                return $this->volverAlCarrito('Esa referencia ya fue registrada. Revisa el número de tu comprobante.', 'error');
            }

            Log::error('QR: no se pudo registrar la orden', [
                'usuario_id' => Auth::id(),
                'mensaje' => $e->getMessage(),
            ]);

            return $this->volverAlCarrito('Ocurrió un problema al registrar tu pedido. Intenta nuevamente.', 'error');
        }

        session(['ubicacion_envio' => Ubicaciones::juntar($destino['pais'], $destino['departamento'])]);

        return redirect()->route('web.pedidos.index')
            ->with('mensaje', 'Recibimos tu pedido. Lo confirmaremos cuando verifiquemos tu pago.')
            ->with('icono', 'success');
    }

    private function borrarComprobante(?string $ruta): void
    {
        if ($ruta) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($ruta);
        }
    }

    private function volverAlCarrito(string $mensaje, string $icono)
    {
        return redirect()->route('web.carrito.index')
            ->with('mensaje', $mensaje)
            ->with('icono', $icono);
    }
}
