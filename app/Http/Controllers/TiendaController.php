<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Services\PortadaService;
use App\Models\EmpresaEncomienda;
use App\Models\Orden;
use App\Models\Producto;
use App\Models\Promocion;
use App\Models\PuntoEntrega;
use App\Models\TarifaDomicilio;
use Illuminate\Http\Request;

/**
 * Vistas públicas de la tienda: catálogo, categorías, cómo comprar,
 * rastreo de pedidos, lugares de envío y contacto.
 */
class TiendaController extends Controller
{
    private const ORDENES = [
        'recientes'   => ['id', 'desc'],
        'precio_asc'  => ['precio_venta', 'asc'],
        'precio_desc' => ['precio_venta', 'desc'],
        'nombre'      => ['nombre', 'asc'],
    ];

    private function listar(Request $request, $consulta)
    {
        $orden = $request->input('orden', 'recientes');
        if (! isset(self::ORDENES[$orden])) {
            $orden = 'recientes';
        }
        [$columna, $direccion] = self::ORDENES[$orden];

        return $consulta->with(['imagenes', 'promociones'])
            ->orderBy($columna, $direccion)
            ->paginate(12)
            ->withQueryString();
    }

    /** Categorías con el número de productos que realmente se pueden comprar (con stock) y su foto para los círculos. */
    private function categoriasConStock()
    {
        return app(PortadaService::class)->categoriasConFoto();
    }

    /** Apartado "Productos retirados y agotados": lo que ya no se puede comprar. */
    public function retirados(Request $request)
    {
        $buscar = trim((string) $request->input('q'));
        $estado = in_array($request->input('estado'), ['agotado', 'retirado'], true) ? $request->input('estado') : null;

        $consulta = Producto::agotadosORetirados()->with(['imagenes', 'categoria']);

        if ($estado === 'retirado') {
            $consulta->whereNotNull('deleted_at');
        } elseif ($estado === 'agotado') {
            $consulta->whereNull('deleted_at');
        }

        if ($buscar !== '') {
            $patron = "%{$buscar}%";
            $consulta->where(function ($q) use ($patron) {
                $q->where('nombre', 'LIKE', $patron)->orWhere('descripcion_corta', 'LIKE', $patron);
            });
        }

        return view('web.retirados', [
            'ajuste' => Ajuste::first(),
            'productos' => $consulta->orderBy('nombre')->paginate(12)->withQueryString(),
            'buscar' => $buscar,
            'estado' => $estado,
        ]);
    }

    public function productos(Request $request)
    {
        return view('web.catalogo', [
            'ajuste' => Ajuste::first(),
            'titulo' => 'Todos los productos',
            'categoriaActual' => null,
            'categorias' => $this->categoriasConStock(),
            'productos' => $this->listar($request, Producto::disponibles()),
        ]);
    }

    /**
     * Productos con descuento o en promoción (según la clase). Salen de lo que se configura en el panel:
     * si se pausa o vence una promoción, desaparece sola de aquí.
     */
    public function ofertas(Request $request, string $clase)
    {
        abort_unless(in_array($clase, ['descuento', 'promocion'], true), 404);

        $vigentes = Promocion::vigentes()->where('clase', $clase)->withCount('productos')->orderBy('fecha_fin')->get();

        $promocionId = (int) $request->input('promocion');
        $consulta = Producto::disponibles()->conOferta($clase);

        if ($promocionId && $vigentes->contains('id', $promocionId)) {
            $consulta->whereHas('promociones', fn ($q) => $q->where('promociones.id', $promocionId));
        }

        return view('web.ofertas', [
            'ajuste' => Ajuste::first(),
            'clase' => $clase,
            'titulo' => $clase === 'descuento' ? 'Productos en descuento' : 'Productos en promoción',
            'vigentes' => $vigentes,
            'promocionActual' => $promocionId,
            'categoriaActual' => null,
            'productos' => $this->listar($request, $consulta),
        ]);
    }

    public function categorias()
    {
        return view('web.categorias', [
            'ajuste' => Ajuste::first(),
            'categorias' => $this->categoriasConStock(),
        ]);
    }

