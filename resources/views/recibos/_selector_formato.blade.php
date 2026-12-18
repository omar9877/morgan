{{-- Elige el formato (carta / ticket térmico) que usarán los botones Imprimir y PDF de la lista. Se recuerda en este navegador. --}}
<div class="d-flex align-items-center gap-2 flex-wrap my-3">
    <label for="formatoRecibo" class="mb-0 fw-semibold"><i class="bi bi-printer"></i> Formato de impresión:</label>
    <select id="formatoRecibo" class="form-select form-select-sm" style="width:auto">
        @foreach (\App\Services\ReciboService::etiquetasFormatos() as $clave => $etiqueta)
            <option value="{{ $clave }}">{{ $etiqueta }}</option>
        @endforeach
    </select>
    <small class="text-muted">Se aplica a "Ver", "Imprimir" y "PDF".</small>
</div>
<script>
    (function () {
        var sel = document.getElementById('formatoRecibo');
        var enlaces = document.querySelectorAll('a.js-formato');
        enlaces.forEach(function (a) { a.dataset.base = a.getAttribute('href'); });
        function aplicar() {
            enlaces.forEach(function (a) {
                var base = a.dataset.base;
                a.setAttribute('href', base + (base.indexOf('?') === -1 ? '?' : '&') + 'formato=' + encodeURIComponent(sel.value));
            });
        }
        try { var guardado = localStorage.getItem('formatoRecibo'); if (guardado && sel.querySelector('option[value="' + guardado + '"]')) sel.value = guardado; } catch (e) {}
        sel.addEventListener('change', function () { try { localStorage.setItem('formatoRecibo', sel.value); } catch (e) {} aplicar(); });
        aplicar();
    })();
</script>
