<?php

namespace App\Http\Controllers;

use App\Support\ImagenOptimizada;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage; 


App::setLocale('es'); // Establece el idioma a español

use App\Models\Ajuste;
use App\Models\Producto;
use Illuminate\Http\Request;

class AjusteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    /* public function index()
    {
        $ajuste = Ajuste::first();
        $jsonData = file_get_contents('https://api.hilariweb.com/divisas');
        $divisas = json_decode($jsonData, true);
            return view('admin.ajustes.index', compact('divisas', 'ajuste'));
    } */

    //solucion temporal que le puse
    public function index()
{
    $ajuste = Ajuste::first();
    
    // Intentar obtener divisas
    try {
        // Con tiempo máximo de espera: si la API no responde, Ajustes no se queda colgado
        $contexto = stream_context_create(['http' => ['timeout' => 3]]);
        $jsonData = file_get_contents('https://api.hilariweb.com/divisas', false, $contexto);
        $divisas = $jsonData === false ? [] : json_decode($jsonData, true);
        
        // Si la decodificación falla o no es array, usar array vacío
        if (!is_array($divisas)) {
            $divisas = [];
        }
    } catch (\Exception $e) {
        // Si hay cualquier error (conexión, etc.), usar array vacío
        $divisas = [];
    }
    
    return view('admin.ajustes.index', compact('divisas', 'ajuste'));
}

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */

