<?php

namespace App\Support;

use PDO;

/**
 * Copia de seguridad de una base MySQL / MariaDB en un archivo .sql.gz, sin necesitar mysqldump.
 * Incluye estructura y datos de todas las tablas, y una marca final que permite comprobar que el archivo está completo.
 */
class RespaldoSql
{
    private const LOTE = 200;
    private const MARCA_FIN = '-- FIN DEL RESPALDO';

    public function __construct(private PDO $pdo)
    {
    }

    /** @return array{tablas:int, filas:int, bytes:int, sha256:string} */
    public function volcar(string $rutaGz): array
    {
        $temporal = $rutaGz . '.parcial';
        $gz = gzopen($temporal, 'wb9');
        if ($gz === false) {
            throw new \RuntimeException('No se pudo crear el archivo de respaldo.');
        }

        $tablas = 0;
        $filas = 0;

        try {
            $base = (string) $this->pdo->query('SELECT DATABASE()')->fetchColumn();
            gzwrite($gz, "-- Respaldo de la base `{$base}` generado el " . date('Y-m-d H:i:s') . "\n");
            gzwrite($gz, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET UNIQUE_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

            $nombres = $this->pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN, 0);

            foreach ($nombres as $tabla) {
                $tablas++;
                $filas += $this->volcarTabla($gz, (string) $tabla);
            }

            gzwrite($gz, "SET UNIQUE_CHECKS=1;\nSET FOREIGN_KEY_CHECKS=1;\n");
            gzwrite($gz, self::MARCA_FIN . " tablas={$tablas} filas={$filas}\n");
        } catch (\Throwable $e) {
            gzclose($gz);
            @unlink($temporal);
            throw $e;
        }

        gzclose($gz);
        rename($temporal, $rutaGz);

        $sha = hash_file('sha256', $rutaGz);
        file_put_contents($rutaGz . '.sha256', $sha . '  ' . basename($rutaGz) . "\n");

        return ['tablas' => $tablas, 'filas' => $filas, 'bytes' => (int) filesize($rutaGz), 'sha256' => $sha];
    }

    /** Última marca "-- FIN DEL RESPALDO ..." encontrada al recorrer un archivo (solo la llevan los respaldos de este sistema). */
    private ?string $marca = null;

    /** True si el archivo empieza con el encabezado de respaldos de este sistema. */
    private bool $propio = false;

    /**
     * Comprueba que el archivo está íntegro.
     * Sirve para los respaldos de este sistema (.sql.gz con marca final) y también para archivos .sql / .sql.gz
     * exportados desde phpMyAdmin, mysqldump u otra herramienta: se revisa que estén completos y que solo
     * contengan instrucciones de respaldo (tablas y datos).
     *
     * @return array{ok:bool, detalle:string, tablas?:int, filas?:int}
     */
    public function verificar(string $rutaGz): array
    {
        if (! is_file($rutaGz)) {
            return ['ok' => false, 'detalle' => 'El archivo no existe.'];
        }

        $huella = $rutaGz . '.sha256';
        if (is_file($huella)) {
            $esperada = strtok((string) file_get_contents($huella), ' ');
            if (! hash_equals((string) $esperada, hash_file('sha256', $rutaGz))) {
                return ['ok' => false, 'detalle' => 'La huella SHA-256 no coincide: el archivo cambió o se dañó.'];
            }
        }

        $gz = @gzopen($rutaGz, 'rb');
        if ($gz === false) {
            return ['ok' => false, 'detalle' => 'No se puede abrir el archivo.'];
        }
        gzclose($gz);

        $creadas = 0;
        $datos = 0;

        try {
            foreach ($this->sentencias($rutaGz) as $sentencia) {
                [$tipo, $etiqueta] = $this->clasificar($sentencia);

                if ($tipo === 'rechazar') {
                    return ['ok' => false, 'detalle' => "El archivo tiene instrucciones que no se permiten en un respaldo ({$etiqueta})."];
                }
                if ($etiqueta === 'CREATE TABLE') {
                    $creadas++;
                } elseif ($etiqueta === 'INSERT') {
                    $datos++;
                }
            }
        } catch (\RuntimeException $e) {
            return ['ok' => false, 'detalle' => $e->getMessage()];
        }

        if ($this->propio || $this->marca !== null) {
            if ($this->marca === null || ! preg_match('/tablas=(\d+) filas=(\d+)/', $this->marca, $m)) {
                return ['ok' => false, 'detalle' => 'Falta la marca final: el respaldo está incompleto.'];
            }
            if ((int) $m[1] !== $creadas) {
                return ['ok' => false, 'detalle' => "Se esperaban {$m[1]} tablas y el archivo tiene {$creadas}."];
            }

            return ['ok' => true, 'detalle' => "Íntegro: {$m[1]} tablas, {$m[2]} filas.", 'tablas' => (int) $m[1], 'filas' => (int) $m[2]];
        }

        if ($creadas === 0 && $datos === 0) {
            return ['ok' => false, 'detalle' => 'No parece un respaldo SQL: no trae tablas ni datos.'];
        }

        return ['ok' => true, 'detalle' => "Archivo SQL válido: {$creadas} tablas y {$datos} bloques de datos.", 'tablas' => $creadas, 'filas' => $datos];
    }

