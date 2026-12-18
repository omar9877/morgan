/*!
 * Auto-ajuste de imágenes (todo el sistema)
 * ------------------------------------------------------------------
 * Cualquier <input type="file"> que reciba imágenes se ajusta solo en el navegador ANTES de enviar el formulario:
 *   - acepta cualquier formato que el navegador pueda abrir (JPG, PNG, WEBP, GIF, BMP, AVIF, HEIC en Safari...)
 *   - sin importar el tamaño o la calidad de origen, reduce las dimensiones y comprime hasta un peso liviano
 *   - respeta la orientación de las fotos de celular y conserva la transparencia (PNG)
 *   - las imágenes que ya son livianas no se tocan (no pierden calidad)
 *   - los GIF animados y los SVG se envían tal cual
 *
 * Opciones por campo (atributos data-* del input):
 *   data-max-lado="1920"   lado mayor máximo en px (por defecto 2000)
 *   data-max-kb="1800"     peso objetivo en KB (por defecto 1800)
 *   data-png="1"           si la imagen es PNG, mantenerla en PNG (ej. códigos QR)
 *   data-auto-imagen="no"  desactiva el ajuste en ese campo
 *
 * API para otros scripts:  AutoImagen.procesar(archivos, {maxLado, maxKB, png}) -> Promise<File[]>
 */
