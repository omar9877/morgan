{{-- Selector múltiple de imágenes: acumula selecciones, acepta Ctrl+V, arrastrar y soltar, y permite quitar cada una.
     Requiere: $id.  Opcionales: $name (def. 'fotos[]'), $max (def. 8), $accept, $required.
     Acepta cualquier formato y tamaño: cada imagen se ajusta sola en el navegador (assets/js/auto-imagen.js). --}}
@php
    $name   = $name ?? 'fotos[]';
    $max    = $max ?? 8;
    $accept = $accept ?? 'image/*';
    $clave  = rtrim($name, '[]');
    $idVista = $id . '_vista';
    $idZona = $id . '_zona';
    $idContador = $id . '_contador';
@endphp
<div id="{{ $id }}_zona" tabindex="0" class="border border-2 rounded p-2" style="border-style:dashed !important;outline:none">
    <input type="file" name="{{ $name }}" id="{{ $id }}" class="form-control" accept="{{ $accept }}" multiple @if (!empty($required)) required @endif>
    <small class="text-muted d-block mt-1">
        Selecciona <b>varias</b> a la vez, arrástralas aquí, o copia imágenes y pégalas con <kbd>Ctrl</kbd>+<kbd>V</kbd>
        (haz clic en este recuadro antes de pegar). Hasta {{ $max }} imágenes, de cualquier formato y tamaño: se ajustan solas.
    </small>
    <div id="{{ $id }}_vista" class="d-flex flex-wrap gap-2 mt-2"></div>
    <small id="{{ $id }}_contador" class="text-muted d-block mt-1"></small>
</div>
@error($clave)<small class="text-danger d-block">{{ $message }}</small>@enderror
@error($clave . '.*')<small class="text-danger d-block">{{ $message }}</small>@enderror

@push('scripts')
<script>
    (function () {
        const MAX = {{ (int) $max }};
        const input = document.getElementById(@json($id));
        const vista = document.getElementById(@json($idVista));
        const zona = document.getElementById(@json($idZona));
        const contador = document.getElementById(@json($idContador));
        if (!input) { return; }
        const form = input.closest('form');
        let archivos = [];

        function avisar(msg) {
            if (window.Swal) { Swal.fire({icon: 'warning', title: msg}); } else { alert(msg); }
        }

        function sincronizar() {
            const dt = new DataTransfer();
            archivos.forEach(f => dt.items.add(f));
            input.files = dt.files;
            vista.innerHTML = '';
            archivos.forEach((archivo, i) => {
                const caja = document.createElement('div');
                caja.style.cssText = 'position:relative;width:80px;height:80px';
                const img = document.createElement('img');
                img.src = URL.createObjectURL(archivo);
                img.alt = archivo.name;
                img.style.cssText = 'width:80px;height:80px;object-fit:cover;border-radius:6px;border:1px solid var(--ss-border)';
                const x = document.createElement('button');
                x.type = 'button';
                x.innerHTML = '&times;';
                x.title = 'Quitar';
                x.style.cssText = 'position:absolute;top:-6px;right:-6px;width:22px;height:22px;line-height:18px;padding:0;border:0;border-radius:50%;background:var(--ss-danger);color:var(--ss-blanco);cursor:pointer';
                x.addEventListener('click', () => { archivos.splice(i, 1); sincronizar(); });
                caja.appendChild(img); caja.appendChild(x);
                vista.appendChild(caja);
            });
            contador.textContent = archivos.length ? archivos.length + ' de ' + MAX + ' imágenes listas para subir' : '';
        }

        async function agregar(nuevos) {
            let rechazadas = 0;
            let listos = nuevos.filter(f => {
                const esImagen = f.type.startsWith('image/') || /\.(jpe?g|png|gif|webp|bmp|avif|heic|heif|tiff?)$/i.test(f.name);
                if (!esImagen) { rechazadas++; }
                return esImagen;
            });
            // Cada imagen se reduce/convierte sola (si ya viene ajustada, no se vuelve a tocar)
            if (window.AutoImagen) { listos = await AutoImagen.procesar(listos, {maxLado: 1600}); }
            listos.forEach(f => {
                if (archivos.some(a => a.name === f.name && a.size === f.size && a.lastModified === f.lastModified)) { return; }
                if (archivos.length >= MAX) { rechazadas++; return; }
                archivos.push(f);
            });
            sincronizar();
            if (rechazadas) { avisar(rechazadas + ' archivo(s) no se agregaron (no son imágenes o se superó el máximo de ' + MAX + ').'); }
        }

        // Elegir archivos: se SUMAN a los ya elegidos (no los reemplazan)
        input.addEventListener('change', () => { agregar(Array.from(input.files)); });

        // Arrastrar y soltar
        ['dragenter', 'dragover'].forEach(ev => zona.addEventListener(ev, e => { e.preventDefault(); zona.classList.add('bg-light'); }));
        ['dragleave', 'drop'].forEach(ev => zona.addEventListener(ev, e => { e.preventDefault(); zona.classList.remove('bg-light'); }));
        zona.addEventListener('drop', e => { agregar(Array.from(e.dataTransfer.files)); });

        // Pegar (Ctrl+V) desde el portapapeles: funciona dentro del formulario o del modal que lo contiene
        document.addEventListener('paste', e => {
            const area = input.closest('.modal') || form || zona;
            if (!area.contains(e.target)) { return; }
            const pegadas = Array.from(e.clipboardData ? e.clipboardData.files : []).filter(f => f.type.startsWith('image/'));
            if (!pegadas.length) { return; }
            e.preventDefault();
            agregar(pegadas.map((f, i) => {
                const ext = (f.type.split('/')[1] || 'png').replace('jpeg', 'jpg');
                return new File([f], 'pegada-' + Date.now() + '-' + i + '.' + ext, {type: f.type, lastModified: Date.now() + i});
            }));
        });

        // Si el formulario se reinicia o el modal se cierra, limpiar la lista
        if (form) { form.addEventListener('reset', () => { archivos = []; sincronizar(); }); }
    })();
</script>
@endpush
