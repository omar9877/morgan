<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Producto;
use App\Services\PortadaService;
use Illuminate\Http\Request;

class WebController extends Controller
{
    public function index(PortadaService $portada)
    {
        $ajuste = Ajuste::first();

        $ofertas = $portada->ofertas();
        $masVendidos = $portada->masVendidos();
        $nuevos = $portada->nuevos();
        $heroProductos = $portada->productosDeLaPortada($ofertas, $masVendidos, $nuevos);

        // Personalización del administrador
        $secciones = $portada->secciones();
        $banners = $portada->bannersVigentes();
        $beneficios = $portada->beneficios();
        $acerca = $portada->acerca();
        $redes = $portada->redes();

        return view('web.index', compact(
            'ajuste', 'ofertas', 'masVendidos', 'nuevos', 'heroProductos',
            'secciones', 'banners', 'beneficios', 'acerca', 'redes'
        ));
    }

    /**
     * Búsqueda de la tienda. Los resultados con stock salen arriba; lo agotado o retirado
     * que coincida con la búsqueda se muestra aparte, en "Productos retirados y agotados".
     */
    public function buscar_producto(Request $request)
    {
        $ajuste = Ajuste::first();
        $query = trim((string) $request->input('producto'));
        $patron = '%' . $query . '%';

        $coincide = function ($q) use ($patron) {
            $q->where('nombre', 'LIKE', $patron)
                ->orWhere('descripcion_corta', 'LIKE', $patron);
        };

        $productos = Producto::disponibles()->with(['imagenes', 'promociones'])
            ->where($coincide)
            ->orderBy('nombre', 'ASC')
            ->paginate(8)
            ->withQueryString();

        $retirados = Producto::agotadosORetirados()->with('imagenes')
            ->where($coincide)
            ->orderBy('nombre', 'ASC')
            ->limit(12)
            ->get();

        return view('web.buscar', compact('ajuste', 'productos', 'query', 'retirados'));
    }
}
