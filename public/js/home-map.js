/*
 * Carte de l'accueil : une vraie carte OpenStreetMap (fond CARTO Positron) recolorée aux tons du site,
 * les villes, et chaque trajet à venir tracé sur la vraie route (OSRM, chargé depuis /carte/trajets.json).
 *
 * - Un clic sur une ville la choisit comme départ, puis comme arrivée, dans le formulaire de recherche.
 * - Les trajets qui passent par le départ puis par l'arrivée choisis sont mis en valeur.
 * - Un clic sur un trajet ouvre une fiche avec un lien vers sa page.
 */
(() => {
    const el = document.getElementById('home-map');
    const citiesNode = document.getElementById('map-cities');
    if (!el || !citiesNode || typeof L === 'undefined') return;

    const css = getComputedStyle(document.documentElement);
    const token = (name, fallback) => css.getPropertyValue(name).trim() || fallback;
    const C = { ink: token('--color-ink', 'black'), accent: token('--color-accent', 'orange'), sheet: token('--color-paper-2', 'white'), muted: token('--color-muted', 'grey') };

    const cities = JSON.parse(citiesNode.textContent);
    const fromSel = document.getElementById('from'), toSel = document.getElementById('to');
    const counter = document.getElementById('map-count');
    const state = { from: fromSel?.value || '', to: toSel?.value || '' };

    const map = L.map(el, { zoomSnap: 0.5, scrollWheelZoom: false, zoomControl: true, attributionControl: true });
    // Tuiles OpenStreetMap standard (sans clé d'API), adoucies en CSS pour coller aux tons du site
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 12,
        minZoom: 5,
        attribution: '© <a href="https://www.openstreetmap.org/copyright">contributeurs OpenStreetMap</a>, itinéraires OSRM',
    }).addTo(map);
    // Le Maroc se place à droite du texte : on réserve à gauche la largeur du bloc .map-copy
    const placeMorocco = () => {
        const copy = document.querySelector('.map-copy');
        const wide = window.innerWidth > 960 && copy;
        const left = wide ? copy.getBoundingClientRect().right - el.getBoundingClientRect().left + 40 : 30;
        map.fitBounds(L.latLngBounds(cities.map((c) => [c.lat, c.lon])), { paddingTopLeft: [left, 60], paddingBottomRight: [60, wide ? 90 : 30] });
    };
    placeMorocco();
    window.addEventListener('resize', () => { map.invalidateSize(); placeMorocco(); });

    // --- Les trajets ---------------------------------------------------------------------------
    const routeLayer = L.layerGroup().addTo(map);
    let trips = [];
    const money = (cents) => (cents / 100).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH';
    const matches = (trip) => {
        if (!state.from) return true;
        const ids = trip.stops.map((s) => String(s.cityId));
        const i = ids.indexOf(state.from);
        if (i === -1) return false;
        return !state.to || ids.indexOf(state.to, i + 1) !== -1;
    };

    function drawRoutes() {
        routeLayer.clearLayers();
        let count = 0;
        trips.forEach((trip) => {
            const ok = matches(trip);
            if (ok) count++;
            const line = trip.geometry || trip.stops.map((s) => [s.lat, s.lon]);
            const poly = L.polyline(line, {
                color: ok && state.from ? C.accent : C.ink,
                weight: ok && state.from ? 5 : 3,
                opacity: ok ? 0.85 : 0.15,
                dashArray: trip.geometry ? null : '6 6',
            }).addTo(routeLayer);
            const stops = trip.stops.map((s) => `<span class="map-pop-stop"><span class="num">${s.time}</span> ${s.name}</span>`).join('');
            poly.bindPopup(`<div class="map-pop"><strong>${trip.stops[0].name} → ${trip.stops[trip.stops.length - 1].name}</strong>
                <span class="map-pop-meta">Le ${trip.date} avec ${trip.driver}, ${money(trip.price)} le trajet complet</span>
                ${stops}<a class="btn btn-success btn-sm mt-2" href="${trip.url}">Voir ce trajet</a></div>`);
            poly.on('mouseover', () => poly.setStyle({ weight: 6, opacity: 1 }));
            poly.on('mouseout', () => drawStyle(poly, trip));
            if (ok && state.from) poly.bringToFront();
        });
        if (counter) {
            counter.textContent = state.from
                ? `${count} trajet${count > 1 ? 's' : ''} à venir sur ce parcours`
                : `${trips.length} trajets à venir`;
        }
    }
    function drawStyle(poly, trip) {
        const ok = matches(trip);
        poly.setStyle({ weight: ok && state.from ? 5 : 3, opacity: ok ? 0.85 : 0.15 });
    }

    // --- Les villes ------------------------------------------------------------------------------
    const cityLayer = L.layerGroup().addTo(map);
    function drawCities() {
        cityLayer.clearLayers();
        cities.forEach((c) => {
            const id = String(c.id);
            const isFrom = id === state.from, isTo = id === state.to;
            const marker = L.circleMarker([c.lat, c.lon], {
                radius: isFrom || isTo ? 9 : 6,
                color: isTo ? C.ink : C.sheet,
                weight: isTo ? 4 : 2.5,
                fillColor: isFrom ? C.accent : isTo ? C.sheet : C.ink,
                fillOpacity: 1,
            }).addTo(cityLayer);
            // La carte a déjà ses noms de villes : notre étiquette n'apparaît qu'au survol, ou si la ville est choisie
            marker.bindTooltip(c.name, { permanent: isFrom || isTo, direction: 'right', offset: [8, 0], className: 'map-label' + (isFrom || isTo ? ' is-chosen' : '') });
            marker.on('click', () => choose(id));
        });
    }

    // Premier clic : départ ; deuxième : arrivée ; troisième : on recommence
    function choose(id) {
        if (!state.from || state.to) { state.from = id; state.to = ''; }
        else if (id !== state.from) { state.to = id; }
        if (fromSel) fromSel.value = state.from;
        if (toSel) toSel.value = state.to;
        redraw();
    }
    function redraw() { drawRoutes(); drawCities(); }
    [fromSel, toSel].forEach((sel) => sel && sel.addEventListener('change', () => { state.from = fromSel.value; state.to = toSel.value; redraw(); }));

    drawCities();
    fetch(el.dataset.routesUrl)
        .then((r) => (r.ok ? r.json() : []))
        .then((data) => { trips = data; redraw(); })
        .catch(() => { if (counter) counter.textContent = 'Trajets indisponibles pour le moment'; });
})();
