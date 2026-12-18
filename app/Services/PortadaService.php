<?php

namespace App\Services;

use App\Models\Banner;
use App\Models\Categoria;
use App\Models\PortadaConfig;
use App\Models\PortadaFoto;
use App\Models\Producto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Datos de la portada de la tienda. Todo sale de la información real del sistema
 * (productos, promociones, ventas de los últimos 90 días); nada se inventa.
 */
class PortadaService
{
    /**
     * TODAS las categorías, con el número de productos que se pueden comprar (con stock) y su foto.
     * A cada una se le agregan:
     *  - foto_auto:     foto del producto más vendido/reciente de la categoría (si no tiene foto propia)
     *  - foto_producto: foto del producto elegido en el administrador para el círculo de la tarjeta grande
     * Se usa en Categorías, Productos y en cada categoría (círculos y tarjetas grandes).
     */
    public function categoriasConFoto(): Collection
    {
        $categorias = Categoria::withCount(['productos' => fn ($q) => $q->where('stock', '>', 0)])
            ->orderBy('nombre')
            ->get();

        if ($categorias->isEmpty()) {
            return $categorias;
        }

        // Una sola consulta: la primera foto de cada producto disponible, el más vendido primero.
        $primeraFotoPorProducto = DB::table('producto_imagenes')
            ->selectRaw('MIN(id) as id')
            ->groupBy('producto_id');

        $filas = DB::table('productos as p')
            ->join('producto_imagenes as pi', 'pi.producto_id', '=', 'p.id')
            ->whereIn('pi.id', $primeraFotoPorProducto)
            ->whereNull('p.deleted_at')
            ->where('p.stock', '>', 0)
            ->whereIn('p.categoria_id', $categorias->pluck('id'))
            ->orderByDesc('p.vendidas_90d')
            ->orderByDesc('p.id')
            ->get(['p.id as producto_id', 'p.categoria_id', 'pi.imagen']);

        $auto = $filas->unique('categoria_id')->keyBy('categoria_id');
        $fotoDeProducto = $filas->keyBy('producto_id');

        foreach ($categorias as $categoria) {
            $rutaAuto = $auto->get($categoria->id)?->imagen;
            $categoria->setAttribute('foto_auto', $rutaAuto ? asset('storage/' . $rutaAuto) : null);

            // Producto elegido a mano: solo vale si pertenece a la categoría, tiene stock y tiene foto.
            $elegido = $categoria->producto_destacado_id ? $fotoDeProducto->get($categoria->producto_destacado_id) : null;
            if ($elegido && (int) $elegido->categoria_id === (int) $categoria->id) {
                $categoria->setAttribute('foto_producto', asset('storage/' . $elegido->imagen));
            }
        }

        return $categorias;
    }

    /** Productos con una promoción o descuento vigente (se usa el sistema actual de Promocion). */
    public function ofertas(int $limite = 8): Collection
    {
        return Producto::disponibles()->conOferta()
            ->with(['imagenes', 'promociones'])
            ->latest('id')
            ->take($limite)
            ->get();
    }

    /** Más vendidos según las ventas reales de 90 días. Vacío si todavía no hay ventas. */
    public function masVendidos(int $limite = 8): Collection
    {
        return Producto::disponibles()
            ->with(['imagenes', 'promociones'])
            ->where('vendidas_90d', '>', 0)
            ->orderByDesc('vendidas_90d')
            ->orderByDesc('puntaje_popularidad')
            ->take($limite)
            ->get();
    }

    /** Últimas incorporaciones al catálogo, según su fecha de creación. */
    public function nuevos(int $limite = 8): Collection
    {
        return Producto::disponibles()
            ->with(['imagenes', 'promociones'])
            ->latest('created_at')
            ->latest('id')
            ->take($limite)
            ->get();
    }

    /**
     * Productos con foto para la portada principal: primero las ofertas, luego los más vendidos
     * y por último los nuevos, sin repetir.
     */
    public function productosDeLaPortada(Collection ...$listas): Collection
    {
        return collect($listas)
            ->flatten(1)
            ->filter(fn ($p) => $p->imagenes->isNotEmpty())
            ->unique('id')
            ->take(3)
            ->values();
    }

    /* ------------------------------------------------------------------
     |  Secciones configurables de la portada (módulo de personalización)
     | ------------------------------------------------------------------ */

