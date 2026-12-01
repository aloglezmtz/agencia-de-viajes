(function () {
    'use strict';

    // ---------------------------------------------------------------
    // Estado
    // ---------------------------------------------------------------
    const cache = new Map();               // slug -> datos de artículo
    let articulosEdicion = [];             // [{slug, titulo, numero_pagina}, ...] en orden
    let indiceActual = 0;                  // posición dentro de articulosEdicion
    let idEdicionActual = null;

    const BITACORA_KEY = 'tv_bitacora';

    // ---------------------------------------------------------------
    // Arranque
    // ---------------------------------------------------------------
    document.addEventListener('DOMContentLoaded', () => {
        const boot = window.RV_BOOT || null;
        if (!boot || !boot.articulo) {
            return; // sin edición publicada: la vista vacía ya se muestra en PHP
        }

        idEdicionActual = boot.id_edicion;
        articulosEdicion = boot.articulos || [];
        cache.set(boot.articulo.slug, boot.articulo);
        indiceActual = articulosEdicion.findIndex(a => a.slug === boot.articulo.slug);
        if (indiceActual < 0) indiceActual = 0;

        pintarArticulo(boot.articulo, 'ninguna');
        construirIndice(boot.indice || []);
        actualizarContadorBitacora();

        document.getElementById('rv-abrir')?.addEventListener('click', abrirPortada);
        document.getElementById('rv-cerrar')?.addEventListener('click', () => history.length > 1 ? history.back() : (window.location.href = './'));
        document.getElementById('rv-btn-indice')?.addEventListener('click', () => abrirPanel('rv-panel-indice'));
        document.getElementById('rv-btn-bitacora')?.addEventListener('click', () => { renderBitacora(); abrirPanel('rv-panel-bitacora'); });
        document.querySelectorAll('[data-cerrar-panel]').forEach(el => el.addEventListener('click', cerrarPaneles));
        document.getElementById('rv-panel-overlay')?.addEventListener('click', cerrarPaneles);

        document.getElementById('rv-prev')?.addEventListener('click', () => irA(indiceActual - 1, 'derecha'));
        document.getElementById('rv-next')?.addEventListener('click', () => irA(indiceActual + 1, 'izquierda'));

        document.getElementById('rv-buscar-input')?.addEventListener('input', onBuscar);

        document.getElementById('rv-sheet-overlay')?.addEventListener('click', cerrarSheet);
        document.getElementById('rv-sheet-cerrar')?.addEventListener('click', cerrarSheet);
    });

    // ---------------------------------------------------------------
    // Portada
    // ---------------------------------------------------------------
    function abrirPortada() {
        const portada = document.getElementById('rv-portada');
        const nav = document.getElementById('rv-nav');
        portada.classList.add('rv-abierta');
        setTimeout(() => nav.classList.add('rv-visible'), 250);
    }

    // ---------------------------------------------------------------
    // Navegación entre artículos
    // ---------------------------------------------------------------
    async function irA(nuevoIndice, direccion) {
        if (nuevoIndice < 0 || nuevoIndice >= articulosEdicion.length) return;
        const slug = articulosEdicion[nuevoIndice].slug;
        indiceActual = nuevoIndice;

        let articulo = cache.get(slug);
        if (!articulo) {
            articulo = await obtenerArticulo(slug);
            if (!articulo) return;
            cache.set(slug, articulo);
        }
        pintarArticulo(articulo, direccion);
    }

    async function irASlug(slug) {
        const idx = articulosEdicion.findIndex(a => a.slug === slug);
        await irA(idx < 0 ? indiceActual : idx, 'ninguna');
        cerrarPaneles();
    }
    window.rvIrASlug = irASlug;

    async function obtenerArticulo(slug) {
        try {
            const res = await fetch('revista/ajax/articulo.php?slug=' + encodeURIComponent(slug));
            const data = await res.json();
            return data.success ? data.articulo : null;
        } catch (e) {
            return null;
        }
    }

    function pintarArticulo(a, direccion) {
        const claseEntrada = direccion === 'derecha' ? 'rv-pagina-entrando-inv'
                            : direccion === 'izquierda' ? 'rv-pagina-entrando'
                            : '';

        // --- Escritorio: izquierda (foto) ---
        const izq = document.getElementById('rv-pagina-izquierda');
        izq.className = 'relative aspect-[3/4] bg-[#111] rounded-l-[28px] overflow-hidden ' + claseEntrada;
        izq.innerHTML = `
            <img src="${a.imagen_principal}" class="w-full h-full object-cover" alt="${escapeHtml(a.titulo)}">
            <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-black/0 to-black/10"></div>
            ${a.nombre_continente ? `<span class="absolute top-5 left-5 text-[11px] tracking-widest uppercase font-bold text-white bg-black/30 backdrop-blur px-3 py-1 rounded-full">${escapeHtml(a.nombre_continente)}</span>` : ''}
            <div class="absolute bottom-6 left-6 right-6 text-white">
                <p class="text-2xl font-bold font-['Montserrat'] leading-tight">${escapeHtml(a.titulo)}</p>
                ${a.nombre_pais ? `<p class="text-sm opacity-80">${escapeHtml(a.nombre_pais)}</p>` : ''}
            </div>
            <span class="absolute bottom-5 right-6 text-white/70 text-xs font-mono">p. ${String(a.numero_pagina).padStart(3, '0')}</span>
            <div id="rv-marcadores-host"></div>
        `;
        const host = izq.querySelector('#rv-marcadores-host');
        (a.marcadores || []).forEach(m => host.appendChild(crearMarcadorEl(m)));

        // --- Escritorio: derecha (texto) ---
        const der = document.getElementById('rv-pagina-derecha');
        der.className = 'relative aspect-[3/4] bg-white rounded-r-[28px] overflow-y-auto px-8 py-10 md:px-12 md:py-14 ' + claseEntrada;
        der.innerHTML = renderTextoPagina(a);

        // --- Móvil ---
        const movil = document.getElementById('rv-pagina-movil');
        if (movil) {
            movil.className = 'rv-fade-in';
            movil.innerHTML = `
                <div class="relative aspect-[4/5] rounded-t-[24px] overflow-hidden bg-[#111]">
                    <img src="${a.imagen_principal}" class="w-full h-full object-cover" alt="${escapeHtml(a.titulo)}">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-black/0 to-black/10"></div>
                    <div id="rv-marcadores-host-movil"></div>
                </div>
                <div class="bg-white rounded-b-[24px] px-6 py-8">${renderTextoPagina(a)}</div>
            `;
            const hostM = movil.querySelector('#rv-marcadores-host-movil');
            (a.marcadores || []).forEach(m => hostM.appendChild(crearMarcadorEl(m)));
        }

        // Botones prev/next
        const btnPrev = document.getElementById('rv-prev');
        const btnNext = document.getElementById('rv-next');
        if (btnPrev) btnPrev.disabled = indiceActual <= 0;
        if (btnNext) btnNext.disabled = indiceActual >= articulosEdicion.length - 1;

        // Contador
        const contador = document.getElementById('rv-contador');
        if (contador) contador.textContent = `${indiceActual + 1} / ${articulosEdicion.length}`;

        window.history.replaceState(null, '', '#' + a.slug);
    }

    function renderTextoPagina(a) {
        const parrafos = (a.contenido || '')
            .split(/\n\s*\n/)
            .map(p => p.trim())
            .filter(Boolean)
            .map(p => `<p class="text-[15px] leading-[1.9] text-[#3a3939] mb-5">${escapeHtml(p)}</p>`)
            .join('');

        const paquetesBtn = (a.paquetes && a.paquetes.length)
            ? `<a href="paquetes?articulo=${encodeURIComponent(a.slug)}" class="inline-flex items-center gap-2 mt-4 text-sm font-bold text-[#bb0114]">
                   Ver ${a.paquetes.length} paquete${a.paquetes.length > 1 ? 's' : ''} relacionado${a.paquetes.length > 1 ? 's' : ''}
                   <span class="material-symbols-outlined text-base">arrow_forward</span>
               </a>`
            : '';

        return `
            <div class="rv-texto-entrando max-w-[560px] mx-auto">
                ${a.kicker ? `<p class="text-[11px] tracking-[0.2em] uppercase font-bold text-[#bb0114] mb-3">${escapeHtml(a.kicker)}</p>` : ''}
                <h2 class="text-3xl md:text-4xl font-extrabold font-['Montserrat'] text-[#1b1c1c] leading-tight mb-2">${escapeHtml(a.titulo)}</h2>
                ${a.subtitulo ? `<p class="italic text-[#bb0114]/80 text-base mb-6">${escapeHtml(a.subtitulo)}</p>` : ''}
                <div class="w-10 h-px bg-[#bb0114]/40 mb-6"></div>
                ${parrafos}
                ${paquetesBtn}
                <div class="mt-10 pt-4 border-t border-black/5 flex justify-between text-xs text-[#5f5e5e]">
                    <span>${a.coordenadas ? escapeHtml(a.coordenadas) : ''}</span>
                    <span>${a.pie_editorial ? escapeHtml(a.pie_editorial) : ''}</span>
                </div>
            </div>
        `;
    }

    // ---------------------------------------------------------------
    // Marcadores
    // ---------------------------------------------------------------
    const ICONOS_TIPO = {
        hotel: 'hotel', restaurante: 'restaurant', experiencia: 'auto_awesome',
        tour: 'tour', paquete: 'luggage',
    };

    function crearMarcadorEl(m) {
        const el = document.createElement('button');
        el.className = 'rv-marcador';
        el.style.left = m.pos_x + '%';
        el.style.top = m.pos_y + '%';
        el.setAttribute('aria-label', m.titulo);
        el.addEventListener('click', (ev) => { ev.stopPropagation(); abrirSheetMarcador(m); });
        return el;
    }

    function abrirSheetMarcador(m) {
        document.getElementById('rv-sheet-tipo').innerHTML =
            `<span class="material-symbols-outlined text-[#bb0114]">${ICONOS_TIPO[m.tipo] || 'place'}</span>
             <span class="uppercase tracking-widest text-[11px] font-bold text-[#5f5e5e]">${escapeHtml(m.subtitulo || m.tipo)}</span>`;
        document.getElementById('rv-sheet-titulo').textContent = m.titulo || '';
        document.getElementById('rv-sheet-desc').textContent = m.descripcion || '';

        const btnPaquete = document.getElementById('rv-sheet-paquete');
        if (m.id_paquete) {
            btnPaquete.classList.remove('hidden');
            btnPaquete.href = 'paquetes?id_paquete=' + encodeURIComponent(m.id_paquete);
        } else {
            btnPaquete.classList.add('hidden');
        }

        const btnGuardar = document.getElementById('rv-sheet-guardar');
        btnGuardar.onclick = () => {
            guardarEnBitacora(m);
            btnGuardar.textContent = 'Guardado ✓';
            btnGuardar.disabled = true;
        };
        const yaGuardado = leerBitacora().some(item => item.id === 'm' + m.id_marcador);
        btnGuardar.textContent = yaGuardado ? 'Guardado ✓' : 'Guardar en mi bitácora';
        btnGuardar.disabled = yaGuardado;

        document.getElementById('rv-sheet-overlay').classList.add('rv-visible');
        document.getElementById('rv-sheet').classList.add('rv-visible');
    }

    function cerrarSheet() {
        document.getElementById('rv-sheet-overlay').classList.remove('rv-visible');
        document.getElementById('rv-sheet').classList.remove('rv-visible');
    }

    // ---------------------------------------------------------------
    // Índice
    // ---------------------------------------------------------------
    function construirIndice(indice) {
        const cont = document.getElementById('rv-indice-lista');
        if (!cont) return;
        cont.innerHTML = '';

        indice.forEach((continente, i) => {
            const wrap = document.createElement('div');
            wrap.className = 'rv-acordeon border-b border-black/5';
            wrap.innerHTML = `
                <button class="w-full flex items-center justify-between py-4 text-left" data-toggle>
                    <span class="font-bold font-['Montserrat']">${escapeHtml(continente.nombre)}</span>
                    <span class="material-symbols-outlined rv-acordeon-chevron">expand_more</span>
                </button>
                <div class="rv-acordeon-cuerpo"><div class="pb-4 space-y-1"></div></div>
            `;
            const lista = wrap.querySelector('.rv-acordeon-cuerpo > div');
            continente.articulos.forEach(art => {
                const item = document.createElement('button');
                item.className = 'w-full text-left px-3 py-2 rounded-lg hover:bg-black/5 text-sm flex justify-between';
                item.innerHTML = `<span>${escapeHtml(art.titulo)}</span><span class="text-[#5f5e5e]">${escapeHtml(art.pais || '')}</span>`;
                item.addEventListener('click', () => irASlug(art.slug));
                lista.appendChild(item);
            });
            wrap.querySelector('[data-toggle]').addEventListener('click', () => wrap.classList.toggle('rv-abierto'));
            if (i === 0) wrap.classList.add('rv-abierto');
            cont.appendChild(wrap);
        });
    }

    function onBuscar(ev) {
        const termino = ev.target.value.trim().toLowerCase();
        const resultados = document.getElementById('rv-buscar-resultados');
        if (!resultados) return;
        if (termino.length < 2) { resultados.innerHTML = ''; return; }

        const coincidencias = articulosEdicion.filter(a => a.titulo.toLowerCase().includes(termino));
        resultados.innerHTML = coincidencias.map(a =>
            `<button class="w-full text-left px-3 py-2 rounded-lg hover:bg-black/5 text-sm" onclick="rvIrASlug('${a.slug}')">${escapeHtml(a.titulo)}</button>`
        ).join('') || '<p class="text-sm text-[#5f5e5e] px-3 py-2">Sin resultados.</p>';
    }

    // ---------------------------------------------------------------
    // Paneles (índice / bitácora)
    // ---------------------------------------------------------------
    function abrirPanel(idPanel) {
        document.getElementById('rv-panel-overlay').classList.add('rv-visible');
        document.querySelectorAll('.rv-panel').forEach(p => p.classList.toggle('rv-visible', p.id === idPanel));
    }
    function cerrarPaneles() {
        document.getElementById('rv-panel-overlay').classList.remove('rv-visible');
        document.querySelectorAll('.rv-panel').forEach(p => p.classList.remove('rv-visible'));
    }

    // ---------------------------------------------------------------
    // Mi Bitácora (localStorage)
    // ---------------------------------------------------------------
    function leerBitacora() {
        try { return JSON.parse(localStorage.getItem(BITACORA_KEY) || '[]'); }
        catch (e) { return []; }
    }
    function guardarBitacora(items) {
        localStorage.setItem(BITACORA_KEY, JSON.stringify(items));
        actualizarContadorBitacora();
    }
    function guardarEnBitacora(m) {
        const items = leerBitacora();
        const id = 'm' + m.id_marcador;
        if (items.some(i => i.id === id)) return;
        const articuloActual = articulosEdicion[indiceActual];
        items.push({
            id, tipo: m.tipo, titulo: m.titulo, subtitulo: m.subtitulo || '',
            articulo_slug: articuloActual ? articuloActual.slug : '',
            articulo_titulo: articuloActual ? articuloActual.titulo : '',
        });
        guardarBitacora(items);
    }
    function quitarDeBitacora(id) {
        guardarBitacora(leerBitacora().filter(i => i.id !== id));
        renderBitacora();
    }
    window.rvQuitarDeBitacora = quitarDeBitacora;

    function actualizarContadorBitacora() {
        const badge = document.getElementById('rv-bitacora-contador');
        if (!badge) return;
        const n = leerBitacora().length;
        badge.textContent = String(n);
        badge.classList.toggle('hidden', n === 0);
    }

    function renderBitacora() {
        const items = leerBitacora();
        const cont = document.getElementById('rv-bitacora-lista');
        const vacio = document.getElementById('rv-bitacora-vacio');
        const cta = document.getElementById('rv-bitacora-cta');
        if (!cont) return;

        if (!items.length) {
            cont.innerHTML = '';
            vacio?.classList.remove('hidden');
            cta?.classList.add('hidden');
            return;
        }
        vacio?.classList.add('hidden');
        cta?.classList.remove('hidden');

        cont.innerHTML = items.map(i => `
            <div class="flex items-start justify-between gap-3 py-3 border-b border-black/5">
                <div>
                    <p class="font-semibold text-sm">${escapeHtml(i.titulo)}</p>
                    <p class="text-xs text-[#5f5e5e]">${escapeHtml(i.subtitulo)} — ${escapeHtml(i.articulo_titulo)}</p>
                </div>
                <button onclick="rvQuitarDeBitacora('${i.id}')" class="text-[#5f5e5e] hover:text-[#bb0114]">
                    <span class="material-symbols-outlined text-lg">delete</span>
                </button>
            </div>
        `).join('');

        if (cta) {
            const cuerpo = items.map(i => `- ${i.titulo} (${i.subtitulo || i.tipo}) — visto en "${i.articulo_titulo}"`).join('%0D%0A');
            cta.href = `mailto:correo@example.com?subject=${encodeURIComponent('Quiero curar mi viaje — Mi Bitácora')}&body=${encodeURIComponent('Hola, guardé estos lugares desde la revista y me gustaría armar un viaje con ellos:')}%0D%0A%0D%0A${cuerpo}`;
        }
    }

    // ---------------------------------------------------------------
    // Utils
    // ---------------------------------------------------------------
    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }
})();
