/* Comportamiento de las tarjetas Imacop: Ver (visor), Compartir, Favoritos.
   Usa delegación de eventos: funciona con tarjetas creadas después (admin). */
(function () {
    'use strict';
    var FAV_KEY = 'tv_favs';

    function leerFavs() { try { return JSON.parse(localStorage.getItem(FAV_KEY) || '[]'); } catch (e) { return []; } }
    function guardarFavs(a) { try { localStorage.setItem(FAV_KEY, JSON.stringify(a)); } catch (e) {} }

    function toast(msg) {
        var t = document.querySelector('.imc-toast');
        if (!t) { t = document.createElement('div'); t.className = 'imc-toast'; t.setAttribute('role', 'status'); document.body.appendChild(t); }
        t.textContent = msg; t.classList.add('show');
        clearTimeout(t._h); t._h = setTimeout(function () { t.classList.remove('show'); }, 2200);
    }

    /* ---------- Favoritos ---------- */
    function pintarFavs() {
        var favs = leerFavs().map(String);
        document.querySelectorAll('[data-imc-fav]').forEach(function (b) {
            var on = favs.indexOf(String(b.dataset.imcFav)) !== -1;
            b.classList.toggle('is-on', on);
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
            b.setAttribute('aria-label', on ? 'Quitar de favoritos' : 'Guardar en favoritos');
        });
    }
    window.imcAplicarFiltroFavs = function (soloFavs) {
        var favs = leerFavs().map(String), visibles = 0;
        document.querySelectorAll('.imc-card[data-id]').forEach(function (c) {
            var ok = !soloFavs || favs.indexOf(String(c.dataset.id)) !== -1;
            c.style.display = ok ? '' : 'none';
            if (ok) visibles++;
        });
        var vacio = document.getElementById('imcSinFavoritos');
        if (vacio) vacio.style.display = (soloFavs && visibles === 0) ? '' : 'none';
    };

    /* ---------- Visor ---------- */
    var lb, lbImg, lbCount, imgs = [], idx = 0;
    function crearVisor() {
        lb = document.createElement('div');
        lb.className = 'imc-lightbox'; lb.setAttribute('role', 'dialog'); lb.setAttribute('aria-modal', 'true');
        lb.innerHTML = '<button class="imc-lb-btn imc-lb-close" aria-label="Cerrar"><span class="material-symbols-outlined">close</span></button>' +
            '<button class="imc-lb-btn imc-lb-prev" aria-label="Anterior"><span class="material-symbols-outlined">chevron_left</span></button>' +
            '<img alt=""><button class="imc-lb-btn imc-lb-next" aria-label="Siguiente"><span class="material-symbols-outlined">chevron_right</span></button>' +
            '<div class="imc-lb-count"></div>';
        document.body.appendChild(lb);
        lbImg = lb.querySelector('img'); lbCount = lb.querySelector('.imc-lb-count');
        lb.addEventListener('click', function (e) {
            if (e.target === lb || e.target.closest('.imc-lb-close')) cerrarVisor();
            else if (e.target.closest('.imc-lb-prev')) mover(-1);
            else if (e.target.closest('.imc-lb-next')) mover(1);
        });
    }
    function mostrar() {
        lbImg.src = imgs[idx];
        lbCount.textContent = imgs.length > 1 ? (idx + 1) + ' / ' + imgs.length : '';
        lb.querySelector('.imc-lb-prev').style.display = lb.querySelector('.imc-lb-next').style.display = imgs.length > 1 ? '' : 'none';
    }
    function mover(d) { idx = (idx + d + imgs.length) % imgs.length; mostrar(); }
    function abrirVisor(lista, alt) {
        if (!lista.length) return;
        if (!lb) crearVisor();
        imgs = lista; idx = 0; lbImg.alt = alt || ''; mostrar();
        lb.classList.add('open'); document.body.style.overflow = 'hidden';
    }
    function cerrarVisor() { if (lb) { lb.classList.remove('open'); document.body.style.overflow = ''; } }
    document.addEventListener('keydown', function (e) {
        if (!lb || !lb.classList.contains('open')) return;
        if (e.key === 'Escape') cerrarVisor();
        else if (e.key === 'ArrowLeft') mover(-1);
        else if (e.key === 'ArrowRight') mover(1);
    });

    /* ---------- Compartir ---------- */
    function compartir(url, titulo) {
        var abs = new URL(url, window.location.href).href;
        if (navigator.share) {
            navigator.share({ title: titulo, text: titulo + ' — Todo Viajes', url: abs }).catch(function () {});
            return;
        }
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(abs).then(function () { toast('Enlace copiado'); }, function () { window.prompt('Copia este enlace:', abs); });
        } else { window.prompt('Copia este enlace:', abs); }
    }

    document.addEventListener('click', function (e) {
        var t;
        if ((t = e.target.closest('[data-imc-fav]'))) {
            var id = String(t.dataset.imcFav), favs = leerFavs().map(String), i = favs.indexOf(id);
            if (i === -1) favs.push(id); else favs.splice(i, 1);
            guardarFavs(favs); pintarFavs();
            var f = document.getElementById('imcSoloFavs');
            if (f && f.checked) window.imcAplicarFiltroFavs(true);
        } else if ((t = e.target.closest('[data-imc-ver]'))) {
            e.preventDefault();
            var lista = []; try { lista = JSON.parse(t.dataset.imcVer); } catch (err) {}
            abrirVisor(lista, t.dataset.imcTitulo);
        } else if ((t = e.target.closest('[data-imc-share]'))) {
            e.preventDefault(); compartir(t.dataset.imcShare, t.dataset.imcTitulo || document.title);
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        pintarFavs();
        var f = document.getElementById('imcSoloFavs');
        if (f) f.addEventListener('change', function () { window.imcAplicarFiltroFavs(f.checked); });
    });
    window.imcPintarFavs = pintarFavs;
})();
