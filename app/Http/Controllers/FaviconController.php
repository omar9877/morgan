<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use Illuminate\Support\Facades\Storage;

/**
 * Ícono de la pestaña del navegador (favicon) = el logo configurado en Ajustes.
 * Se entrega cuadrado y liviano, y no depende del enlace public/storage ni de /favicon.ico.
 */
class FaviconController extends Controller
{
    /** Cambia cuando se sube otro logo: obliga al navegador a descartar el ícono viejo que tenía guardado. */
    public static function version(): string
    {
        static $v = null;

        if ($v === null) {
            $a = Ajuste::first();
            $v = ($a && $a->logo) ? substr(md5($a->logo . '|' . $a->updated_at), 0, 10) : '0';
        }

        return $v;
    }

    public function icono()
    {
        $ajuste = Ajuste::first();
        $disco = Storage::disk('public');

        abort_unless($ajuste && $ajuste->logo && $disco->exists($ajuste->logo), 404);

        $origen = $disco->path($ajuste->logo);
        $carpeta = storage_path('app/favicons');
        $archivo = $carpeta . DIRECTORY_SEPARATOR . self::version() . '.png';

        if (! is_file($archivo)) {
            $this->generar($origen, $carpeta, $archivo);
        }

        $cabeceras = ['Cache-Control' => 'public, max-age=86400'];

        // Si no se pudo generar la versión cuadrada (sin GD, por ejemplo), se entrega el logo tal cual
        return response()->file(is_file($archivo) ? $archivo : $origen, $cabeceras);
    }

    /** Logo centrado en un lienzo cuadrado transparente de 256 px (sin deformarlo). */
    private function generar(string $origen, string $carpeta, string $archivo): void
    {
        if (! function_exists('imagecreatefromstring')) {
            return;
        }

        $binario = @file_get_contents($origen);
        $img = $binario === false ? false : @imagecreatefromstring($binario);
        if ($img === false) {
            return;
        }

        if (! is_dir($carpeta)) {
            @mkdir($carpeta, 0775, true);
        }

        $lado = 256;
        $w = imagesx($img);
        $h = imagesy($img);
        $escala = min($lado / $w, $lado / $h);
        $nw = max(1, (int) round($w * $escala));
        $nh = max(1, (int) round($h * $escala));

        $lienzo = imagecreatetruecolor($lado, $lado);
        imagealphablending($lienzo, false);
        imagesavealpha($lienzo, true);
        imagefilledrectangle($lienzo, 0, 0, $lado, $lado, imagecolorallocatealpha($lienzo, 0, 0, 0, 127));
        imagealphablending($lienzo, true);
        imagecopyresampled($lienzo, $img, intdiv($lado - $nw, 2), intdiv($lado - $nh, 2), 0, 0, $nw, $nh, $w, $h);

        $temporal = $archivo . '.tmp';
        if (@imagepng($lienzo, $temporal, 9)) {
            @rename($temporal, $archivo);
            // Borra los íconos de logos anteriores
            foreach (glob($carpeta . '/*.png') ?: [] as $viejo) {
                if ($viejo !== $archivo) {
                    @unlink($viejo);
                }
            }
        }
    }
}
