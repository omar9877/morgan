<?php

namespace App\Support;

/**
 * Genera archivos .xlsx reales (Excel) sin librerías externas ni la extensión zip de PHP.
 * Una hoja, con encabezado en negrita, números con 2 decimales y anchos de columna automáticos.
 */
class XlsxWriter
{
    /**
     * @param string  $titulo   nombre de la hoja
     * @param array   $columnas ['Producto', 'Unidades', ...]
     * @param array   $filas    lista de filas (cada una, lista de valores)
     * @param array   $totales  fila opcional al final (mismas columnas)
     */
    public static function generar(string $titulo, array $columnas, array $filas, array $totales = []): string
    {
        $todas = array_merge([$columnas], $filas, $totales ? [$totales] : []);
        $anchos = [];
        foreach ($todas as $fila) {
            foreach (array_values($fila) as $i => $v) {
                $anchos[$i] = max($anchos[$i] ?? 8, min(60, mb_strlen((string) $v) + 2));
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols>';
        foreach ($anchos as $i => $ancho) {
            $xml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $ancho . '" customWidth="1"/>';
        }
        $xml .= '</cols><sheetData>';

        foreach ($todas as $r => $fila) {
            $esEncabezado = $r === 0;
            $esTotal = $totales && $r === count($todas) - 1;
            $xml .= '<row r="' . ($r + 1) . '">';
            foreach (array_values($fila) as $c => $valor) {
                $ref = self::columna($c) . ($r + 1);
                if (is_int($valor) || is_float($valor)) {
                    $estilo = ($esEncabezado || $esTotal) ? 1 : (is_float($valor) ? 2 : 0);
                    $xml .= '<c r="' . $ref . '" s="' . $estilo . '"><v>' . $valor . '</v></c>';
                } else {
                    $texto = htmlspecialchars((string) $valor, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $estilo = ($esEncabezado || $esTotal) ? 1 : 0;
                    $xml .= '<c r="' . $ref . '" s="' . $estilo . '" t="inlineStr"><is><t xml:space="preserve">' . $texto . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData></worksheet>';

        $hoja = htmlspecialchars(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $titulo), 0, 31), ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return self::zip([
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . $hoja . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
            'xl/worksheets/sheet1.xml' => $xml,
        ]);
    }

    private static function columna(int $i): string
    {
        $letras = '';
        for ($n = $i + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $letras = chr(65 + ($n - 1) % 26) . $letras;
        }

        return $letras;
    }

    /** ZIP sin compresión (método "store"), suficiente para un .xlsx. */
    private static function zip(array $archivos): string
    {
        $datos = '';
        $central = '';
        $offset = 0;
        $dos = getdate();
        $hora = ($dos['hours'] << 11) | ($dos['minutes'] << 5) | intdiv($dos['seconds'], 2);
        $fecha = (max(0, $dos['year'] - 1980) << 9) | ($dos['mon'] << 5) | $dos['mday'];

        foreach ($archivos as $nombre => $contenido) {
            $crc = crc32($contenido);
            $tam = strlen($contenido);
            $cabecera = pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 0, $hora, $fecha, $crc, $tam, $tam, strlen($nombre), 0) . $nombre;
            $datos .= $cabecera . $contenido;
            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, 0, $hora, $fecha, $crc, $tam, $tam, strlen($nombre), 0, 0, 0, 0, 0, $offset) . $nombre;
            $offset += strlen($cabecera) + $tam;
        }

        $fin = pack('VvvvvVVv', 0x06054b50, 0, 0, count($archivos), count($archivos), strlen($central), $offset, 0);

        return $datos . $central . $fin;
    }
}
