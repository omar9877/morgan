/* =====================================================================
   STRIKE STORE · estado de carga en botones de envío
   Cuando un formulario se envía de verdad, el botón muestra un girador y no se
   puede pulsar dos veces. Si otro script cancela el envío (validación), no hace nada.
   Para excluir un formulario: data-sin-carga. No cambia ningún nombre ni atributo
   que usen los formularios existentes.
   ===================================================================== */
(function () {
  'use strict';
  var activos = [];

  function quitar(btn) {
    btn.classList.remove('is-loading');
    btn.removeAttribute('aria-busy');
  }
  function limpiarTodo() { activos.splice(0).forEach(quitar); }

  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!(f instanceof HTMLFormElement) || f.hasAttribute('data-sin-carga') || f.target === '_blank') { return; }
    var btn = e.submitter || f.querySelector('button[type="submit"], input[type="submit"], button:not([type])');
    if (!btn || btn.disabled || btn.tagName === 'INPUT') { return; }
    // Espera un instante: si una validación llamó a preventDefault, no se muestra carga
    setTimeout(function () {
      if (e.defaultPrevented) { return; }
      btn.classList.add('is-loading');
      btn.setAttribute('aria-busy', 'true');
      activos.push(btn);
      setTimeout(function () { quitar(btn); }, 8000); // descargas (PDF/Excel) no recargan la página
    }, 0);
  });
  // Al volver con el botón "atrás" del navegador
  window.addEventListener('pageshow', function (ev) { if (ev.persisted) { limpiarTodo(); } });
})();
