@extends('layouts.app')

@section('title', 'DJs Destacados')
@section('description', 'Conoce a los DJs de la plataforma, sigue a tus favoritos y descubre sus remixes, mixes y
    playlists.')

    @push('styles')
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
                letter-spacing: 0
            }

            :root {
                --fg: #f0e8d8;
                --muted: #ad9c85;
                --border: #2a2520;
                --surface: #1e1b17;
                --nav-bg: rgba(15, 13, 11, .96);
                --hero-shade: rgba(15, 13, 11, .88);
                --hero-clear: rgba(15, 13, 11, .32);
                --accent-soft: rgba(245, 166, 35, .1);
                --accent-border: rgba(245, 166, 35, .4);
                --shadow: 0 10px 28px rgba(0, 0, 0, .35);
                --shimmer: rgba(245, 166, 35, .08)
            }

            a {
                color: inherit;
                text-decoration: none
            }

            button,
            input,
            select {
                font: inherit
            }

            button,
            a,
            input,
            select {
                -webkit-tap-highlight-color: transparent
            }

            button {
                cursor: pointer
            }

            img {
                display: block
            }

            button:disabled {
                cursor: not-allowed;
                opacity: .4
            }

            :focus-visible {
                outline: 2px solid var(--primary);
                outline-offset: 4px
            }

            #wloader {
                display: none;
            }

            .directory {
                max-width: var(--maxw);
                margin: auto;
                padding: 2.2rem 2rem 0
            }

            .section-head {
                display: flex;
                align-items: baseline;
                justify-content: space-between;
                gap: 1rem;
                margin-bottom: 1.5rem
            }

            .section-head h2 {
                font-size: 1.5rem;
                font-weight: 900;
                text-transform: uppercase
            }

            .section-head h2 span {
                color: var(--primary)
            }

            .section-head .count {
                color: var(--muted);
                font-size: .78rem;
                white-space: nowrap
            }

            .filters {
                display: grid;
                grid-template-columns: minmax(200px, 1fr) minmax(200px, 300px) 44px;
                gap: 1rem;
                padding: 0 0 1.5rem;
                border-bottom: 1px solid var(--border);
                align-items: end
            }

            .field label {
                display: block;
                font-size: .7rem;
                color: var(--muted);
                font-weight: 700;
                margin-bottom: .5rem
            }

            .search-wrap {
                position: relative
            }

            .search-wrap i {
                position: absolute;
                left: .85rem;
                top: 50%;
                transform: translateY(-50%);
                color: var(--muted);
                font-size: .85rem
            }

            .field input,
            .field select {
                width: 100%;
                height: 44px;
                border: 1px solid var(--border);
                border-radius: 8px;
                background: var(--surface);
                color: var(--fg);
                padding: 0 .8rem;
                font-size: .82rem
            }

            .field input {
                padding-left: 2.3rem
            }

            .field input::placeholder {
                color: var(--muted)
            }

            .icon-btn {
                width: 44px;
                height: 44px;
                display: grid;
                place-items: center;
                border: 1px solid var(--border);
                border-radius: 8px;
                background: var(--surface);
                color: var(--muted)
            }

            .icon-btn:hover {
                border-color: var(--primary);
                color: var(--primary)
            }

            .results {
                font-size: .78rem;
                color: var(--muted);
                margin: 1.3rem 0
            }

            .results strong {
                color: var(--primary)
            }

            .dj-grid {
                display: grid;
                grid-template-columns: repeat(5, 1fr);
                justify-content: center;
                gap: 1.2rem
            }

            @media(min-width: 2000px) {
                .dj-grid {
                    grid-template-columns: repeat(auto-fit, minmax(0, 250px));
                }
            }

            @media(max-width: 1240px) {
                .dj-grid {
                    grid-template-columns: repeat(4, 1fr)
                }
            }

            @media(max-width: 960px) {
                .dj-grid {
                    grid-template-columns: repeat(3, 1fr)
                }
            }

            @media(max-width: 720px) {
                .dj-grid {
                    grid-template-columns: repeat(2, 1fr)
                }
            }

            @media(max-width: 540px) {
                .dj-grid {
                    grid-template-columns: 1fr
                }
            }

            .dj-card {
                width: 100%;
                max-width: 100%;
                height: auto;
                display: flex;
                flex-direction: column;
                border: 1px solid var(--border);
                border-radius: 8px;
                background: var(--card);
                overflow: hidden;
                transition: transform .25s, border-color .25s, box-shadow .25s
            }

            .dj-card:hover {
                transform: translateY(-4px);
                border-color: var(--accent-border);
                background: black;
                box-shadow: var(--shadow)
            }

            .portrait {
                position: relative;
                width: 100%;
                height: 200px;
                flex-shrink: 0;
                overflow: hidden
            }

            .portrait img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                object-position: center;
                transition: transform .4s
            }

            .dj-card:hover img {
                transform: scale(1.04)
            }

            .card-body {
                display: flex;
                flex-direction: column;
                flex: 1;
                min-height: 0;
                padding: 0 12px 5px;
                gap: 7px
            }

            .card-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                min-height: 24px;
                z-index: 100;
                position: absolute;
                bottom: 0;
                width: 100%;
                padding: 0 10px;
                background: rgba(0, 0, 0, 0.5);
            }

            .dj-name {
                min-width: 0;
                font-size: .85rem;
                font-weight: 800;
                font-style: italic;
                overflow-wrap: anywhere;
                line-height: 1.2
            }

            .rating {
                display: flex;
                align-items: center;
                gap: 4px;
                flex-shrink: 0;
                font-size: .75rem;
                color: var(--primary)
            }

            .stats {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 4px;
                border-top: 1px solid var(--border);
                padding-top: 8px;
                flex: 1;
                align-content: center;
                text-align: center
            }

            .stats>div+div {
                border-left: 1px solid var(--border)
            }

            .stats dt {
                font-size: .6rem;
                color: var(--muted);
                margin-top: 3px;
                line-height: 1.3
            }

            .stats dd {
                font-size: .78rem;
                font-weight: 800;
                font-variant-numeric: tabular-nums;
                white-space: nowrap
            }

            .stats i {
                font-size: .65rem;
                color: var(--primary);
                margin-right: 4px
            }

            .profile-link {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                min-height: 30px;
                flex-shrink: 0;
                border: 1px solid var(--accent-border);
                border-radius: 5px;
                background: var(--accent-soft);
                color: var(--primary);
                font-size: .65rem;
                font-weight: 800
            }

            .profile-link:hover {
                background: var(--primary);
                color: var(--bg)
            }

            .pagination {
                display: flex;
                justify-content: center;
                gap: .4rem;
                flex-wrap: wrap;
                margin: 2rem 0
            }

            .page-btn {
                height: 38px;
                min-width: 38px;
                padding: 0 .65rem;
                border: 1px solid var(--border);
                border-radius: 6px;
                background: var(--card);
                color: var(--fg);
                font-size: .8rem;
                font-weight: 700
            }

            .page-btn.active {
                background: var(--primary);
                color: var(--bg);
                border-color: var(--primary)
            }

            .page-btn:hover:not(:disabled) {
                border-color: var(--primary)
            }

            .empty {
                grid-column: 1/-1;
                text-align: center;
                padding: 3.5rem 1rem;
                border-top: 1px solid var(--border)
            }

            .empty i {
                font-size: 2rem;
                color: var(--primary)
            }

            .empty h3 {
                font-size: 1.1rem;
                margin: 1rem 0 .5rem
            }

            .empty p {
                font-size: .85rem;
                color: var(--muted)
            }

            .empty button {
                margin-top: 1.2rem;
                padding: .6rem 1rem;
                border: 1px solid var(--primary);
                background: var(--accent-soft);
                color: var(--primary);
                border-radius: 6px
            }

            #skeleton {
                position: fixed;
                inset: 60px 0 0;
                background: var(--bg);
                z-index: 200;
                padding-bottom: 3rem;
                overflow: hidden;
                transition: opacity .35s
            }

            #skeleton.hide {
                opacity: 0;
                pointer-events: none
            }

            .sk {
                background: var(--surface);
                border-radius: 8px;
                position: relative;
                overflow: hidden
            }

            .sk::after {
                content: '';
                position: absolute;
                inset: 0;
                background: linear-gradient(90deg, transparent, var(--shimmer), transparent);
                animation: shimmer 1.3s infinite;
                transform: translateX(-100%)
            }

            @keyframes shimmer {
                to {
                    transform: translateX(100%)
                }
            }

            .sk-hero {
                height: 60vh;
                border-radius: 0
            }

            .sk-wrap {
                max-width: var(--maxw);
                margin: auto;
                padding: 2rem
            }

            .sk-title {
                width: 220px;
                height: 25px;
                margin-bottom: 1.5rem
            }

            .sk-filters {
                height: 70px;
                margin-bottom: 2rem
            }

            .sk-card {
                width: 100%;
                max-width: 300px;
                height: 300px
            }

            #content {
                opacity: 0;
                transition: opacity .35s
            }

            #content.show {
                opacity: 1
            }

            @media(max-width:540px) {
                .directory {
                    padding: 1.8rem 1rem 0
                }

                .section-head h2 {
                    font-size: 1.2rem
                }

                .filters {
                    grid-template-columns: minmax(0, 1fr) 44px;
                    gap: .8rem
                }

                .field:first-child {
                    grid-column: 1/-1
                }

                .dj-grid {
                    gap: 1rem
                }

                .sk-hero {
                    height: 260px
                }

                .sk-wrap {
                    padding: 1.5rem 1rem
                }
            }

            @media(max-width:291px) {
                .directory {
                    padding-left: 10px;
                    padding-right: 10px
                }

                .sk-wrap {
                    padding-left: 10px;
                    padding-right: 10px
                }
            }

            @media(prefers-reduced-motion:reduce) {

                *,
                *::before,
                *::after {
                    animation: none !important;
                    transition: none !important;
                    scroll-behavior: auto !important
                }
            }

            .directory {
                scroll-margin-top: 80px
            }
        </style>
    @endpush