(function () {
    'use strict';

    var LADO_DEF = 2000;
    var OBJETIVO_KB_DEF = 1800;
    var LADO_MINIMO = 480;
    var GIF_MAX_SIN_TOCAR = 20 * 1024 * 1024;

    var pendientes = 0;
    var enEspera = [];

    function esImagen(f) {
        return /^image\//.test(f.type) || /\.(jpe?g|jpe|png|gif|webp|bmp|avif|heic|heif|tiff?)$/i.test(f.name || '');
    }

    function esSvg(f) {
        return /svg/.test(f.type) || /\.svg$/i.test(f.name || '');
    }

    function formatoWeb(f) {
        return /^image\/(jpeg|png|webp|gif)$/.test(f.type);
    }

    function formatoPeso(bytes) {
        return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }

    function cargarImg(file) {
        return new Promise(function (resolver, rechazar) {
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload = function () { URL.revokeObjectURL(url); resolver(img); };
            img.onerror = function () { URL.revokeObjectURL(url); rechazar(new Error('No se pudo abrir la imagen')); };
            img.src = url;
        });
    }

    function decodificar(file) {
        if (window.createImageBitmap) {
            return createImageBitmap(file, { imageOrientation: 'from-image' }).catch(function () { return cargarImg(file); });
        }
        return cargarImg(file);
    }

    function cerrar(origen) {
        if (origen && typeof origen.close === 'function') { origen.close(); }
    }

    function dibujar(origen, w, h, lado, conAlfa) {
        var escala = lado / Math.max(w, h);
        var cw = Math.max(1, Math.round(w * escala));
        var ch = Math.max(1, Math.round(h * escala));
        var lienzo = document.createElement('canvas');
        lienzo.width = cw;
        lienzo.height = ch;
        var ctx = lienzo.getContext('2d');
        if (!conAlfa) {
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, cw, ch);
        }
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(origen, 0, 0, cw, ch);

        return lienzo;
    }

    function aBlob(lienzo, tipo, calidad) {
        return new Promise(function (resolver) { lienzo.toBlob(resolver, tipo, calidad); });
    }

    function tieneAlfa(origen, w, h, tipo) {
        if (!/png|webp|gif|avif/.test(tipo)) { return false; }
        try {
            var lienzo = dibujar(origen, w, h, Math.min(160, Math.max(w, h)), true);
            var datos = lienzo.getContext('2d').getImageData(0, 0, lienzo.width, lienzo.height).data;
            for (var i = 3; i < datos.length; i += 4) {
                if (datos[i] < 250) { return true; }
            }
        } catch (e) { /* si no se puede leer, se trata como opaca */ }

        return false;
    }

    async function reducir(origen, w, h, tipoOrigen, opc) {
        var maxBytes = (opc.maxKB || OBJETIVO_KB_DEF) * 1024;
        var maxLado = opc.maxLado || LADO_DEF;
        var conAlfa = tieneAlfa(origen, w, h, tipoOrigen);
        var png = conAlfa || (opc.png && tipoOrigen === 'image/png');
        var lado = Math.min(maxLado, Math.max(w, h));
        var blob = null;

        for (var intento = 0; intento < 8; intento++) {
            var lienzo = dibujar(origen, w, h, lado, conAlfa);
            if (png) {
                blob = await aBlob(lienzo, 'image/png');
            } else {
                var calidades = [0.9, 0.8, 0.7, 0.6];
                for (var i = 0; i < calidades.length; i++) {
                    blob = await aBlob(lienzo, 'image/jpeg', calidades[i]);
                    if (blob && blob.size <= maxBytes) { break; }
                }
            }
            lienzo.width = lienzo.height = 1;
            if (!blob) { return null; }
            if (blob.size <= maxBytes || lado <= LADO_MINIMO) { break; }
            lado = Math.round(lado * 0.85);
        }

        return { blob: blob, png: png };
    }

    /** Ajusta un archivo. Devuelve el mismo archivo si no hace falta (o no se pudo) tocarlo. */
    async function procesarArchivo(file, opc) {
        if (!esImagen(file) || esSvg(file)) { return { archivo: file, cambio: false }; }

        var maxBytes = (opc.maxKB || OBJETIVO_KB_DEF) * 1024;
        var maxLado = opc.maxLado || LADO_DEF;

        // GIF (puede estar animado): se deja tal cual mientras no sea enorme.
        if (file.type === 'image/gif' && file.size <= GIF_MAX_SIN_TOCAR) { return { archivo: file, cambio: false }; }

        var origen;
        try {
            origen = await decodificar(file);
        } catch (e) {
            return { archivo: file, cambio: false, fallo: true };
        }

        var w = origen.width || origen.naturalWidth;
        var h = origen.height || origen.naturalHeight;
        var mayor = Math.max(w, h);

        // Ya es liviana, de formato web y cabe en el tamaño pedido: no se toca (sin pérdida de calidad).
        if (formatoWeb(file) && file.size <= maxBytes && mayor <= maxLado) {
            cerrar(origen);
            return { archivo: file, cambio: false };
        }

        var resultado;
        try {
            resultado = await reducir(origen, w, h, file.type, opc);
        } catch (e) {
            resultado = null;
        }
        cerrar(origen);

        if (!resultado || !resultado.blob) { return { archivo: file, cambio: false, fallo: true }; }

        // Si no se logró mejorar nada, se conserva el original.
        if (formatoWeb(file) && mayor <= maxLado && resultado.blob.size >= file.size) {
            return { archivo: file, cambio: false };
        }

        var base = (file.name || 'imagen').replace(/\.[^.]+$/, '') || 'imagen';
        var nuevo = new File([resultado.blob], base + (resultado.png ? '.png' : '.jpg'), {
            type: resultado.png ? 'image/png' : 'image/jpeg',
            lastModified: file.lastModified || Date.now()
        });

        return { archivo: nuevo, cambio: true, antes: file.size, despues: nuevo.size };
    }

    /** Procesa varios archivos de a uno (para no saturar la memoria del celular). */
    async function procesar(archivos, opc) {
        opc = opc || {};
        var lista = Array.prototype.slice.call(archivos || []);
        var salida = [];
        for (var i = 0; i < lista.length; i++) {
            var r = await procesarArchivo(lista[i], opc);
            salida.push(r.archivo);
        }

        return salida;
    }

    function opcionesDe(input) {
        return {
            maxLado: parseInt(input.getAttribute('data-max-lado'), 10) || LADO_DEF,
            maxKB: parseInt(input.getAttribute('data-max-kb'), 10) || OBJETIVO_KB_DEF,
            png: input.getAttribute('data-png') === '1'
        };
    }

    function aceptaImagenes(input) {
        var accept = (input.getAttribute('accept') || '').toLowerCase();

        return accept === '' || /image|\.(jpe?g|png|webp|gif|bmp|avif|heic)/.test(accept);
    }

    function estadoDe(input) {
        if (input.type !== 'file' || input.classList.contains('d-none') || input.hidden) { return null; }
        var anclaje = input.parentElement && input.parentElement.classList.contains('input-group') ? input.parentElement : input;
        var sig = anclaje.nextElementSibling;
        if (sig && sig.classList.contains('auto-imagen-estado')) { return sig; }
        var el = document.createElement('small');
        el.className = 'auto-imagen-estado d-block mt-1';
        el.setAttribute('role', 'status');
        anclaje.insertAdjacentElement('afterend', el);

        return el;
    }

    function escribir(el, texto, tipo) {
        if (!el) { return; }
        el.textContent = texto;
        el.className = 'auto-imagen-estado d-block mt-1 ' + (tipo === 'error' ? 'text-warning' : tipo === 'ok' ? 'text-success' : 'text-muted');
    }

    function terminar() {
        pendientes = Math.max(0, pendientes - 1);
        if (pendientes === 0 && enEspera.length) {
            var cola = enEspera.splice(0);
            cola.forEach(function (it) {
                if (typeof it.form.requestSubmit === 'function') {
                    it.sub ? it.form.requestSubmit(it.sub) : it.form.requestSubmit();
                } else {
                    it.form.submit();
                }
            });
        }
    }

    // Intercepta la selección de archivos antes que cualquier otro script (fase de captura).
    document.addEventListener('change', function (e) {
        var input = e.target;
        if (e.__autoImagen || !input || input.type !== 'file' || input.getAttribute('data-auto-imagen') === 'no') { return; }

        var archivos = Array.prototype.slice.call(input.files || []);
        if (!archivos.length || !archivos.some(esImagen) || !aceptaImagenes(input)) { return; }

        e.stopImmediatePropagation();
        e.stopPropagation();

        var estado = estadoDe(input);
        escribir(estado, 'Ajustando la imagen automáticamente…', 'info');
        pendientes++;

        Promise.all(archivos.map(function (f) { return procesarArchivo(f, opcionesDe(input)); })).then(function (resultados) {
            var dt = new DataTransfer();
            var antes = 0, despues = 0, cambios = 0, fallos = 0, revisadas = 0;
            resultados.forEach(function (r) {
                dt.items.add(r.archivo);
                if (esImagen(r.archivo) && !esSvg(r.archivo)) { revisadas++; }
                if (r.cambio) { cambios++; antes += r.antes; despues += r.despues; }
                if (r.fallo) { fallos++; }
            });
            input.files = dt.files;

            if (cambios) {
                escribir(estado, '✔ Imagen ajustada automáticamente: ' + formatoPeso(antes) + ' → ' + formatoPeso(despues) + '.', 'ok');
            } else if (fallos) {
                escribir(estado, 'No se pudo ajustar esta imagen en tu navegador; se enviará tal cual (conviértela a JPG si falla).', 'error');
            } else if (revisadas) {
                escribir(estado, '✔ La imagen ya está en un tamaño adecuado.', 'ok');
            } else {
                escribir(estado, '', 'info');
            }
        }).catch(function () {
            escribir(estado, 'No se pudo ajustar la imagen; se enviará tal cual.', 'error');
        }).then(function () {
            var nuevo = new Event('change', { bubbles: true });
            nuevo.__autoImagen = true;
            input.dispatchEvent(nuevo);
            terminar();
        });
    }, true);

    // Si se envía el formulario mientras aún se ajusta una imagen, se espera y se envía solo al terminar.
    document.addEventListener('submit', function (e) {
        if (!pendientes) { return; }
        e.preventDefault();
        e.stopImmediatePropagation();
        enEspera.push({ form: e.target, sub: e.submitter || null });
    }, true);

    // Cualquier selector de imágenes acepta todos los formatos (el ajuste se encarga del resto).
    function ampliarAccept(raiz) {
        (raiz || document).querySelectorAll('input[type="file"][accept*="image/"]').forEach(function (i) {
            if (i.getAttribute('data-auto-imagen') !== 'no') { i.setAttribute('accept', 'image/*,.heic,.heif,.avif,.bmp'); }
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { ampliarAccept(); });
    } else {
        ampliarAccept();
    }

    window.AutoImagen = { procesar: procesar, procesarArchivo: procesarArchivo };
})();
