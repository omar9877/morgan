<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Guarda fotos subidas (administrador y tienda) en el disco "public".
 *
 * - Acepta cualquier formato de imagen común (JPG, PNG, WEBP, GIF, BMP, AVIF y, si el servidor lo permite, HEIC/TIFF).
 * - Sin importar el tamaño ni la calidad de origen, ajusta sola la imagen: la reduce al lado mayor indicado
 *   y la comprime hasta un peso razonable, conservando la transparencia cuando la hay.
 * - Respeta la orientación EXIF de las fotos de celular.
 * - Si algo falla al optimizar, guarda el archivo tal cual llegó: nunca rompe la subida.
 */
class ImagenOptimizada
{
    /** Extensiones aceptadas en la validación (sin SVG, que solo se permite donde se indica). */
    public const TIPOS = ['jpg', 'jpeg', 'jpe', 'png', 'gif', 'webp', 'bmp', 'avif', 'heic', 'heif', 'tif', 'tiff'];

    /** Peso objetivo después de optimizar (≈1,8 MB). Las fotos más livianas no se tocan. */
    public const OBJETIVO_BYTES = 1_800_000;

    /** Peso máximo aceptado al recibir el archivo (KB). El navegador ya lo reduce antes de enviarlo. */
    public const MAXIMO_KB = 61440;

    /** Reglas de validación compartidas: cualquier formato de imagen y hasta $kb KB. */
    public static function reglas(int $kb = self::MAXIMO_KB, bool $conGif = true, bool $conSvg = false, bool $obligatoria = false): string
    {
        $tipos = self::TIPOS;
        if ($conSvg) {
            $tipos[] = 'svg';
        }

        return ($obligatoria ? 'required' : 'nullable') . '|file|mimes:' . implode(',', $tipos) . '|max:' . $kb;
    }

    /** Guarda la foto (optimizada) y devuelve la ruta relativa (ej. categorias/abc.jpg). */
    public static function guardar(UploadedFile $archivo, string $carpeta, int $maximo = 1600, bool $mantenerPng = false): string
    {
        @ini_set('memory_limit', '768M');
        @set_time_limit(120);

        try {
            $ruta = self::procesar($archivo, $carpeta, $maximo, $mantenerPng);
        } catch (\Throwable $e) {
            report($e);
            $ruta = null;
        }

        return $ruta ?? $archivo->store($carpeta, 'public');
    }

    /**
     * Guarda varias fotos y devuelve sus rutas.
     *
     * @param  array<int, UploadedFile|null>  $archivos
     * @return array<int, string>
     */
    public static function guardarVarias(array $archivos, string $carpeta, int $maximo = 1600): array
    {
        $rutas = [];
        foreach ($archivos as $archivo) {
            if ($archivo instanceof UploadedFile && $archivo->isValid()) {
                $rutas[] = self::guardar($archivo, $carpeta, $maximo);
            }
        }

        return $rutas;
    }

    /** Borra un archivo anterior del disco público (ignora rutas vacías). */
    public static function borrar(?string $ruta): void
    {
        if ($ruta && Storage::disk('public')->exists($ruta)) {
            Storage::disk('public')->delete($ruta);
        }
    }

    /**
     * Abre cualquier foto subida como imagen GD lista para trabajar: truecolor y con la orientación del celular ya corregida.
     * Devuelve false si el servidor no puede leer ese formato.
     */
    public static function abrir(UploadedFile $archivo): GdImage|false
    {
        @ini_set('memory_limit', '768M');

        $ruta = (string) $archivo->getRealPath();
        $binario = @file_get_contents($ruta);
        if ($binario === false || $binario === '') {
            return false;
        }

        $imagen = self::decodificar($ruta, $binario);
        if (! $imagen) {
            return false;
        }

        if (! imageistruecolor($imagen)) {
            imagepalettetotruecolor($imagen);
        }

        return self::corregirOrientacion($imagen, $ruta, (string) $archivo->getMimeType());
    }