    public function categoria(Request $request, string $slug)
    {
        $categoria = Categoria::where('slug', $slug)->firstOrFail();

        return view('web.catalogo', [
            'ajuste' => Ajuste::first(),
            'titulo' => $categoria->nombre,
            'categoriaActual' => $categoria,
            'categorias' => $this->categoriasConStock(),
            'productos' => $this->listar($request, $categoria->productos()->disponibles()),
        ]);
    }

    public function comoComprar()
    {
        return view('web.como_comprar', ['ajuste' => Ajuste::first()]);
    }

    public function rastrear()
    {
        return view('web.rastrear', ['ajuste' => Ajuste::first(), 'orden' => null, 'buscado' => false]);
    }

    public function consultarPedido(Request $request)
    {
        $datos = $request->validate([
            'pedido' => 'required|integer|min:1',
            'referencia' => 'required|string|max:100',
        ], [
            'pedido.required' => 'Escribe el número de tu pedido.',
            'pedido.integer' => 'El número de pedido debe ser un número.',
            'referencia.required' => 'Escribe la referencia o comprobante de tu pago.',
        ]);

        // Se pide el número de pedido Y la referencia de pago: solo quien hizo la compra puede verlo
        $orden = Orden::where('id', $datos['pedido'])
            ->where('transaccion_id', trim($datos['referencia']))
            ->first();

        return view('web.rastrear', ['ajuste' => Ajuste::first(), 'orden' => $orden, 'buscado' => true]);
    }

    public function envios()
    {
        return view('web.envios', [
            'ajuste' => Ajuste::first(),
            'medios' => config('envios.medios'),
            'departamentos' => config('envios.departamentos'),
        ]);
    }

    /** Entrega en mano: puntos de encuentro en La Paz y El Alto, clasificados por ciudad y zona. */
    public function entregaEnMano()
    {
        $puntos = PuntoEntrega::activos()->with('imagenes')
            ->orderBy('ciudad')->orderBy('zona')->orderBy('orden')->orderBy('nombre')
            ->get()
            ->groupBy('ciudad')
            ->map(fn ($porCiudad) => $porCiudad->groupBy('zona'));

        return view('web.entrega_mano', ['ajuste' => Ajuste::first(), 'puntos' => $puntos]);
    }

    /** Entregas a domicilio con costo adicional, por ciudad y zona. */
    public function domicilio()
    {
        $tarifas = TarifaDomicilio::activas()
            ->orderBy('ciudad')->orderBy('orden')->orderBy('zona')
            ->get()
            ->groupBy('ciudad');

        return view('web.domicilio', ['ajuste' => Ajuste::first(), 'tarifas' => $tarifas]);
    }

    /** Empresas de encomienda por flota o aéreas, con sus precios por departamento. */
    public function encomiendas(Request $request, string $tipo)
    {
        abort_unless(array_key_exists($tipo, EmpresaEncomienda::TIPOS), 404);

        $departamentos = array_keys(config('envios.departamentos'));
        $departamento = in_array($request->input('departamento'), $departamentos, true) ? $request->input('departamento') : null;

        $empresas = EmpresaEncomienda::activas()->where('tipo', $tipo)
            ->with(['tarifas' => function ($q) use ($departamento) {
                $q->activas()->orderBy('departamento')->orderBy('precio');
                if ($departamento) {
                    $q->where('departamento', $departamento);
                }
            }])
            ->orderBy('nombre')
            ->get()
            // con un departamento elegido, solo las empresas que llegan allí
            ->filter(fn ($e) => ! $departamento || $e->tarifas->isNotEmpty())
            ->values();

        return view('web.encomiendas', [
            'ajuste' => Ajuste::first(),
            'tipo' => $tipo,
            'tipoNombre' => EmpresaEncomienda::TIPOS[$tipo],
            'empresas' => $empresas,
            'departamentos' => $departamentos,
            'departamento' => $departamento,
        ]);
    }

    public function contacto()
    {
        return view('web.contacto', ['ajuste' => Ajuste::first()]);
    }
}
