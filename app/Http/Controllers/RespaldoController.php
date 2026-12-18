<?php

namespace App\Http\Controllers;

use App\Support\RespaldoSql;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Pantalla de respaldos: crear, descargar, subir (.sql o .sql.gz) y restaurar copias de la base de datos.
 * Solo para quien tenga el permiso respaldos.gestionar (el SUPER ADMIN siempre lo tiene).
 */
class RespaldoController extends Controller
{
    private function carpeta(): string
    {
        $c = storage_path('app/respaldos');
        if (! is_dir($c)) {
            mkdir($c, 0775, true);
        }

        return $c;
    }

    private function esMysql(): bool
    {
        return in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    }

    /** Solo nombres con el formato esperado: evita rutas raras (../). */
    private function rutaSegura(string $nombre): ?string
    {
        if (! preg_match('/^respaldo_[A-Za-z0-9_\-]+\.sql\.gz$/', $nombre)) {
            return null;
        }
        $ruta = $this->carpeta() . DIRECTORY_SEPARATOR . $nombre;

        return is_file($ruta) ? $ruta : null;
    }

    public function index()
    {
        $archivos = collect(glob($this->carpeta() . '/respaldo_*.sql.gz') ?: [])
            ->map(fn ($f) => [
                'nombre' => basename($f),
                'kb' => round(filesize($f) / 1024, 1),
                'fecha' => date('d/m/Y H:i', filemtime($f)),
                'ts' => filemtime($f),
            ])
            ->sortByDesc('ts')->values();

        return view('admin.respaldos.index', ['archivos' => $archivos, 'soportado' => $this->esMysql()]);
    }

    public function crear()
    {
        $codigo = Artisan::call('tienda:respaldo', ['--sin-limpiar' => true]);

        return back()
            ->with('mensaje', $codigo === 0 ? 'Respaldo creado correctamente.' : 'No se pudo crear el respaldo. Revisa la bitacora de errores.')
            ->with('icono', $codigo === 0 ? 'success' : 'error');
    }

    public function descargar(string $nombre)
    {
        $ruta = $this->rutaSegura($nombre);
        abort_unless($ruta, 404);

        return response()->download($ruta, $nombre);
    }

    public function subir(Request $request)
    {
        abort_unless($this->esMysql(), 422, 'Solo disponible con MySQL/MariaDB.');

        $request->validate(['archivo' => 'required|file|max:204800'], [
            'archivo.required' => 'Elige el archivo de respaldo (.sql o .sql.gz).',
            'archivo.max' => 'El archivo es demasiado grande (maximo 200 MB).',
            'archivo.uploaded' => 'El archivo no se pudo subir: es mas grande de lo que permite el servidor. Comprimelo como .sql.gz y vuelve a intentar.',
        ]);

        $original = strtolower($request->file('archivo')->getClientOriginalName());
        $esSql = str_ends_with($original, '.sql');
        $esGz = str_ends_with($original, '.sql.gz');

        if (! $esSql && ! $esGz) {
            return back()->with('mensaje', 'El archivo debe terminar en .sql (el que exportas de tu base de datos) o en .sql.gz.')->with('icono', 'error');
        }

        $nombre = 'respaldo_subido_' . date('Ymd_His') . '.sql.gz';
        $ruta = $this->carpeta() . DIRECTORY_SEPARATOR . $nombre;

        try {
            if ($esSql) {
                // El .sql se guarda comprimido, igual que los respaldos que crea el sistema
                RespaldoSql::comprimir($request->file('archivo')->getRealPath(), $ruta);
            } else {
                $request->file('archivo')->move($this->carpeta(), $nombre);
            }
        } catch (\Throwable $e) {
            @unlink($ruta);

            return back()->with('mensaje', 'No se pudo guardar el archivo: ' . $e->getMessage())->with('icono', 'error');
        }

        $res = (new RespaldoSql(DB::connection()->getPdo()))->verificar($ruta);
        if (! $res['ok']) {
            @unlink($ruta);

            return back()->with('mensaje', 'El archivo no sirve: ' . $res['detalle'])->with('icono', 'error');
        }

        return back()->with('mensaje', 'Respaldo subido y verificado. ' . $res['detalle'] . ' Ya puedes restaurarlo desde la lista.')->with('icono', 'success');
    }

    public function restaurar(Request $request, string $nombre)
    {
        abort_unless($this->esMysql(), 422, 'Solo disponible con MySQL/MariaDB.');

        if (trim((string) $request->input('confirmacion')) !== 'RESTAURAR') {
            return back()->with('mensaje', 'Escribe RESTAURAR para confirmar.')->with('icono', 'error');
        }

        $ruta = $this->rutaSegura($nombre);
        abort_unless($ruta, 404);

        $pdo = DB::connection()->getPdo();
        $res = (new RespaldoSql($pdo))->verificar($ruta);
        if (! $res['ok']) {
            return back()->with('mensaje', 'No se restauro: ' . $res['detalle'])->with('icono', 'error');
        }

        // Antes de pisar nada se guarda el estado actual
        Artisan::call('tienda:respaldo', ['--sin-limpiar' => true]);

        @set_time_limit(0);

        try {
            (new RespaldoSql($pdo))->restaurar($ruta);
        } catch (\Throwable $e) {
            return back()->with('mensaje', 'La restauracion fallo: ' . $e->getMessage() . '. Se guardo un respaldo automatico justo antes; restaura ese.')->with('icono', 'error');
        }

        Artisan::call('optimize:clear');

        return back()->with('mensaje', 'Base de datos restaurada desde ' . $nombre . '.')->with('icono', 'success');
    }

    public function eliminar(string $nombre)
    {
        $ruta = $this->rutaSegura($nombre);
        abort_unless($ruta, 404);

        @unlink($ruta);
        @unlink($ruta . '.sha256');

        return back()->with('mensaje', 'Respaldo eliminado.')->with('icono', 'success');
    }
}
