/* STRIKE STORE · validaciones de formularios en el navegador
   (el servidor vuelve a validar todo: esto solo ayuda a corregir antes de enviar).
   Atributos:
     [data-toggle-password="idInput"]   botón ojo: muestra u oculta la contraseña
     [data-password-rules]              input de contraseña con su lista de requisitos (#id_reglas)
     [data-confirm-for="idInput"]       input que debe ser igual a otro
     [data-email]                       correo con dominio completo (nombre@dominio.com)
     [data-phone][data-country="idSel"] teléfono según el país elegido (select de ubicación)
     [data-ubicacion]                   select "BO|Departamento" / "PE"; muestra el prefijo del país
*/
(function () {
    'use strict';

    var UBI = window.STRIKE_UBI || { base: 'BO', paises: {} };
    var EMAIL = /^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/;
    var REGLAS = {
        largo: function (v) { return v.length >= 8; },
        mayuscula: function (v) { return /[A-Z]/.test(v); },
        numero: function (v) { return /[0-9]/.test(v); }
    };

    function $(id) { return document.getElementById(id); }

    function paisDe(valor) { return String(valor || '').split('|')[0] || UBI.base; }

    function mensajeDe(input) {
        var anfitrion = input.closest('.pw-wrap, .input-group, .tel-grupo') || input;
        var caja = anfitrion.parentNode.querySelector(':scope > .js-msg[data-de="' + (input.id || input.name) + '"]');
        if (!caja) {
            caja = document.createElement('div');
            caja.className = 'js-msg';
            caja.setAttribute('data-de', input.id || input.name);
            caja.setAttribute('role', 'alert');
            anfitrion.insertAdjacentElement('afterend', caja);
        }
        return caja;
    }

    function estado(input, error) {
        var caja = mensajeDe(input);
        if (error) {
            input.classList.add('is-invalid');
            input.classList.remove('is-valid');
            caja.textContent = error;
            caja.style.display = 'block';
        } else {
            input.classList.remove('is-invalid');
            if (input.value) { input.classList.add('is-valid'); } else { input.classList.remove('is-valid'); }
            caja.textContent = '';
            caja.style.display = 'none';
        }
        return !error;
    }

    /* ---------- Mostrar / ocultar contraseña ---------- */
    document.addEventListener('click', function (e) {
        var boton = e.target.closest('[data-toggle-password]');
        if (!boton) { return; }
        var input = $(boton.getAttribute('data-toggle-password'));
        if (!input) { return; }
        var mostrar = input.type === 'password';
        input.type = mostrar ? 'text' : 'password';
        var icono = boton.querySelector('i');
        if (icono) { icono.className = 'bi ' + (mostrar ? 'bi-eye-slash' : 'bi-eye'); }
        boton.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
        boton.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
        boton.setAttribute('title', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
    });

    /* ---------- Requisitos de la contraseña ---------- */
    function pintarReglas(input) {
        var lista = $(input.id + '_reglas');
        var valor = input.value;
        var todas = true;
        if (lista) {
            lista.querySelectorAll('[data-rule]').forEach(function (li) {
                var cumple = REGLAS[li.getAttribute('data-rule')](valor);
                li.classList.toggle('ok', cumple);
                li.classList.toggle('mal', !cumple && valor.length > 0);
                var i = li.querySelector('i');
                if (i) { i.className = 'bi ' + (cumple ? 'bi-check-circle-fill' : (valor.length ? 'bi-x-circle-fill' : 'bi-circle')); }
                if (!cumple) { todas = false; }
            });
        } else {
            todas = Object.keys(REGLAS).every(function (k) { return REGLAS[k](valor); });
        }
        var vacioPermitido = !input.required && valor === '';
        var fuerza = $(input.id + '_fuerza');
        if (fuerza) {
            var puntos = Object.keys(REGLAS).filter(function (k) { return REGLAS[k](valor); }).length + (valor.length >= 12 ? 1 : 0);
            fuerza.setAttribute('data-nivel', valor ? Math.min(puntos, 4) : 0);
        }
        if (vacioPermitido) { estado(input, null); return true; }
        return estado(input, valor && !todas ? 'La contraseña debe tener 8 caracteres, una mayúscula y un número.' : (!valor && input.required ? 'Escribe una contraseña.' : null));
    }

    function revisarConfirmacion(input) {
        var base = $(input.getAttribute('data-confirm-for'));
        if (!base) { return true; }
        if (!input.value && !base.value) { return estado(input, null); }
        return estado(input, input.value !== base.value ? 'Las contraseñas no coinciden.' : null);
    }

    /* ---------- Correo ---------- */
    function revisarCorreo(input) {
        var v = input.value.trim();
        if (!v) { return estado(input, input.required ? 'Escribe tu correo electrónico.' : null); }
        if (!EMAIL.test(v)) {
            return estado(input, v.indexOf('@') < 0 ? 'Falta el @ en el correo.' : 'Escribe el dominio completo, por ejemplo nombre@dominio.com.');
        }
        return estado(input, null);
    }

    /* ---------- Teléfono por país ---------- */
    function reglaPais(codigo) { return UBI.paises[codigo] || UBI.paises.OT || { nombre: 'ese país', prefijo: '', min: 7, max: 15, patron: null, ejemplo: '' }; }

    function numeroNacional(valor, regla) {
        var d = String(valor || '').replace(/\D+/g, '');
        if (regla.prefijo && d.indexOf(regla.prefijo) === 0 && d.length > regla.max) { d = d.slice(regla.prefijo.length); }
        return d;
    }

    function revisarTelefono(input) {
        var sel = $(input.getAttribute('data-country'));
        var codigo = sel ? paisDe(sel.value) : UBI.base;
        var regla = reglaPais(codigo);
        var v = input.value.trim();
        if (!v) { return estado(input, input.required ? 'Escribe tu teléfono.' : null); }
        if (/[^0-9+\-\s().]/.test(v)) { return estado(input, 'El teléfono solo puede llevar números, espacios y los signos + - ( ).'); }
        var n = numeroNacional(v, regla);
        if (n.length < regla.min || n.length > regla.max) {
            var cuantos = regla.min === regla.max ? regla.min + ' dígitos' : 'entre ' + regla.min + ' y ' + regla.max + ' dígitos';
            return estado(input, 'El teléfono de ' + regla.nombre + ' debe tener ' + cuantos + (regla.prefijo ? ' (sin el +' + regla.prefijo + ')' : '') + '. Ejemplo: ' + regla.ejemplo + '.');
        }
        if (regla.patron && !new RegExp(regla.patron).test(n)) {
            return estado(input, 'Ese número no parece un teléfono válido de ' + regla.nombre + '. Ejemplo: ' + regla.ejemplo + '.');
        }
        return estado(input, null);
    }

    function actualizarPrefijos(select) {
        var regla = reglaPais(paisDe(select.value));
        document.querySelectorAll('[data-prefix-for="' + select.id + '"]').forEach(function (el) {
            el.textContent = regla.prefijo ? '+' + regla.prefijo : '+';
        });
        document.querySelectorAll('[data-country="' + select.id + '"]').forEach(function (tel) {
            tel.setAttribute('placeholder', 'Ej: ' + regla.ejemplo);
            tel.setAttribute('maxlength', String(regla.max + 8));
            if (tel.value) { revisarTelefono(tel); }
        });
    }

    /* ---------- Eventos ---------- */
    document.addEventListener('input', function (e) {
        var t = e.target;
        if (t.matches('[data-password-rules]')) {
            pintarReglas(t);
            document.querySelectorAll('[data-confirm-for="' + t.id + '"]').forEach(revisarConfirmacion);
        } else if (t.matches('[data-confirm-for]')) { revisarConfirmacion(t); }
        else if (t.matches('[data-email]') && (t.classList.contains('is-invalid') || t.classList.contains('is-valid'))) { revisarCorreo(t); }
        else if (t.matches('[data-phone]') && (t.classList.contains('is-invalid') || t.classList.contains('is-valid'))) { revisarTelefono(t); }
    });

    document.addEventListener('focusout', function (e) {
        var t = e.target;
        if (t.matches && t.matches('[data-email]')) { revisarCorreo(t); }
        else if (t.matches && t.matches('[data-phone]')) { revisarTelefono(t); }
    });

    document.addEventListener('change', function (e) {
        if (e.target.matches && e.target.matches('[data-ubicacion]')) { actualizarPrefijos(e.target); }
    });

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.matches || !form.hasAttribute('data-validar')) { return; }
        var primero = null;
        function registrar(ok, el) { if (!ok && !primero) { primero = el; } }
        form.querySelectorAll('[data-email]').forEach(function (el) { registrar(revisarCorreo(el), el); });
        form.querySelectorAll('[data-password-rules]').forEach(function (el) { registrar(pintarReglas(el), el); });
        form.querySelectorAll('[data-confirm-for]').forEach(function (el) { registrar(revisarConfirmacion(el), el); });
        form.querySelectorAll('[data-phone]').forEach(function (el) { registrar(revisarTelefono(el), el); });
        form.querySelectorAll('select[data-ubicacion][required]').forEach(function (el) {
            var ok = !!el.value;
            estado(el, ok ? null : 'Elige tu departamento de Bolivia o tu país.');
            registrar(ok, el);
        });
        if (primero) {
            e.preventDefault();
            primero.focus({ preventScroll: false });
        }
    }, true);

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-ubicacion]').forEach(actualizarPrefijos);
        document.querySelectorAll('[data-password-rules]').forEach(function (el) { if (el.value) { pintarReglas(el); } });
    });
})();