@section('content')
    <div id="skeleton" aria-hidden="true">
        <div class="sk sk-hero"></div>
        <div class="sk-wrap">
            <div class="sk sk-title"></div>
            <div class="sk sk-filters"></div>
            <div class="dj-grid">
                <div class="sk sk-card"></div>
                <div class="sk sk-card"></div>
                <div class="sk sk-card"></div>
                <div class="sk sk-card"></div>
            </div>
        </div>
    </div>
    <div id="content">
        @include('partials.hero', [
            'baseTooltip' => 'La comunidad CubanPool',
            'baseTitle' => 'DJs',
            'baseAscent' => 'Destacados',
            'baseDescription' => 'Los nombres detrás de tus remixes favoritos.',
        ])
        <section class="directory" id="directory" aria-labelledby="directoryTitle" aria-busy="true">
            <div class="section-head">
                <h2 id="directoryTitle">Todos los <span>DJs</span></h2><span class="count" id="totalDjs"></span>
            </div>
            <form class="filters" id="filterForm" role="search">
                <div class="field"><label for="djSearch">Buscar por nombre</label>
                    <div class="search-wrap"><i class="fas fa-search" aria-hidden="true"></i><input type="search"
                            id="djSearch" placeholder="Buscar DJs..." autocomplete="off"></div>
                </div>
                <div class="field"><label for="djSort">Ordenar por</label><select id="djSort">
                        <option value="downloads-desc">Más descargas</option>
                        <option value="downloads-asc">Menos descargas</option>
                        <option value="rating-desc">Mayor valoración</option>
                        <option value="rating-asc">Menor valoración</option>
                        <option value="uploads-desc">Más música subida</option>
                        <option value="uploads-asc">Menos música subida</option>
                        <option value="followers-desc">Más seguidores</option>
                        <option value="followers-asc">Menos seguidores</option>
                        <option value="name-asc">Nombre: A–Z</option>
                        <option value="name-desc">Nombre: Z–A</option>
                    </select></div>
                <button class="icon-btn" type="button" id="resetFilters" aria-label="Restablecer filtros"
                    title="Restablecer filtros"><i class="fas fa-rotate-left" aria-hidden="true"></i></button>
            </form>
            <p class="results" id="resultsInfo" role="status" aria-live="polite"></p>
            <div class="dj-grid" id="djGrid"></div>
            <div class="pagination" id="pagination" role="navigation" aria-label="Paginación de DJs"></div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        // Datos de ejemplo; sustituir por el catálogo real al integrar esta vista.
        const djData = @json($djs);
        const pageSize = 15;
        let page = 1;
        const search = document.getElementById('djSearch'),
            sort = document.getElementById('djSort'),
            grid = document.getElementById('djGrid'),
            pagination = document.getElementById('pagination');
        const number = new Intl.NumberFormat('es-ES');
        const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es').trim();
        const escapeHTML = value => String(value).replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        } [char]));

        function filtered() {
            const query = normalize(search.value);
            const [field, direction] = sort.value.split('-');
            const factor = direction === 'asc' ? 1 : -1;
            return djData.filter(dj => normalize(dj.name).includes(query)).sort((a, b) => {
                const comparison = field === 'name' ? a.name.localeCompare(b.name, 'es') : (a[field] - b[field]);
                return comparison * factor || a.name.localeCompare(b.name, 'es') || a.id - b.id;
            });
        }

        function render() {
            const list = filtered(),
                pages = Math.ceil(list.length / pageSize);
            page = Math.max(1, Math.min(page, pages || 1));
            const start = (page - 1) * pageSize;
            document.getElementById('totalDjs').textContent = `${djData.length} DJs`;
            document.getElementById('resultsInfo').innerHTML = list.length ?
                `Mostrando <strong>${start + 1}–${Math.min(start + pageSize, list.length)}</strong> de <strong>${list.length}</strong> DJs` :
                '0 DJs encontrados';
            grid.innerHTML = list.slice(start, start + pageSize).map(dj =>
                `<article class="dj-card" data-id="${dj.id}">
 <div class="portrait"><img src="${escapeHTML(dj.img)}" alt="${escapeHTML(dj.name)}" width="300" height="160" loading="lazy"><div class="card-header"><h3 class="dj-name">${escapeHTML(dj.name)}</h3>
 <div class="rating" aria-label="Valoración media: ${dj.rating.toFixed(1)} de 5" title="Valoración media: ${dj.rating.toFixed(1)} de 5"><i class="fas fa-star" aria-hidden="true"></i><strong>${dj.rating.toFixed(1)}</strong></div></div></div>
 <div class="card-body">
 <dl class="stats"><div><dd><i class="fas fa-download" aria-hidden="true"></i>${number.format(dj.downloads)}</dd><dt>Descargas</dt></div><div><dd><i class="fas fa-music" aria-hidden="true"></i>${number.format(dj.uploads)}</dd><dt>Canciones</dt></div><div><dd><i class="fas fa-users" aria-hidden="true"></i>${number.format(dj.followers)}</dd><dt>Seguidores</dt></div></dl>
 <a class="profile-link" href="${dj.route}" aria-label="Ver perfil de ${escapeHTML(dj.name)}">VER PERFIL<i class="fas fa-arrow-right" aria-hidden="true"></i></a></div></article>`
            ).join('');
            if (!list.length) grid.innerHTML =
                '<div class="empty"><i class="fas fa-search" aria-hidden="true"></i><h3>No encontramos DJs</h3><p>Prueba con otro nombre.</p><button type="button" id="emptyReset">Restablecer búsqueda</button></div>';
            document.getElementById('emptyReset')?.addEventListener('click', resetFilters);
            pagination.hidden = pages <= 1;
            pagination.innerHTML = pages > 1 ?
                `<button class="page-btn" data-page="${page - 1}" aria-label="Página anterior" ${page === 1 ? 'disabled' : ''}><i class="fas fa-chevron-left" aria-hidden="true"></i></button>` +
                Array.from({
                        length: pages
                    }, (_, i) =>
                    `<button class="page-btn ${page === i + 1 ? 'active' : ''}" data-page="${i + 1}" aria-label="Página ${i + 1}" ${page === i + 1 ? 'aria-current="page"' : ''}>${i + 1}</button>`
                ).join('') +
                `<button class="page-btn" data-page="${page + 1}" aria-label="Página siguiente" ${page === pages ? 'disabled' : ''}><i class="fas fa-chevron-right" aria-hidden="true"></i></button>` :
                '';
        }

        function resetFilters() {
            search.value = '';
            sort.value = 'downloads-desc';
            page = 1;
            render();
        }
        search.addEventListener('input', () => {
            page = 1;
            render();
        });
        sort.addEventListener('change', () => {
            page = 1;
            render();
        });
        document.getElementById('filterForm').addEventListener('submit', event => event.preventDefault());
        document.getElementById('resetFilters').addEventListener('click', resetFilters);
        pagination.addEventListener('click', event => {
            const button = event.target.closest('[data-page]');
            if (!button || button.disabled) return;
            page = Number(button.dataset.page);
            render();
            document.getElementById('directory').scrollIntoView({
                behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' :
                    'smooth',
                block: 'start'
            });
            pagination.querySelector(`[data-page="${page}"]`)?.focus({
                preventScroll: true
            });
        });
        render();

        function reveal() {
            document.getElementById('content').classList.add('show');
            document.getElementById('skeleton').classList.add('hide');
            document.getElementById('directory').setAttribute('aria-busy', 'false');
            setTimeout(() => document.getElementById('skeleton').remove(), 400);
        }
        if (document.readyState === 'complete') reveal();
        else window.addEventListener('load', reveal, {
            once: true
        });
    </script>
@endpush
