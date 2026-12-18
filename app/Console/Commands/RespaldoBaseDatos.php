<?php

namespace App\Console\Commands;

use App\Services\AlertaService;
use App\Support\RespaldoSql;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RespaldoBaseDatos extends Command
{
    protected $signature = 'tienda:respaldo {--verificar= : Comprueba la integridad de un respaldo existente (ruta del archivo) sin crear uno nuevo} {--sin-limpiar : No borra los respaldos antiguos}';

    protected $description = 'Crea un respaldo comprimido de la base de datos, comprueba su integridad y borra los respaldos antiguos';

    public function handle(AlertaService $alertas): int
    {
        $driver = DB::connection()->getDriverName();
        $verificador = null;

        if ($archivo = $this->option('verificar')) {
            if (! in_array($driver, ['mysql', 'mariadb'], true)) {
                $this->error('La verificación detallada solo está disponible para MySQL/MariaDB.');

                return self::FAILURE;
            }
            $res = (new RespaldoSql(DB::connection()->getPdo()))->verificar($archivo);
            $this->{$res['ok'] ? 'info' : 'error'}($res['detalle']);

            return $res['ok'] ? self::SUCCESS : self::FAILURE;
        }

        $carpeta = storage_path('app/respaldos');
        if (! is_dir($carpeta)) {
            mkdir($carpeta, 0775, true);
        }
        $sello = date('Ymd_His');

        try {
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $ruta = "{$carpeta}/respaldo_" . DB::connection()->getDatabaseName() . "_{$sello}.sql.gz";
                $volcador = new RespaldoSql(DB::connection()->getPdo());
                $info = $volcador->volcar($ruta);
                $res = $volcador->verificar($ruta);

                if (! $res['ok']) {
                    @unlink($ruta);
                    @unlink($ruta . '.sha256');
                    throw new \RuntimeException('El respaldo no pasó la verificación: ' . $res['detalle']);
                }
                $this->info("Respaldo creado: {$ruta}");
                $this->info($res['detalle'] . ' · ' . round($info['bytes'] / 1024, 1) . ' KB · SHA-256 ' . substr($info['sha256'], 0, 16) . '…');
            } elseif ($driver === 'sqlite') {
                $origen = DB::connection()->getDatabaseName();
                $ruta = "{$carpeta}/respaldo_{$sello}.sqlite";
                if (! is_file($origen) || ! copy($origen, $ruta)) {
                    throw new \RuntimeException('No se pudo copiar el archivo SQLite.');
                }
                file_put_contents($ruta . '.sha256', hash_file('sha256', $ruta) . '  ' . basename($ruta) . "\n");
                $this->info("Respaldo creado: {$ruta}");
            } else {
                throw new \RuntimeException("El motor de base de datos '{$driver}' no está soportado por este comando.");
            }
        } catch (\Throwable $e) {
            $this->error('Falló el respaldo: ' . $e->getMessage());
            try {
                $alertas->error('Falló el respaldo de la base de datos', $e->getMessage());
            } catch (\Throwable) {
                // sin alerta si las tablas no están disponibles
            }

            return self::FAILURE;
        }

        if (! $this->option('sin-limpiar')) {
            $this->limpiar($carpeta);
        }

        return self::SUCCESS;
    }

    /** Borra los respaldos con más de N días, pero siempre conserva los 3 más recientes. */
    private function limpiar(string $carpeta): void
    {
        $dias = max(1, (int) config('tienda.respaldos.dias_conservar', 14));
        $archivos = collect(glob($carpeta . '/respaldo_*') ?: [])
            ->reject(fn ($f) => str_ends_with($f, '.sha256') || str_ends_with($f, '.parcial'))
            ->sortByDesc(fn ($f) => filemtime($f))->values();

        $borrados = 0;
        foreach ($archivos->slice(3) as $f) {
            if (filemtime($f) < now()->subDays($dias)->getTimestamp()) {
                @unlink($f);
                @unlink($f . '.sha256');
                $borrados++;
            }
        }
        $this->info("Respaldos antiguos borrados: {$borrados} (se conservan {$dias} días y siempre los 3 últimos).");
    }
}