    /**
     * Restaura la base desde un .sql o .sql.gz: ejecuta sentencia por sentencia y reemplaza cada tabla del archivo
     * (borra la tabla actual y la vuelve a crear). Llamar antes a verificar().
     */
    public function restaurar(string $ruta): void
    {
        @set_time_limit(0);
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS=0');

        try {
            foreach ($this->sentencias($ruta) as $sentencia) {
                [$tipo, $etiqueta, $limpia] = $this->clasificar($sentencia);

                if ($tipo === 'rechazar') {
                    throw new \RuntimeException("Instrucción no permitida en un respaldo ({$etiqueta}).");
                }
                if ($tipo === 'omitir') {
                    continue;
                }

                // Si el archivo no trae DROP TABLE (exportación sin esa opción), la tabla actual se reemplaza igual
                if ($etiqueta === 'CREATE TABLE'
                    && preg_match('/^CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?(`[^`]+`|[\w$]+)/i', $limpia, $m)) {
                    $this->pdo->exec('DROP TABLE IF EXISTS ' . $m[1]);
                }

                $this->pdo->exec($sentencia);
            }
        } finally {
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    /** Comprime un .sql subido a .sql.gz (en bloques, sin cargarlo entero en memoria). */
    public static function comprimir(string $origen, string $destino): void
    {
        $entrada = fopen($origen, 'rb');
        $salida = gzopen($destino, 'wb6');
        if ($entrada === false || $salida === false) {
            throw new \RuntimeException('No se pudo preparar el archivo.');
        }

        while (! feof($entrada)) {
            $bloque = fread($entrada, 1048576);
            if ($bloque === false) {
                break;
            }
            gzwrite($salida, $bloque);
        }

        fclose($entrada);
        gzclose($salida);
    }

    /**
     * Decide qué hacer con una sentencia: ejecutar, omitir (no hace falta: transacciones, USE, CREATE DATABASE…)
     * o rechazar (cualquier cosa que no sea parte de un respaldo: usuarios de MySQL, triggers, funciones de archivos…).
     *
     * @return array{0:string,1:string,2:string} [tipo, etiqueta, sentencia sin el envoltorio de comentario de versión]
     */
    private function clasificar(string $sentencia): array
    {
        $limpia = preg_replace('/^\/\*[!+]\d*\s*/', '', ltrim($sentencia));
        $limpia = trim(preg_replace('/\s*\*\/\s*$/', '', $limpia));
        $inicio = strtoupper(substr(preg_replace('/\s+/', ' ', $limpia), 0, 40));

        if (preg_match('/\bLOAD_FILE\s*\(|\bINTO\s+(OUTFILE|DUMPFILE)\b/i', $sentencia)) {
            return ['rechazar', 'acceso a archivos del servidor', $limpia];
        }

        if (preg_match('/^SET (GLOBAL|PERSIST|@@GLOBAL|@@PERSIST)\b/', $inicio)) {
            return ['rechazar', 'SET GLOBAL', $limpia];
        }
        if (str_starts_with($inicio, 'SET ')) {
            return ['ejecutar', 'SET', $limpia];
        }

        foreach (['START TRANSACTION', 'BEGIN', 'COMMIT', 'USE ', 'CREATE DATABASE', 'CREATE SCHEMA', 'LOCK TABLES', 'UNLOCK TABLES'] as $omitir) {
            if (str_starts_with($inicio, $omitir) || $inicio === rtrim($omitir)) {
                return ['omitir', rtrim($omitir), $limpia];
            }
        }

        if (str_starts_with($inicio, 'DROP TABLE ')) {
            return ['ejecutar', 'DROP TABLE', $limpia];
        }
        if (preg_match('/^CREATE (TEMPORARY )?TABLE /', $inicio)) {
            return ['ejecutar', 'CREATE TABLE', $limpia];
        }
        if (preg_match('/^(INSERT|REPLACE) /', $inicio)) {
            return ['ejecutar', 'INSERT', $limpia];
        }
        if (str_starts_with($inicio, 'ALTER TABLE ')) {
            return ['ejecutar', 'ALTER TABLE', $limpia];
        }
        if (preg_match('/^CREATE (UNIQUE |FULLTEXT )?INDEX /', $inicio)) {
            return ['ejecutar', 'CREATE INDEX', $limpia];
        }

        $primera = trim(implode(' ', array_slice(explode(' ', $inicio), 0, 2))) ?: 'instrucción vacía';

        return ['rechazar', $primera, $limpia];
    }

    /**
     * Recorre un .sql o .sql.gz y entrega cada sentencia completa. Respeta comillas ('..', "..", `..`) y escapes,
     * así que un ";" dentro de un texto no corta la sentencia; ignora los comentarios (-- , # y de bloque),
     * salvo los de versión (barra-asterisco-signo de exclamación, p. ej. 40101) que MySQL sí ejecuta.
     *
     * @return \Generator<int,string>
     */
    private function sentencias(string $ruta): \Generator
    {
        $this->marca = null;
        $this->propio = false;

        $gz = @gzopen($ruta, 'rb');
        if ($gz === false) {
            throw new \RuntimeException('No se puede abrir el archivo.');
        }

        $buffer = '';
        $comilla = null;
        $bloque = false;
        $conserva = false;
        $primera = true;

        try {
            while (! gzeof($gz)) {
                $linea = gzgets($gz, 8388608);
                if ($linea === false) {
                    if (! gzeof($gz)) {
                        throw new \RuntimeException('No se pudo leer el archivo completo: está dañado.');
                    }
                    break;
                }

                if ($primera) {
                    $primera = false;
                    if (str_starts_with($linea, "\xEF\xBB\xBF")) {
                        $linea = substr($linea, 3);
                    }
                }

                // Líneas de comentario completas entre sentencias (aquí viaja la marca de los respaldos propios)
                if ($comilla === null && ! $bloque && trim($buffer) === '') {
                    $t = ltrim($linea);
                    if ($t === '') {
                        continue;
                    }
                    if ($t[0] === '#' || str_starts_with($t, '--')) {
                        if (str_starts_with($t, '-- Respaldo de la base')) {
                            $this->propio = true;
                        } elseif (str_starts_with($t, self::MARCA_FIN)) {
                            $this->marca = trim($t);
                        }
                        continue;
                    }
                }

                $n = strlen($linea);
                $i = 0;

                while ($i < $n) {
                    if ($bloque) {
                        $f = strpos($linea, '*/', $i);
                        if ($f === false) {
                            if ($conserva) {
                                $buffer .= substr($linea, $i);
                            }
                            $i = $n;
                            break;
                        }
                        if ($conserva) {
                            $buffer .= substr($linea, $i, $f + 2 - $i);
                        }
                        $i = $f + 2;
                        $bloque = false;
                        continue;
                    }

                    if ($comilla !== null) {
                        $mascara = $comilla === '`' ? '`' : $comilla . '\\';
                        $j = $i;
                        while ($j < $n) {
                            $j += strcspn($linea, $mascara, $j);
                            if ($j < $n && $linea[$j] === '\\') {
                                $j += 2;
                                continue;
                            }
                            break;
                        }
                        if ($j >= $n) {
                            $buffer .= substr($linea, $i);
                            $i = $n;
                            break;
                        }
                        $buffer .= substr($linea, $i, $j + 1 - $i);
                        $i = $j + 1;
                        $comilla = null;
                        continue;
                    }

                    $k = strcspn($linea, "'\"`;-#/", $i);
                    if ($k > 0) {
                        $buffer .= substr($linea, $i, $k);
                        $i += $k;
                    }
                    if ($i >= $n) {
                        break;
                    }

                    $c = $linea[$i];
                    if ($c === "'" || $c === '"' || $c === '`') {
                        $comilla = $c;
                        $buffer .= $c;
                        $i++;
                    } elseif ($c === ';') {
                        $i++;
                        $sentencia = trim($buffer);
                        $buffer = '';
                        if ($sentencia !== '') {
                            yield $sentencia;
                        }
                    } elseif ($c === '#') {
                        $buffer .= "\n";
                        $i = $n;
                    } elseif ($c === '-') {
                        $sig = $linea[$i + 1] ?? '';
                        $sig2 = $linea[$i + 2] ?? "\n";
                        if ($sig === '-' && ($sig2 === ' ' || $sig2 === "\t" || $sig2 === "\r" || $sig2 === "\n")) {
                            $buffer .= "\n";
                            $i = $n;
                        } else {
                            $buffer .= '-';
                            $i++;
                        }
                    } else { // '/'
                        if (($linea[$i + 1] ?? '') === '*') {
                            $bloque = true;
                            $tercero = $linea[$i + 2] ?? '';
                            $conserva = $tercero === '!' || $tercero === '+';
                            if ($conserva) {
                                $buffer .= '/*';
                            }
                            $i += 2;
                        } else {
                            $buffer .= '/';
                            $i++;
                        }
                    }
                }
            }
        } finally {
            gzclose($gz);
        }

        if ($comilla !== null || $bloque || trim($buffer) !== '') {
            throw new \RuntimeException('El archivo termina a mitad de una instrucción: está incompleto o cortado.');
        }
    }

    private function volcarTabla($gz, string $tabla): int
    {
        $id = '`' . str_replace('`', '``', $tabla) . '`';

        $crear = $this->pdo->query("SHOW CREATE TABLE {$id}")->fetch(PDO::FETCH_NUM)[1];
        gzwrite($gz, "-- Tabla {$id}\nDROP TABLE IF EXISTS {$id};\n{$crear};\n");

        // Los datos se leen sin cargar la tabla entera en memoria; las consultas de estructura sí van normales
        $buffered = $this->pdo->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY);
        $this->pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        $consulta = $this->pdo->query("SELECT * FROM {$id}");
        $total = 0;
        $lote = [];
        $columnas = null;

        while (($fila = $consulta->fetch(PDO::FETCH_NUM)) !== false) {
            if ($columnas === null) {
                $nombres = [];
                for ($i = 0; $i < $consulta->columnCount(); $i++) {
                    $nombres[] = '`' . str_replace('`', '``', $consulta->getColumnMeta($i)['name']) . '`';
                }
                $columnas = implode(', ', $nombres);
            }

            $lote[] = '(' . implode(', ', array_map([$this, 'valor'], $fila)) . ')';
            $total++;

            if (count($lote) >= self::LOTE) {
                gzwrite($gz, "INSERT INTO {$id} ({$columnas}) VALUES\n" . implode(",\n", $lote) . ";\n");
                $lote = [];
            }
        }
        $consulta->closeCursor();
        $this->pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $buffered);

        if ($lote) {
            gzwrite($gz, "INSERT INTO {$id} ({$columnas}) VALUES\n" . implode(",\n", $lote) . ";\n");
        }
        gzwrite($gz, "\n");

        return $total;
    }

    private function valor(mixed $v): string
    {
        if ($v === null) {
            return 'NULL';
        }
        if (is_int($v)) {
            return (string) $v;
        }
        if (is_float($v)) {
            return rtrim(rtrim(sprintf('%.17F', $v), '0'), '.') ?: '0';
        }
        $v = (string) $v;
        if ($v !== '' && ! mb_check_encoding($v, 'UTF-8')) {
            return '0x' . bin2hex($v); // contenido binario (BLOB)
        }

        return $this->pdo->quote($v);
    }
}