    /** Todas las secciones que existen, en su orden por defecto. La clave es también el nombre del parcial. */
    public const SECCIONES = [
        'banners' => 'Banners promocionales',
        'ofertas' => 'Productos en oferta',
        'mas_vendidos' => 'Los más vendidos',
        'nuevos' => 'Nuevos productos',
        'beneficios' => 'Beneficios de la tienda',
        'acerca' => 'Acerca de nosotros',
        'redes' => 'Redes sociales',
    ];

    public const ICONOS_BENEFICIO = [
        'bi-truck' => 'Camión (envíos)',
        'bi-headset' => 'Auriculares (atención)',
        'bi-shield-check' => 'Escudo (compra segura)',
        'bi-credit-card' => 'Tarjeta (pagos)',
        'bi-qr-code' => 'Código QR (pago QR)',
        'bi-award' => 'Medalla (calidad)',
        'bi-geo-alt' => 'Ubicación',
        'bi-whatsapp' => 'WhatsApp',
        'bi-box-seam' => 'Paquete',
        'bi-arrow-repeat' => 'Cambios y devoluciones',
        'bi-clock' => 'Reloj (horarios)',
        'bi-star' => 'Estrella',
    ];

    public const REDES = [
        'facebook' => ['Facebook', 'bi-facebook'],
        'instagram' => ['Instagram', 'bi-instagram'],
        'tiktok' => ['TikTok', 'bi-tiktok'],
        'youtube' => ['YouTube', 'bi-youtube'],
        'whatsapp' => ['WhatsApp', 'bi-whatsapp'],
        'x' => ['X', 'bi-twitter-x'],
    ];

    /**
     * Orden y visibilidad guardados en el administrador. Si falta alguna sección nueva se agrega al final
     * visible; si hay claves que ya no existen se ignoran.
     *
     * @return array<int, array{clave: string, visible: bool}>
     */
    public function secciones(): array
    {
        $guardadas = PortadaConfig::obtener('secciones', []);
        $resultado = [];
        $vistas = [];

        foreach ($guardadas as $fila) {
            $clave = $fila['clave'] ?? null;
            if ($clave && isset(self::SECCIONES[$clave]) && ! isset($vistas[$clave])) {
                $resultado[] = ['clave' => $clave, 'visible' => (bool) ($fila['visible'] ?? true)];
                $vistas[$clave] = true;
            }
        }
        foreach (array_keys(self::SECCIONES) as $clave) {
            if (! isset($vistas[$clave])) {
                $resultado[] = ['clave' => $clave, 'visible' => true];
            }
        }

        return $resultado;
    }

    public function bannersVigentes(): Collection
    {
        return Banner::vigentes()->get();
    }

    /** Solo beneficios con título: nunca se muestra un servicio que el administrador no escribió. */
    public function beneficios(): array
    {
        return array_values(array_filter(
            PortadaConfig::obtener('beneficios', []),
            fn ($b) => trim((string) ($b['titulo'] ?? '')) !== ''
        ));
    }

    /** Textos de "Acerca de nosotros" (solo los que tienen contenido) y sus fotos. */
    public function acerca(): array
    {
        $datos = PortadaConfig::obtener('acerca', []);
        $bloques = [];
        foreach (['quienes_somos' => 'Quiénes somos', 'historia' => 'Nuestra historia', 'mision' => 'Misión', 'vision' => 'Visión', 'valores' => 'Valores'] as $clave => $titulo) {
            $texto = trim((string) ($datos[$clave] ?? ''));
            if ($texto !== '') {
                $bloques[] = ['titulo' => $titulo, 'texto' => $texto];
            }
        }

        return ['bloques' => $bloques, 'fotos' => PortadaFoto::de('acerca')->get()];
    }

    /** Enlaces a redes (solo los configurados) y la galería de publicaciones. */
    public function redes(): array
    {
        $guardadas = PortadaConfig::obtener('redes', []);
        $enlaces = [];
        foreach (self::REDES as $clave => [$nombre, $icono]) {
            $url = trim((string) ($guardadas[$clave] ?? ''));
            if ($url !== '') {
                $enlaces[] = ['nombre' => $nombre, 'icono' => $icono, 'url' => $url];
            }
        }

        return ['enlaces' => $enlaces, 'fotos' => PortadaFoto::de('redes')->get()];
    }
}
