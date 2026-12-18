/* MORGAN TECHNOLOGY · pequenas mejoras visuales (no tocan formularios ni datos) */
(function () {
  'use strict';

  // 1) La cabecera de la tienda gana sombra al bajar
  var header = document.querySelector('.header.sticky-top');
  if (header) {
    var onScroll = function () { header.classList.toggle('mg-scrolled', window.scrollY > 8); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  // 3) Carruseles de fotos ([data-carrusel]): pasan solos cada 3 s (o data-intervalo)
  function iniciarCarruseles() {
    var reducir = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('[data-carrusel]').forEach(function (cont) {
      var slides = Array.prototype.slice.call(cont.children).filter(function (el) { return el.tagName === 'A' || el.tagName === 'IMG' || el.tagName === 'DIV'; });
      if (slides.length < 2) { cont.classList.add('fotos-una'); return; }
      var pista = document.createElement('div');
      pista.className = 'fotos__pista';
      slides.forEach(function (el) { el.classList.add('fotos__slide'); pista.appendChild(el); });
      cont.appendChild(pista);

      var puntos = document.createElement('div');
      puntos.className = 'fotos__puntos';
      slides.forEach(function (_, i) {
        var b = document.createElement('button');
        b.type = 'button'; b.setAttribute('aria-label', 'Foto ' + (i + 1) + ' de ' + slides.length);
        b.addEventListener('click', function () { ir(i); reiniciar(); });
        puntos.appendChild(b);
      });
      cont.appendChild(puntos);

      var intervalo = parseInt(cont.getAttribute('data-intervalo'), 10) || 3000;
      var actual = 0, timer = null, visible = true, pausado = false;

      function marcar(i) {
        actual = i;
        Array.prototype.forEach.call(puntos.children, function (b, k) { b.classList.toggle('activo', k === i); b.setAttribute('aria-current', k === i ? 'true' : 'false'); });
      }
      function ir(i) {
        i = (i + slides.length) % slides.length;
        pista.scrollTo({ left: i * pista.clientWidth, behavior: reducir ? 'auto' : 'smooth' });
        marcar(i);
      }
      function parar() { if (timer) { clearInterval(timer); timer = null; } }
      function arrancar() {
        parar();
        if (reducir || pausado || !visible || document.hidden) { return; }
        timer = setInterval(function () { ir(actual + 1); }, intervalo);
      }
      function reiniciar() { arrancar(); }

      // El usuario desliza con el dedo: se sincronizan los puntos
      var espera;
      pista.addEventListener('scroll', function () {
        clearTimeout(espera);
        espera = setTimeout(function () { marcar(Math.round(pista.scrollLeft / pista.clientWidth)); }, 80);
      }, { passive: true });

      // Se pausa mientras el cursor está encima o el usuario toca / enfoca
      cont.addEventListener('mouseenter', function () { pausado = true; parar(); });
      cont.addEventListener('mouseleave', function () { pausado = false; arrancar(); });
      cont.addEventListener('focusin', function () { pausado = true; parar(); });
      cont.addEventListener('focusout', function () { pausado = false; arrancar(); });
      cont.addEventListener('touchstart', function () { pausado = true; parar(); }, { passive: true });
      cont.addEventListener('touchend', function () { setTimeout(function () { pausado = false; arrancar(); }, 4000); }, { passive: true });
      document.addEventListener('visibilitychange', arrancar);
      // Solo corre cuando está en pantalla
      if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (es) { visible = es[0].isIntersecting; arrancar(); }, { threshold: 0.25 }).observe(cont);
      }
      window.addEventListener('resize', function () { pista.scrollTo({ left: actual * pista.clientWidth }); });
      marcar(0); arrancar();
    });
  }
  iniciarCarruseles();

  // 2) Las tarjetas aparecen suavemente al entrar en pantalla
  var items = document.querySelectorAll('.product-item, .cat-card, .beneficio, .portada-seccion .seccion-cab');
  if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (e) {
      if (e.isIntersecting) { e.target.classList.add('mg-in'); io.unobserve(e.target); }
    });
  }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
  items.forEach(function (el, i) {
    el.classList.add('mg-reveal');
    el.style.transitionDelay = Math.min(i % 4, 3) * 60 + 'ms';
    io.observe(el);
  });
})();
