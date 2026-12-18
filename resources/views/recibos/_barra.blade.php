{{-- Barra de la vista en pantalla: volver, elegir formato (carta / ticket 80 mm / ticket 58 mm), PDF e imprimir. No sale al imprimir. --}}
<style>
    .rbarra { max-width: 8.5in; margin: 0 auto; padding: 14px 8px 0; display: flex; flex-wrap: wrap; gap: 8px; justify-content: space-between; align-items: center; font-family: Arial, sans-serif; }
    .rbarra .grupo { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
    .rbarra a, .rbarra button { font: 600 14px Arial, sans-serif; padding: 9px 14px; border-radius: 6px; border: 1px solid #111827; background: #fff; color: #111827; text-decoration: none; cursor: pointer; }
    .rbarra .on, .rbarra .principal { background: #111827; color: #fff; }
    .raviso { max-width: 8.5in; margin: 10px auto 0; padding: 9px 14px; background: #fef3c7; border: 1px solid #fcd34d; border-radius: 6px; font: 14px Arial, sans-serif; color: #92400e; }
    @media print { .rbarra, .raviso { display: none !important; } }
</style>
<div class="rbarra">
    <div class="grupo">@if ($urlVolver)<a href="{{ $urlVolver }}">&larr; Volver</a>@endif</div>
    <div class="grupo">
        @foreach ($formatos as $clave => $etiqueta)
            <a href="{{ request()->fullUrlWithQuery(['formato' => $clave]) }}" class="{{ $formato === $clave ? 'on' : '' }}">{{ $etiqueta }}</a>
        @endforeach
    </div>
    <div class="grupo">
        @if ($urlPdf)<a href="{{ $urlPdf }}">Descargar PDF</a>@endif
        <button type="button" class="principal" onclick="window.print()">Imprimir</button>
    </div>
</div>
@if (session('mensaje'))<div class="raviso">{{ session('mensaje') }}</div>@endif
