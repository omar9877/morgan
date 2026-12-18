<?php

namespace App\Http\Controllers;

use Srmklive\PayPal\Services\PayPal as PayPalClient;
use App\Models\Ajuste;
use App\Models\Orden;
use App\Models\Carrito;
use App\Models\DetalleOrden;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use App\Models\MovimientoInventario;
use App\Services\AlertaService;
use App\Services\InventarioService;
use App\Services\VentaService;
use App\Services\DescuentoService;
use App\Support\Pagos;
use App\Support\Ubicaciones;

class PaypalController extends Controller
{

    protected $provider;

    // El proveedor se inicia dentro de los try/catch, para que un error
    // de configuración no rompa toda la página con un 500
    private function iniciarProveedor()
    {
        $this->provider = new PayPalClient;
        $this->provider->setApiCredentials(config('paypal'));
        $this->provider->getAccessToken();
    }

    public function pago(Request $request, DescuentoService $descuentos)
    {
        // Lógica para procesar el pago con PayPal
        if (Auth::guest()) {
            return redirect()->route('web.login')->with('mensaje', 'Debes iniciar sesión para pagar')->with('icono', 'warning');
        }

        if (! Pagos::paypalDisponible()) {
            return redirect()->route('web.carrito.index')->with('mensaje', 'El pago con PayPal no está disponible por ahora. Usa el pago con QR.')->with('icono', 'info');
        }

        $request->validate([
            'direccion_envio' => 'required|string|max:255',
            'ubicacion_envio' => 'required|string|max:60',
        ], [
            'ubicacion_envio.required' => 'Elige el departamento o país de destino del envío.',
        ]);

        $destino = Ubicaciones::separar($request->input('ubicacion_envio'));

        if (! $destino) {
            return redirect()->route('web.carrito.index')->with('mensaje', 'Elige un destino de envío válido (departamento de Bolivia o país).')->with('icono', 'error')->withInput();
        }

        $request->session()->put('paypal_ubicacion', Ubicaciones::juntar($destino['pais'], $destino['departamento']));
        $request->session()->put('ubicacion_envio', Ubicaciones::juntar($destino['pais'], $destino['departamento']));

        $request->session()->put('paypal_metodo', 'PayPal');

        $direccion_formulario = $request->input('direccion_envio');
        $request->session()->put('direccion_envio', $direccion_formulario);

        // El total se calcula en el servidor, no se toma del formulario
        $carritos = Carrito::with(['producto.promociones'])->where('usuario_id', Auth::id())->get();

        if ($carritos->isEmpty()) {
            return redirect()->route('web.carrito.index')->with('mensaje', 'Tu carrito está vacío.')->with('icono', 'warning');
        }

        // Se valida el stock antes de mandar al cliente a PayPal (así no paga por algo que no hay)
        foreach ($carritos as $item) {
            if (! $item->producto) {
                return redirect()->route('web.carrito.index')->with('mensaje', 'Un producto de tu carrito ya no está disponible. Quítalo para continuar.')->with('icono', 'error');
            }
            if ($item->producto->stock < $item->cantidad) {
                return redirect()->route('web.carrito.index')->with('mensaje', "Stock insuficiente para {$item->producto->nombre}. Disponible: {$item->producto->stock}.")->with('icono', 'error');
            }
        }

        // Precio vigente con promociones y cupón, calculado en el servidor
        $calculo = $descuentos->calcular($descuentos->itemsDeCarrito($carritos), session('cupon_codigo'), Auth::user());

        if (session()->has('cupon_codigo') && $calculo['error']) {
            session()->forget('cupon_codigo');

            return redirect()->route('web.carrito.index')->with('mensaje', $calculo['error'] . ' Revisa el total actualizado.')->with('icono', 'warning');
        }

        $total = $calculo['total'];

        // Conversión a dólares con el tipo de cambio configurado en Ajustes
        // (con tasa 1 no cambia el valor). Se guarda en sesión para registrar la misma tasa en la orden.
        $tasa = (float) (Ajuste::first()->tipo_cambio ?? 1);
        if ($tasa <= 0) {
            // Con tipo de cambio 0 o vacío se cobraría el monto en bolivianos como si fueran dólares: mejor no cobrar
            return redirect()->route('web.carrito.index')
                ->with('mensaje', 'El pago con PayPal no está disponible por ahora. Elige pagar con QR o avísanos por WhatsApp.')
                ->with('icono', 'error');
        }
        $total = round($total / $tasa, 2);
        $request->session()->put('paypal_tipo_cambio', $tasa);

        $data = [
            "intent" => "CAPTURE",
            "purchase_units" => [
                [
                    "amount" => [
                        "currency_code" => config('paypal.currency'),
                        "value" => number_format($total, 2, '.', '')
                    ],
                    "description" => "Compra en Mi Tienda Online"
                ]
            ],
            "application_context" => [
                "return_url" => route('web.paypal.gracias'),
                "cancel_url" => route('web.paypal.cancelar'),
            ]
        ];

        try {
            $this->iniciarProveedor();
            $response = $this->provider->createOrder($data);

            if (isset($response['id']) && $response['id'] != null) {
                // Guardamos el id de la orden para validarlo cuando PayPal regrese
                $request->session()->put('paypal_order_id', $response['id']);

                // Redirigir al usuario a PayPal para completar el pago
                foreach ($response['links'] as $link) {
                    if ($link['rel'] === 'approve') {
                        return redirect()->away($link['href']);
                    }
                }
                return redirect()->route('web.carrito.index')->with('mensaje', 'No se pudo redirigir a PayPal.')->with('icono','error');
            } else {
                Log::error('PayPal: respuesta inesperada al crear la orden', ['response' => $response]);
                return redirect()->route('web.carrito.index')->with('mensaje', 'Error al crear la orden de PayPal.')->with('icono','error');
            }
        } catch (\Throwable $e) {
            Log::error('PayPal: error al crear la orden', ['mensaje' => $e->getMessage()]);
            return redirect()->route('web.carrito.index')->with('mensaje', 'Ocurrió un problema con el pago. Intenta nuevamente más tarde.')->with('icono','error');
        }

    }

