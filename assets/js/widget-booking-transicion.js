/**
 * assets/js/widget-booking-transicion.js
 *
 * Transición fluida al saltar del #widget_booking a reservas.todoviajes.com.mx.
 *
 * QUÉ RESUELVE
 * El widget es un script externo: cuando el usuario pulsa BUSCAR hace una
 * navegación completa a la plataforma de reservas. Entre el clic y la carga de
 * la otra página el navegador se queda "pensando" con la pantalla congelada y
 * luego salta en blanco. Eso es lo que se percibe como lentitud.
 *
 * QUÉ HACE ESTE ARCHIVO
 * Detecta el envío del formulario del widget y pinta de inmediato un overlay
 * con la identidad de Todo Viajes (#C81B23 + Montserrat). La navegación sigue
 * su curso normal, pero el usuario ve una transición cuidada en lugar de una
 * pantalla congelada. No toca la lógica del widget ni sus parámetros.
 *
 * QUÉ NO HACE (todavía)
 * No "se salta" la pantalla intermedia de la plataforma de reservas. Para eso
 * hay que conocer la URL final y los nombres de parámetros que genera el
 * widget, que son suyos y no están documentados. Por eso este script IMPRIME
 * EN CONSOLA la URL exacta a la que el widget navega (ver TV_DEBUG abajo):
 * con ese dato se puede construir la redirección directa en un segundo paso.
 */
(function () {
    'use strict';

    // Ponlo en true, recarga, haz una búsqueda y copia de la consola la línea
    // "[TodoViajes] URL destino del widget:". Ese es el dato que falta para
    // implementar el salto directo.
    var TV_DEBUG = true;

    var TIEMPO_MAXIMO_OVERLAY = 12000; // si algo falla, no dejar el overlay pegado
    var overlay = null;
    var temporizador = null;

    function crearOverlay() {
        if (document.getElementById('tvTransicionReservas')) {
            return document.getElementById('tvTransicionReservas');
        }

        var el = document.createElement('div');
        el.id = 'tvTransicionReservas';
        el.setAttribute('role', 'status');
        el.setAttribute('aria-live', 'polite');
        el.innerHTML =
            '<div class="tv-transicion__caja">' +
                '<div class="tv-transicion__spinner" aria-hidden="true"></div>' +
                '<p class="tv-transicion__titulo">Buscando tu viaje</p>' +
                '<p class="tv-transicion__texto">Estamos consultando disponibilidad en tiempo real…</p>' +
            '</div>';

        document.body.appendChild(el);
        return el;
    }

    function mostrarOverlay() {
        overlay = crearOverlay();
        // Forzar reflow para que la transición de opacidad se vea.
        void overlay.offsetWidth;
        overlay.classList.add('tv-transicion--visible');

        clearTimeout(temporizador);
        temporizador = setTimeout(ocultarOverlay, TIEMPO_MAXIMO_OVERLAY);
    }

    function ocultarOverlay() {
        if (!overlay) return;
        overlay.classList.remove('tv-transicion--visible');
        clearTimeout(temporizador);
    }

    /**
     * Reconstruye la URL a la que el widget está por navegar, para dejarla
     * registrada. Solo lectura: no altera el envío.
     */
    function registrarDestino(form) {
        if (!TV_DEBUG || !form) return;
        try {
            var accion = form.getAttribute('action') || window.location.href;
            var metodo = (form.getAttribute('method') || 'get').toLowerCase();
            var datos = new URLSearchParams(new FormData(form)).toString();
            var destino = metodo === 'get' && datos ? accion + (accion.indexOf('?') === -1 ? '?' : '&') + datos : accion;

            console.log('[TodoViajes] URL destino del widget:', destino);
            console.log('[TodoViajes] método:', metodo, '| parámetros:', datos);
        } catch (e) {
            console.log('[TodoViajes] No se pudo leer el destino del widget:', e);
        }
    }

    // --- Enganches ---------------------------------------------------------
    // Se usa captura (true) y delegación en document porque el widget inyecta
    // su markup después, de forma asíncrona: no existe al cargar la página.

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.closest || !form.closest('#widget_booking')) return;
        registrarDestino(form);
        mostrarOverlay();
    }, true);

    document.addEventListener('click', function (e) {
        var destino = e.target.closest ? e.target.closest('#widget_booking button, #widget_booking input[type="submit"], #widget_booking a') : null;
        if (!destino) return;

        // Los controles internos del widget (pestañas, +/- de ocupación,
        // desplegables) también son botones: solo interesa el de búsqueda.
        var esBusqueda =
            destino.type === 'submit' ||
            /buscar|search/i.test(destino.textContent || '') ||
            /buscar|search/i.test(destino.value || '');

        if (!esBusqueda) return;
        mostrarOverlay();
    }, true);

    // Si el usuario vuelve con el botón "atrás", la página puede restaurarse
    // desde la bfcache con el overlay todavía encima.
    window.addEventListener('pageshow', ocultarOverlay);

    // Si el widget abrió el destino en otra pestaña, esta página sigue viva:
    // al recuperar el foco se retira el overlay.
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') ocultarOverlay();
    });
})();