    /** Devuelve la ruta nueva, o null si conviene guardar el archivo original sin tocarlo. */
    private static function procesar(UploadedFile $archivo, string $carpeta, int $maximo, bool $mantenerPng): ?string
    {
        $extension = strtolower($archivo->getClientOriginalExtension() ?: $archivo->extension() ?: '');
        $mime = (string) $archivo->getMimeType();

        // Vectoriales: no se pueden "reducir", se guardan tal cual.
        if ($extension === 'svg' || str_contains($mime, 'svg')) {
            return null;
        }

        $binario = @file_get_contents($archivo->getRealPath());
        if ($binario === false || $binario === '') {
            return null;
        }

        // GIF animado: se conserva la animación.
        if (str_starts_with($binario, 'GIF') && preg_match_all('/\x00\x21\xF9\x04.{4}\x00[\x2C\x21]/s', $binario) > 1) {
            return null;
        }

        $origen = self::decodificar($archivo->getRealPath(), $binario);
        if (! $origen) {
            return null;
        }

        $ancho = imagesx($origen);
        $alto = imagesy($origen);
        $mayor = max($ancho, $alto);

        // Ya es liviana, de un formato web normal y cabe en el tamaño pedido: se guarda el original.
        if ($mayor <= $maximo && strlen($binario) <= self::OBJETIVO_BYTES && in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            imagedestroy($origen);

            return null;
        }

        $conAlfa = self::tieneAlfa($origen);
        if (! imageistruecolor($origen)) {
            imagepalettetotruecolor($origen);
        }

        // Gira según la orientación guardada por el celular.
        $origen = self::corregirOrientacion($origen, $archivo->getRealPath(), $mime);
        $ancho = imagesx($origen);
        $alto = imagesy($origen);

        $usarPng = $conAlfa || ($mantenerPng && $mime === 'image/png');
        $lado = min($maximo, max($ancho, $alto));
        $contenido = '';

        // Se reduce poco a poco hasta alcanzar el peso objetivo (o un mínimo razonable).
        for ($intento = 0; $intento < 8; $intento++) {
            $escala = $lado / max($ancho, $alto);
            $nuevoAncho = max(1, (int) round($ancho * $escala));
            $nuevoAlto = max(1, (int) round($alto * $escala));

            $destino = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
            if ($usarPng && $conAlfa) {
                imagealphablending($destino, false);
                imagesavealpha($destino, true);
                imagefill($destino, 0, 0, imagecolorallocatealpha($destino, 0, 0, 0, 127));
            } else {
                imagefill($destino, 0, 0, imagecolorallocate($destino, 255, 255, 255));
            }
            imagecopyresampled($destino, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

            if ($usarPng) {
                $contenido = self::codificar($destino, true, 7);
            } else {
                foreach ([88, 80, 72, 64, 56] as $calidad) {
                    $contenido = self::codificar($destino, false, $calidad);
                    if (strlen($contenido) <= self::OBJETIVO_BYTES) {
                        break;
                    }
                }
            }
            imagedestroy($destino);

            if (strlen($contenido) <= self::OBJETIVO_BYTES || $lado <= 480) {
                break;
            }
            $lado = (int) round($lado * 0.85);
        }
        imagedestroy($origen);

        if ($contenido === '') {
            return null;
        }

        $ruta = trim($carpeta, '/') . '/' . bin2hex(random_bytes(16)) . '.' . ($usarPng ? 'png' : 'jpg');
        Storage::disk('public')->put($ruta, $contenido);

        return $ruta;
    }

    /** Abre la imagen con GD (JPG, PNG, GIF, WEBP, BMP, AVIF) o, si existe, con Imagick (HEIC, TIFF, etc.). */
    private static function decodificar(string $ruta, string $binario): GdImage|false
    {
        if (function_exists('imagecreatefromstring')) {
            $imagen = @imagecreatefromstring($binario);
            if ($imagen !== false) {
                return $imagen;
            }
        }

        if (class_exists(\Imagick::class)) {
            try {
                $im = new \Imagick();
                $im->readImage($ruta . '[0]');
                $im->setImageFormat('png');
                $png = $im->getImageBlob();
                $im->clear();

                return @imagecreatefromstring($png);
            } catch (\Throwable) {
                return false;
            }
        }

        return false;
    }

    private static function tieneAlfa(GdImage $imagen): bool
    {
        if (! imageistruecolor($imagen)) {
            return imagecolortransparent($imagen) >= 0;
        }

        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $pasoX = max(1, intdiv($ancho, 120));
        $pasoY = max(1, intdiv($alto, 120));

        for ($y = 0; $y < $alto; $y += $pasoY) {
            for ($x = 0; $x < $ancho; $x += $pasoX) {
                if (((imagecolorat($imagen, $x, $y) >> 24) & 0x7F) > 0) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function corregirOrientacion(GdImage $imagen, string $ruta, string $mime): GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $imagen;
        }

        $exif = @exif_read_data($ruta);
        $grados = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($grados === 0) {
            return $imagen;
        }

        $girada = imagerotate($imagen, $grados, 0);

        if ($girada === false) {
            return $imagen;
        }
        imagedestroy($imagen);

        return $girada;
    }

    private static function codificar(GdImage $imagen, bool $png, int $calidad): string
    {
        ob_start();
        $png ? imagepng($imagen, null, $calidad) : imagejpeg($imagen, null, $calidad);

        return (string) ob_get_clean();
    }
}
