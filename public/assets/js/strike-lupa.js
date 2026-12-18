/* =====================================================================
   STRIKE STORE · lupa de la ficha de producto
   Reemplaza el zoom de toda la imagen: al pasar el mouse sobre la foto aparece
   una lupa redonda que amplía SOLO la zona que queda debajo de ella.
   - Solo con mouse (en pantallas táctiles no hay zoom: se puede hacer scroll normal).
   - Funciona con la foto principal aunque cambie (miniaturas y flechas).
   - Respeta object-fit: contain (la foto no llena todo el cuadro).
   ===================================================================== */
(function () {
  'use strict';
  var cont = document.querySelector('.image-zoom-container[data-lupa]');
  var img = document.getElementById('main-product-image');
  if (!cont || !img) { return; }

  var FACTOR = parseFloat(cont.getAttribute('data-lupa-factor')) || 2.5;
  var lupa = document.createElement('div');
  lupa.className = 'lupa';
  lupa.setAttribute('aria-hidden', 'true');
  cont.appendChild(lupa);

  var raf = 0, ultimo = null;

  function fuente() { return img.getAttribute('data-zoom') || img.currentSrc || img.src; }

  // Rectángulo real que ocupa la foto dentro del cuadro (object-fit: contain)
  function areaImagen() {
    var cw = img.clientWidth, ch = img.clientHeight, nw = img.naturalWidth, nh = img.naturalHeight;
    if (!nw || !nh || !cw || !ch) { return null; }
    var s = Math.min(cw / nw, ch / nh);
    var w = nw * s, h = nh * s;
    return { x: (cw - w) / 2, y: (ch - h) / 2, w: w, h: h };
  }

  function pintar() {
    raf = 0;
    if (!ultimo) { return; }
    var caja = img.getBoundingClientRect();
    var a = areaImagen();
    if (!a) { return; }
    var px = ultimo.clientX - caja.left, py = ultimo.clientY - caja.top;
    // Fuera de la foto (franjas vacías del cuadro): sin lupa
    if (px < a.x || px > a.x + a.w || py < a.y || py > a.y + a.h) { lupa.classList.remove('is-activa'); return; }
    var r = lupa.clientWidth / 2 || 80;
    var contCaja = cont.getBoundingClientRect();
    lupa.style.left = (ultimo.clientX - contCaja.left) + 'px';
    lupa.style.top = (ultimo.clientY - contCaja.top) + 'px';
    var src = fuente();
    if (lupa.getAttribute('data-src') !== src) {
      lupa.style.backgroundImage = 'url("' + src + '")';
      lupa.setAttribute('data-src', src);
    }
    // Foto de baja resolución: se amplía menos para que no se pixele (máx. FACTOR; mín. 1.8)
    var escala = a.w / img.naturalWidth;
    var f = Math.max(1.8, Math.min(FACTOR, 2.2 / escala));
    lupa.style.backgroundSize = (a.w * f) + 'px ' + (a.h * f) + 'px';
    lupa.style.backgroundPosition = (r - (px - a.x) * f) + 'px ' + (r - (py - a.y) * f) + 'px';
    lupa.classList.add('is-activa');
  }

  function mover(e) {
    if (e.pointerType && e.pointerType !== 'mouse') { return; }
    ultimo = e;
    if (!raf) { raf = requestAnimationFrame(pintar); }
  }
  function salir() { ultimo = null; lupa.classList.remove('is-activa'); }

  cont.addEventListener('pointermove', mover);
  cont.addEventListener('pointerenter', mover);
  cont.addEventListener('pointerleave', salir);
  cont.addEventListener('pointercancel', salir);
  // Al cambiar de foto, la lupa se esconde hasta que el mouse se mueva de nuevo
  img.addEventListener('load', function () { lupa.removeAttribute('data-src'); });
  window.addEventListener('scroll', salir, { passive: true });
})();