    public function gracias(Request $request, VentaService $ventas, AlertaService $alertas, InventarioService $inventario, DescuentoService $descuentos)
    {
        $token = $request->query('token');

        // El token debe existir y ser el de la orden que este usuario inició
        if (!$token || $token !== $request->session()->get('paypal_order_id')) {
            return redirect()->route('web.carrito.index')->with('mensaje', 'Pago no válido.')->with('icono', 'error');
        }

        try {
            $this->iniciarProveedor();
            $response = $this->provider->capturePaymentOrder($token);

            if (!(isset($response['status']) && $response['status'] == 'COMPLETED')) {
                Log::warning('PayPal: pago no completado', ['response' => $response]);
                return redirect()->route('web.carrito.index')->with('mensaje', 'El pago no se completó correctamente.')->with('icono', 'error');
            }

            $DatosPago = $response['purchase_units'][0]['payments']['captures'][0];
            $total = $DatosPago['amount']['value'];
            $transaccion_id = $DatosPago['id'];
            $divisa = $DatosPago['amount']['currency_code'];
            $direccion_envio = $request->session()->get('direccion_envio', 'No proporcionada');
            $tipo_cambio = $request->session()->get('paypal_tipo_cambio');
            $metodo = 'PayPal';
            $usuario_id = Auth::id();
            $destino = Ubicaciones::separar($request->session()->get('paypal_ubicacion')) ?? ['pais' => null, 'departamento' => null];
            $codigoCupon = $request->session()->get('cupon_codigo');

            // Ya se capturó el pago: se limpia para que no se repita al recargar
            $request->session()->forget('paypal_order_id');

            try {
                $orden = DB::transaction(function () use ($inventario, $descuentos, $destino, $codigoCupon, $metodo, $total, $divisa, $tipo_cambio, $DatosPago, $transaccion_id, $direccion_envio, $usuario_id) {
                    $orden = Orden::create([
                        'usuario_id' => $usuario_id,
                        'total' => $total,
                        'divisa' => $divisa,
                        'metodo_pago' => $metodo,
                        'origen' => 'web',
                        'tipo_cambio' => $tipo_cambio,
                        'estado_pago' => $DatosPago['status'],
                        'estado_orden' => 'Procesando',
                        'pagado_at' => now(),
                        'transaccion_id' => $transaccion_id,
                        'direccion_envio' => $direccion_envio,
                        'pais' => $destino['pais'],
                        'departamento' => $destino['departamento'],
                    ]);

                    $carritos = Carrito::with(['producto.costos', 'producto.promociones'])->where('usuario_id', $usuario_id)->get()->sortBy('producto_id');

                    foreach ($carritos as $item) {
                        if (! $item->producto) {
                            throw new \DomainException('Un producto del carrito ya no está disponible.');
                        }
                    }

                    // El cliente ya pagó con ese cupón: se respeta aunque haya cambiado algo mientras pagaba
                    $calculo = $descuentos->calcular($descuentos->itemsDeCarrito($carritos), $codigoCupon, Auth::user(), true);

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

                        // Descuenta el stock con bloqueo y deja el movimiento registrado
                        $inventario->mover($producto->id, MovimientoInventario::VENTA, -$linea['cantidad'], [
                            'motivo' => "Venta online #{$orden->id} ({$metodo})",
                            'origen_tipo' => 'orden',
                            'origen_id' => $orden->id,
                        ]);
                    }

                    foreach ($carritos as $item) {
                        $item->delete();
                    }

                    $orden->update(['total_base' => round($calculo['total'], 2)]);
                    $descuentos->registrarUso($orden, $calculo, Auth::user(), true);

                    return $orden;
                });
            } catch (\Throwable $e) {
                // El pago ya se cobró en PayPal: se avisa al administrador y se le da al cliente su código
                Log::error('PayPal: pago cobrado pero falló el guardado de la orden', [
                    'transaccion_id' => $transaccion_id,
                    'usuario_id' => $usuario_id,
                    'mensaje' => $e->getMessage(),
                ]);
                try {
                    $alertas->error('Pago de PayPal cobrado sin pedido', "Método {$metodo}. Código {$transaccion_id}, {$divisa} {$total}. Motivo: " . $e->getMessage() . ' Hay que reembolsarlo o registrar el pedido a mano.');
                } catch (\Throwable $ignorar) {
                }

                return redirect()->route('web.carrito.index')->with('mensaje', 'Tu pago se procesó, pero hubo un problema al registrar el pedido. Contáctanos con este código: ' . $transaccion_id)->with('icono', 'error');
            }

            $request->session()->forget(['direccion_envio', 'paypal_tipo_cambio', 'paypal_metodo', 'paypal_ubicacion', 'cupon_codigo']);

            // Ingreso en finanzas, estrellas y alertas (si algo falla aquí, la venta ya está guardada)
            $ventas->finalizarVenta($orden);

            return redirect()->route('web.paypal.orden_completado')->with('mensaje', 'Pago realizado con éxito. ¡Gracias por tu compra!')->with('icono', 'success');

        } catch (\Throwable $e) {
            Log::error('PayPal: error al capturar el pago', ['mensaje' => $e->getMessage()]);
            return redirect()->route('web.carrito.index')->with('mensaje', 'Ocurrió un problema al confirmar el pago.')->with('icono', 'error');
        }
    }

    public function orden_completado(Request $request)
    {
        // Lógica para la página de orden completada    
        return view('web.orden_completado');
    }

    public function cancelar()
    {
        // Lógica para la página de cancelación del pago
        return redirect()->route('web.carrito.index')->with('mensaje', 'Cancelaste el pago. Tu carrito sigue guardado.')->with('icono', 'info');
    }
}