public function store(Request $request)
{
    //return response()->json($request->all());
    $ajuste= Ajuste::first();
   $rules = [
            'nombre'     => 'required|string|max:255',
            'descripcion'=> 'required|string|max:255',
            'sucursal'   => 'required|string|max:255',
            'direccion'  => 'required|string',
            'telefono'   => 'required|string|max:255',
            'email'      => 'required|email|max:255',
            'divisa'     => 'required|string|max:10',
            'porcentaje_ganancia' => 'required|numeric|min:0|max:99.99', // margen sobre la venta (F9): menor que 100
            'tipo_cambio' => 'required|numeric|gt:0',
            'pagina_web' => 'nullable|url|max:255',
        ];
        
     if ($ajuste) {
            $rules['logo']         = ImagenOptimizada::reglas(ImagenOptimizada::MAXIMO_KB, true, true);
            $rules['imagen_login'] = ImagenOptimizada::reglas(ImagenOptimizada::MAXIMO_KB, true, true);
        } else {
            $rules['logo']         = ImagenOptimizada::reglas(ImagenOptimizada::MAXIMO_KB, true, true, true);
            $rules['imagen_login'] = ImagenOptimizada::reglas(ImagenOptimizada::MAXIMO_KB, true, true, true);
        }
    // QR de pago: opcional; sin SVG (un SVG puede llevar scripts)
    $rules['qr_pago'] = ImagenOptimizada::reglas();
    // WhatsApp: opcional; se valida que sea un número o un enlace oficial de WhatsApp
    $rules['whatsapp'] = ['nullable', 'string', 'max:255', function ($atributo, $valor, $fail) {
        if (filled($valor) && Ajuste::enlaceWhatsapp($valor) === null) {
            $fail('Escribe un número con código de país (ej. 59171234567) o un enlace de WhatsApp (wa.me).');
        }
    }];
    $rules['whatsapp_mensaje'] = 'nullable|string|max:255';
    $request->validate($rules);

   if (!$ajuste) {
            $ajuste = new Ajuste();
        }



         $ajuste->nombre      = $request->nombre;
        $ajuste->descripcion = $request->descripcion;
        $ajuste->sucursal    = $request->sucursal;
        $ajuste->direccion   = $request->direccion;
        $ajuste->telefono    = $request->telefono;
        $ajuste->email       = $request->email;
        $ajuste->divisa      = $request->divisa;
        $ajuste->porcentaje_ganancia = $request->porcentaje_ganancia;
        $ajuste->tipo_cambio = $request->tipo_cambio;
        $ajuste->whatsapp = $request->filled('whatsapp') ? trim($request->whatsapp) : null;
        $ajuste->whatsapp_mensaje = $request->filled('whatsapp_mensaje') ? trim($request->whatsapp_mensaje) : null;
        $ajuste->pagina_web  = $request->pagina_web;
    
    if ($request->hasFile('logo')) {
            if ($ajuste->logo && Storage::disk('public')->exists($ajuste->logo)) {
                Storage::disk('public')->delete($ajuste->logo);
            }
            $ajuste->logo = ImagenOptimizada::guardar($request->file('logo'), 'logos', 1000);
        }

if ($request->hasFile('imagen_login')) {
            if ($ajuste->imagen_login && Storage::disk('public')->exists($ajuste->imagen_login)) {
                Storage::disk('public')->delete($ajuste->imagen_login);
            }
            $ajuste->imagen_login = ImagenOptimizada::guardar($request->file('imagen_login'), 'imagenes_login', 1600);
        }

    if ($request->hasFile('qr_pago')) {
        // Reemplaza el QR anterior y borra su archivo
        if ($ajuste->qr_pago && Storage::disk('public')->exists($ajuste->qr_pago)) {
            Storage::disk('public')->delete($ajuste->qr_pago);
        }
        $ajuste->qr_pago = ImagenOptimizada::guardar($request->file('qr_pago'), 'qr_pagos', 1200, true);
    } elseif ($request->boolean('eliminar_qr') && $ajuste->qr_pago) {
        // Casilla "Quitar el QR actual"
        Storage::disk('public')->delete($ajuste->qr_pago);
        $ajuste->qr_pago = null;
    }

    $ajuste->save();

    // Solo si se marcó la casilla: recalcula el precio de venta de TODOS los productos
    if ($request->boolean('recalcular')) {
        Producto::with('costos')->chunkById(100, function ($productos) use ($ajuste) {
            foreach ($productos as $producto) {
                $producto->recalcularPrecio($ajuste);
            }
        });
    }

return redirect()->route('admin.ajustes.index')
        ->with('mensaje', 'Se guardo los cambios exitosamente.')
        ->with('icono', 'success'); }

    /**
     * Botón "Recalcular precios": guarda el % de ganancia y el tipo de cambio del formulario
     * y recalcula el precio de venta de TODOS los productos con esos valores.
     * Con "usar_global" también quita el % propio de cada producto (todos usan el global).
     */
    public function recalcular(Request $request)
    {
        $datos = $request->validate([
            'porcentaje_ganancia' => 'required|numeric|min:0|max:99.99', // margen sobre la venta (F9): menor que 100
            'tipo_cambio' => 'required|numeric|gt:0',
        ]);

        $ajuste = Ajuste::first();

        if (! $ajuste) {
            return redirect()->route('admin.ajustes.index')
                ->with('mensaje', 'Primero guarda los ajustes de la tienda.')
                ->with('icono', 'error');
        }

        $quitarPropios = $request->boolean('usar_global');
        $actualizados = 0;

        DB::transaction(function () use ($ajuste, $datos, $quitarPropios, &$actualizados) {
            $ajuste->porcentaje_ganancia = $datos['porcentaje_ganancia'];
            $ajuste->tipo_cambio = $datos['tipo_cambio'];
            $ajuste->save();

            if ($quitarPropios) {
                Producto::query()->update(['porcentaje_ganancia' => null]);
            }

            Producto::$motivoHistorial = 'Recálculo masivo de precios';
            Producto::with('costos')->chunkById(100, function ($productos) use ($ajuste, &$actualizados) {
                foreach ($productos as $producto) {
                    $producto->recalcularPrecio($ajuste);
                    $actualizados++;
                }
            });
        });

        Producto::$motivoHistorial = null;

        $conPropio = $quitarPropios ? 0 : Producto::whereNotNull('porcentaje_ganancia')->count();

        $mensaje = "Se recalcularon los precios de {$actualizados} producto(s).";
        if ($conPropio > 0) {
            $mensaje .= " {$conPropio} tienen su propio % de ganancia y no usan el global.";
        }

        return redirect()->route('admin.ajustes.index')
            ->with('mensaje', $mensaje)
            ->with('icono', 'success');
    }

    /**
     * Display the specified resource.
     */
    public function show(Ajuste $ajuste)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Ajuste $ajuste)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Ajuste $ajuste)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Ajuste $ajuste)
    {
        //
    }
}
