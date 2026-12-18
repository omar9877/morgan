<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Carrito;
use App\Models\Cupon;
use App\Models\Producto;
use App\Services\DescuentoService;
use App\Support\Ubicaciones;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CarritoController extends Controller
{
    public function index(DescuentoService $descuentos)
    {
        if (Auth::guest()) {
            return redirect()->route('web.login')
                ->with('mensaje', 'Debes iniciar sesión para ver tu carrito')
                ->with('icono', 'warning');
        }

        $ajuste = Ajuste::first();

        // whereHas evita errores si algún producto del carrito fue eliminado
        $carritos = Carrito::where('usuario_id', Auth::id())
            ->whereHas('producto')
            ->with(['producto.imagenes', 'producto.promociones'])
            ->get();

        $calculo = $descuentos->calcular($descuentos->itemsDeCarrito($carritos), session('cupon_codigo'), Auth::user());

        // Si el cupón guardado dejó de servir (venció, se agotó...), se avisa y se quita
        if (session()->has('cupon_codigo') && $calculo['error']) {
            session()->flash('mensaje', $calculo['error']);
            session()->flash('icono', 'warning');
            session()->forget('cupon_codigo');
            $calculo = $descuentos->calcular($descuentos->itemsDeCarrito($carritos), null, Auth::user());
        }

        $lineas = collect($calculo['lineas'])->keyBy('carrito_id');
        $total = $calculo['total'];
        $ubicacionEnvio = old('ubicacion_envio', session('ubicacion_envio') ?: Auth::user()->ubicacion() ?: session('ubicacion', ''));

        return view('web.carritos', compact('carritos', 'ajuste', 'total', 'calculo', 'lineas', 'ubicacionEnvio'));
    }

    /** Aplica un código de descuento al carrito del cliente. */
    public function aplicarCupon(Request $request, DescuentoService $descuentos)
    {
        $request->validate(['codigo' => 'required|string|max:40'], ['codigo.required' => 'Escribe el código de descuento.']);

        $codigo = Cupon::normalizarCodigo($request->input('codigo'));

        $carritos = Carrito::where('usuario_id', Auth::id())->whereHas('producto')->with(['producto.promociones'])->get();
        $calculo = $descuentos->calcular($descuentos->itemsDeCarrito($carritos), $codigo, Auth::user());

        if ($carritos->isEmpty()) {
            return back()->with('mensaje', 'Agrega productos al carrito antes de usar un código.')->with('icono', 'info');
        }

        if ($calculo['error'] || ! $calculo['cupon']) {
            return back()->with('mensaje', $calculo['error'] ?: 'No se pudo aplicar el código.')->with('icono', 'error');
        }

        session(['cupon_codigo' => $codigo]);

        $divisa = Ajuste::first()->divisa ?? '';

        return back()->with('mensaje', "Cupón {$codigo} aplicado: ahorras {$divisa} " . \App\Support\Dinero::formato($calculo['descuento_cupon']))->with('icono', 'success');
    }

    public function quitarCupon()
    {
        session()->forget('cupon_codigo');

        return back()->with('mensaje', 'Quitamos el código de descuento.')->with('icono', 'info');
    }

    public function store(Request $request)
    {
        $request->validate([
            'producto_id' => 'required|exists:productos,id',
            'cantidad' => 'required|integer|min:1',
        ]);

        $producto = Producto::findOrFail($request->producto_id);

        $carrito_existe = Carrito::where('usuario_id', Auth::id())
            ->where('producto_id', $request->producto_id)
            ->first();

        // Validar stock en el servidor, sumando lo que ya había en el carrito
        $cantidad_total = ($carrito_existe->cantidad ?? 0) + (int) $request->cantidad;

        if ($cantidad_total > $producto->stock) {
            return redirect()->back()
                ->with('mensaje', "Solo hay {$producto->stock} unidades disponibles")
                ->with('icono', 'error');
        }

        if ($carrito_existe) {
            $carrito_existe->cantidad = $cantidad_total;
            $carrito_existe->save();
        } else {
            Carrito::create([
                'usuario_id' => Auth::id(),
                'producto_id' => $request->producto_id,
                'cantidad' => $request->cantidad,
            ]);
        }

        return redirect()->route('web.carrito.index')
            ->with('mensaje', 'Producto agregado al carrito correctamente')
            ->with('icono', 'success');
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'carrito_id' => ['required', 'integer', 'exists:carritos,id'],
            'cantidad'   => ['required', 'integer', 'min:1'],
            'accion'     => ['nullable', 'in:increase,decrease'],
        ]);

        // Solo el dueño del carrito puede modificar el item; carga el producto de una vez
        $item = Carrito::with('producto')
            ->where('id', $validated['carrito_id'])
            ->where('usuario_id', Auth::id())
            ->firstOrFail();

        // Si se presionó + o -, ajusta la cantidad actual
        $cantidad = match ($validated['accion'] ?? null) {
            'increase' => $validated['cantidad'] + 1,
            'decrease' => $validated['cantidad'] - 1,
            default    => $validated['cantidad'],
        };

        // Nunca bajar de 1
        $cantidad = max(1, $cantidad);

        // Validar stock en el servidor (el max del HTML se puede saltar)
        $stock = $item->producto->stock;

        if ($cantidad > $stock) {
            return redirect()->back()
                ->with('mensaje', "Solo hay {$stock} unidades disponibles")
                ->with('icono', 'error');
        }

        // Evitar escribir en la BD si no hubo cambios
        if ($item->cantidad !== $cantidad) {
            $item->update(['cantidad' => $cantidad]);
        }

        return redirect()->back()
            ->with('mensaje', 'Cantidad actualizada')
            ->with('icono', 'success');
    }

    public function destroy($id)
    {
        $item = Carrito::with('producto')
            ->where('id', $id)
            ->where('usuario_id', Auth::id())
            ->first();

        if (!$item) {
            return redirect()->route('web.carrito.index')
                ->with('mensaje', 'El producto no está en tu carrito')
                ->with('icono', 'error');
        }

        $nombre = $item->producto->nombre ?? 'Producto';
        $item->delete();

        return redirect()->route('web.carrito.index')
            ->with('mensaje', "{$nombre} eliminado del carrito")
            ->with('icono', 'success');
    }

    public function limpiar()
    {
        session()->forget('cupon_codigo');
        $eliminados = Carrito::where('usuario_id', Auth::id())->delete();

        if ($eliminados === 0) {
            return redirect()->back()
                ->with('mensaje', 'Tu carrito ya está vacío')
                ->with('icono', 'info');
        }

        return redirect()->route('web.carrito.index')
            ->with('mensaje', 'Carrito vaciado')
            ->with('icono', 'success');
    }
}