<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }} - {{ $ajuste->nombre }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #222; margin: 24px; }
        h1 { font-size: 20px; margin: 0; } .sub { color: #666; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; } th, td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; }
        th { background: #f0f0f0; } td.num, th.num { text-align: right; } tfoot td { font-weight: bold; background: #fafafa; }
        .acciones { margin-bottom: 16px; } button { padding: 8px 14px; cursor: pointer; }
        @media print { .acciones { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="acciones"><button onclick="window.print()">Imprimir / Guardar como PDF</button></div>
    <h1>{{ $ajuste->nombre }} - {{ $titulo }}</h1>
    <div class="sub">{{ $periodo }} · Generado el {{ now()->format('d/m/Y H:i') }} · Moneda base: {{ $ajuste->divisa }}</div>
    <table>
        <thead><tr>@foreach ($columnas as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($filas as $fila)
                <tr>@foreach ($fila as $valor)<td class="{{ is_numeric($valor) && ! is_string($valor) ? 'num' : '' }}">{{ is_float($valor) ? number_format($valor, 2) : $valor }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($columnas) }}" style="text-align:center">Sin datos en este período.</td></tr>
            @endforelse
        </tbody>
        @if (! empty($totales))
            <tfoot><tr>@foreach ($totales as $valor)<td class="{{ is_numeric($valor) && ! is_string($valor) ? 'num' : '' }}">{{ is_float($valor) ? number_format($valor, 2) : $valor }}</td>@endforeach</tr></tfoot>
        @endif
    </table>
</body>
</html>
