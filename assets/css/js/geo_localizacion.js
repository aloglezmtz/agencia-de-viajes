/**
 * assets/js/geo-location.js
 *
 * Pide la ubicación del visitante, comprueba que esté dentro de México o
 * Estados Unidos y consulta al servidor cuál es la agencia más cercana.
 *
 * Uso:
 *   <script src="assets/js/geo-location.js"></script>
 *   <script>
 *     TodoViajesGeo.sugerirAgencia({
 *       onAgencia: a => { ... },   // se ejecuta con la agencia encontrada
 *       onError:   m => { ... }    // opcional
 *     });
 *   </script>
 */
(function (global) {
    'use strict';

    // Cajas geográficas aproximadas. Sirven para descartar rápido a alguien
    // fuera de la región ANTES de gastar una petición al servidor; el filtro
    // definitivo por país lo hace igualmente la consulta SQL.
    var REGIONES = {
        MX: { latMin: 14.5, latMax: 32.8, lngMin: -118.5, lngMax: -86.7 },
        US: { latMin: 24.4, latMax: 49.4, lngMin: -125.0, lngMax: -66.9 }
    };

    /**
     * Ruta del endpoint calculada a partir de la ubicación de ESTE script.
     *
     * Antes estaba fija como '/ajax/agencia_cercana.php', lo que rompía cuando
     * el sitio no vive en la raíz del dominio: en XAMPP el proyecto está en
     * localhost/todoviajeslocal/, y el navegador resolvía la ruta absoluta
     * como localhost/ajax/... devolviendo 404. Al derivarla de la URL real del
     * script funciona igual en local y en producción.
     */
    var ENDPOINT = (function () {
        var actual = document.currentScript && document.currentScript.src;

        if (!actual) {
            var scripts = document.getElementsByTagName('script');
            for (var i = scripts.length - 1; i >= 0; i--) {
                if (scripts[i].src && scripts[i].src.indexOf('geo-location.js') !== -1) {
                    actual = scripts[i].src;
                    break;
                }
            }
        }

        if (actual) {
            // .../assets/js/geo-location.js  ->  .../ajax/agencia_cercana.php
            var base = actual.split('/assets/js/')[0];
            if (base !== actual) {
                return base + '/ajax/agencia_cercana.php';
            }
        }

        // Último recurso: relativo a la página actual.
        return 'ajax/agencia_cercana.php';
    })();
    var CLAVE_SESION = 'tv_geoloc_preguntada';

    /** Devuelve 'MX', 'US' o null según dónde caigan las coordenadas. */
    function detectarPais(lat, lng) {
        for (var codigo in REGIONES) {
            var r = REGIONES[codigo];
            if (lat >= r.latMin && lat <= r.latMax && lng >= r.lngMin && lng <= r.lngMax) {
                return codigo;
            }
        }
        return null;
    }

    /**
     * Distancia en km entre dos puntos (fórmula de Haversine).
     * El servidor ya la calcula en SQL; esta versión sirve para ordenar
     * listados en el navegador sin pedir de nuevo al backend.
     */
    function haversine(lat1, lng1, lat2, lng2) {
        var R = 6371; // radio de la Tierra en km
        var rad = function (g) { return g * Math.PI / 180; };
        var dLat = rad(lat2 - lat1);
        var dLng = rad(lng2 - lng1);
        var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(rad(lat1)) * Math.cos(rad(lat2)) *
                Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    /** Ordena una lista de agencias por cercanía a unas coordenadas. */
    function ordenarPorCercania(agencias, lat, lng) {
        return agencias
            .filter(function (a) { return a.latitud && a.longitud; })
            .map(function (a) {
                a.distancia_km = Math.round(
                    haversine(lat, lng, parseFloat(a.latitud), parseFloat(a.longitud)) * 10
                ) / 10;
                return a;
            })
            .sort(function (a, b) { return a.distancia_km - b.distancia_km; });
    }

    /** Pide coordenadas al navegador. */
    function obtenerCoordenadas(opciones) {
        opciones = opciones || {};
        return new Promise(function (resolve, reject) {
            if (!('geolocation' in navigator)) {
                reject(new Error('Este navegador no permite geolocalización.'));
                return;
            }
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    resolve({ lat: pos.coords.latitude, lng: pos.coords.longitude });
                },
                function (err) {
                    reject(new Error(
                        err.code === err.PERMISSION_DENIED
                            ? 'El usuario no autorizó compartir su ubicación.'
                            : 'No se pudo obtener la ubicación.'
                    ));
                },
                {
                    timeout: opciones.timeout || 8000,
                    maximumAge: opciones.maximumAge || 600000,
                    enableHighAccuracy: false
                }
            );
        });
    }

    /** Consulta al servidor la agencia más cercana a unas coordenadas. */
    function consultarAgenciaCercana(lat, lng) {
        var fd = new FormData();
        fd.append('lat', lat);
        fd.append('lng', lng);
        return fetch(ENDPOINT, { method: 'POST', body: fd })
            .then(function (r) { return r.json(); });
    }

    /**
     * Flujo completo: pide permiso, valida región y devuelve la agencia.
     * Solo pregunta una vez por sesión de navegación, para no ser intrusivo.
     */
    function sugerirAgencia(cfg) {
        cfg = cfg || {};
        var onAgencia = cfg.onAgencia || function () {};
        var onError = cfg.onError || function () {};

        if (!cfg.forzar && sessionStorage.getItem(CLAVE_SESION)) {
            onError('Ya se consultó la ubicación en esta sesión.');
            return;
        }

        obtenerCoordenadas(cfg)
            .then(function (coords) {
                sessionStorage.setItem(CLAVE_SESION, '1');

                var pais = detectarPais(coords.lat, coords.lng);
                if (!pais) {
                    onError('La ubicación está fuera de México y Estados Unidos.');
                    return null;
                }

                return consultarAgenciaCercana(coords.lat, coords.lng)
                    .then(function (data) {
                        if (!data || !data.success) {
                            onError((data && data.message) || 'No se encontró una agencia cercana.');
                            return;
                        }
                        onAgencia(data.agencia, pais, coords);
                    });
            })
            .catch(function (err) {
                sessionStorage.setItem(CLAVE_SESION, '1');
                onError(err.message);
            });
    }

    global.TodoViajesGeo = {
        detectarPais: detectarPais,
        haversine: haversine,
        ordenarPorCercania: ordenarPorCercania,
        obtenerCoordenadas: obtenerCoordenadas,
        consultarAgenciaCercana: consultarAgenciaCercana,
        sugerirAgencia: sugerirAgencia
    };

})(window);