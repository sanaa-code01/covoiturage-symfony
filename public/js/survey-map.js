/*
 * Cartes d'arpentage générées (thème Hallmark « Furrow »).
 *
 * Chaque <canvas data-survey> reçoit un relief en courbes de niveau (bruit + marching squares) et des plis de papier.
 * Le canvas de l'accueil (#survey-map) reçoit en plus, à partir de <script id="map-data"> :
 *   - la côte atlantique et méditerranéenne du Maroc (points géographiques réels) et l'océan ;
 *   - les villes à leurs vraies coordonnées GPS ;
 *   - le réseau des trajets à venir, en pointillés ;
 *   - un clic sur une ville la choisit comme départ, puis comme arrivée, dans le formulaire de recherche.
 * Pas de tuile ni de photo : tout est dessiné.
 */
(() => {
    const css = getComputedStyle(document.documentElement);
    const token = (name, fallback) => css.getPropertyValue(name).trim() || fallback;
    const C = {
        ink: token('--color-ink', 'black'),
        muted: token('--color-muted', 'grey'),
        contour: token('--color-contour', 'peru'),
        water: token('--color-water', 'slategray'),
        accent: token('--color-accent', 'orange'),
        sheet: token('--color-paper-2', 'white'),
    };
    const fontBody = token('--font-body', 'sans-serif');
    const fontMono = token('--font-outlier', 'monospace');

    // Côte du Maroc, du sud-ouest au nord-est (latitude, longitude) : Tarfaya → Sidi Ifni → … → Tanger → Al Hoceïma
    const COAST = [
        [27.9, -12.9], [28.6, -11.2], [29.38, -10.17], [29.8, -9.88], [30.4, -9.66], [30.63, -9.89], [31.0, -9.83],
        [31.51, -9.78], [32.0, -9.55], [32.3, -9.26], [32.7, -8.95], [33.24, -8.52], [33.6, -7.7], [33.69, -7.39],
        [33.95, -6.9], [34.26, -6.66], [34.6, -6.45], [35.19, -6.16], [35.47, -6.04], [35.79, -5.92], [35.79, -5.8],
        [35.84, -5.56], [35.89, -5.32], [35.68, -5.32], [35.45, -5.08], [35.21, -4.67], [35.25, -3.93], [35.4, -2.9],
    ];

    // --- Bruit de valeur déterministe : le même relief à chaque visite ---------------------------
    const hash = (x, y) => {
        let h = (x * 374761393 + y * 668265263) ^ 0x5bd1e995;
        h = Math.imul(h ^ (h >>> 13), 1274126177);
        return ((h ^ (h >>> 16)) >>> 0) / 4294967295;
    };
    const smooth = (t) => t * t * (3 - 2 * t);
    const noise = (x, y) => {
        const xi = Math.floor(x), yi = Math.floor(y), xf = smooth(x - xi), yf = smooth(y - yi);
        const a = hash(xi, yi), b = hash(xi + 1, yi), c = hash(xi, yi + 1), d = hash(xi + 1, yi + 1);
        return a + (b - a) * xf + (c - a) * yf + (a - b - c + d) * xf * yf;
    };
    const fbm = (x, y) => noise(x, y) * 0.55 + noise(x * 2.1, y * 2.1) * 0.28 + noise(x * 4.3, y * 4.3) * 0.17;
    const SEG = { 1: [3, 0], 2: [0, 1], 3: [3, 1], 4: [1, 2], 5: [3, 0, 1, 2], 6: [0, 2], 7: [3, 2], 8: [3, 2], 9: [0, 2], 10: [0, 1, 3, 2], 11: [1, 2], 12: [3, 1], 13: [0, 1], 14: [3, 0] };

    function contours(ctx, W, H, seed) {
        const step = 8, scale = 1 / 230;
        const cols = Math.ceil(W / step) + 1, rows = Math.ceil(H / step) + 1;
        const f = new Float32Array(cols * rows);
        for (let j = 0; j < rows; j++) for (let i = 0; i < cols; i++) f[j * cols + i] = fbm(i * step * scale + seed, j * step * scale + 1.3);
        for (let level = 0.12, k = 0; level < 0.92; level += 0.035, k++) {
            const major = k % 5 === 0;
            ctx.strokeStyle = C.contour;
            ctx.globalAlpha = major ? 0.55 : 0.3;
            ctx.lineWidth = major ? 1.1 : 0.6;
            ctx.beginPath();
            for (let j = 0; j < rows - 1; j++) for (let i = 0; i < cols - 1; i++) {
                const a = f[j * cols + i], b = f[j * cols + i + 1], c = f[(j + 1) * cols + i + 1], d = f[(j + 1) * cols + i];
                const idx = (a > level) | ((b > level) << 1) | ((c > level) << 2) | ((d > level) << 3);
                const seg = SEG[idx];
                if (!seg) continue;
                const x = i * step, y = j * step;
                const p = [
                    [x + step * (level - a) / (b - a), y],
                    [x + step, y + step * (level - b) / (c - b)],
                    [x + step * (level - d) / (c - d), y + step],
                    [x, y + step * (level - a) / (d - a)],
                ];
                for (let s = 0; s < seg.length; s += 2) { ctx.moveTo(...p[seg[s]]); ctx.lineTo(...p[seg[s + 1]]); }
            }
            ctx.stroke();
        }
        ctx.globalAlpha = 1;
    }

    function folds(ctx, W, H) {
        ctx.strokeStyle = C.ink;
        ctx.globalAlpha = 0.05;
        ctx.lineWidth = 1;
        [[W * 0.5, 0, W * 0.5, H], [0, H * 0.5, W, H * 0.5]].forEach(([x1, y1, x2, y2]) => { ctx.beginPath(); ctx.moveTo(x1, y1); ctx.lineTo(x2, y2); ctx.stroke(); });
        ctx.globalAlpha = 1;
    }

    function setup(canvas) {
        const rect = canvas.getBoundingClientRect();
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.round(rect.width * dpr);
        canvas.height = Math.round(rect.height * dpr);
        const ctx = canvas.getContext('2d');
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        return { ctx, rect, W: rect.width, H: rect.height };
    }

    // --- Bandeaux des pages intérieures : relief seul --------------------------------------------
    function drawPlain(canvas) {
        const { ctx, W, H } = setup(canvas);
        contours(ctx, W, H, Number(canvas.dataset.seed || 7.1));
        folds(ctx, W, H);
    }

    // --- La carte de l'accueil --------------------------------------------------------------------
    function drawHome(canvas, data, state) {
        const { ctx, rect, W, H } = setup(canvas);
        const cities = data.cities || [];

        // Zone où tient le pays : la colonne réservée (.map-stage), en coordonnées du canvas
        const stage = document.querySelector('.map-stage');
        const sr = stage ? stage.getBoundingClientRect() : rect;
        const narrow = W < 900;
        const area = narrow
            ? { x: 24, y: 24, w: W - 48, h: H - 48 }
            : { x: sr.left - rect.left + 60, y: sr.top - rect.top + 20, w: sr.width - 120, h: sr.height - 40 };

        const lats = cities.map((c) => c.lat), lons = cities.map((c) => c.lon);
        const minLat = Math.min(...lats), maxLat = Math.max(...lats), minLon = Math.min(...lons), maxLon = Math.max(...lons);
        // Projection équirectangulaire corrigée par la latitude moyenne
        const k = Math.cos(((minLat + maxLat) / 2) * Math.PI / 180);
        const s = Math.min(area.w / ((maxLon - minLon) * k || 1), area.h / (maxLat - minLat || 1));
        const offX = area.x + (area.w - (maxLon - minLon) * k * s) / 2;
        const offY = area.y + (area.h - (maxLat - minLat) * s) / 2;
        const project = (lat, lon) => [offX + (lon - minLon) * k * s, offY + (maxLat - lat) * s];
        state.project = project;

        // L'océan : à l'ouest et au nord de la côte
        const coast = COAST.map(([lat, lon]) => project(lat, lon));
        const sea = new Path2D();
        sea.moveTo(-20, H + 400);
        sea.lineTo(coast[0][0], Math.max(coast[0][1], H + 400));
        coast.forEach(([x, y]) => sea.lineTo(x, y));
        sea.lineTo(W + 20, coast[coast.length - 1][1]);
        sea.lineTo(W + 20, -20);
        sea.lineTo(-20, -20);
        sea.closePath();

        // Le relief, seulement sur la terre
        ctx.save();
        const land = new Path2D();
        land.rect(0, 0, W, H);
        land.addPath(sea);
        ctx.clip(land, 'evenodd');
        contours(ctx, W, H, 3.7);
        ctx.restore();

        // L'eau : un lavis et des hachures horizontales, la côte en trait plein
        ctx.save();
        ctx.clip(sea);
        ctx.fillStyle = C.water;
        ctx.globalAlpha = 0.1;
        ctx.fillRect(0, 0, W, H);
        ctx.globalAlpha = 0.22;
        ctx.strokeStyle = C.water;
        ctx.lineWidth = 0.6;
        ctx.beginPath();
        for (let y = 6; y < H; y += 9) { ctx.moveTo(0, y); ctx.lineTo(W, y); }
        ctx.stroke();
        ctx.restore();
        ctx.globalAlpha = 1;
        ctx.strokeStyle = C.water;
        ctx.lineWidth = 1.6;
        ctx.beginPath();
        coast.forEach(([x, y], i) => (i ? ctx.lineTo(x, y) : ctx.moveTo(x, y)));
        ctx.stroke();

        // Nom de l'océan, le long de la côte
        if (!narrow) {
            const [ox, oy] = project(31.2, -11.1);
            ctx.save();
            ctx.translate(ox, oy);
            ctx.rotate(-1.05);
            ctx.font = `500 13px ${fontBody}`;
            ctx.fillStyle = C.water;
            ctx.fillText('Océan Atlantique', 0, 0);
            ctx.restore();
        }
        folds(ctx, W, H);

        // Le réseau des trajets à venir
        const byName = Object.fromEntries(cities.map((c) => [c.name, project(c.lat, c.lon)]));
        ctx.strokeStyle = C.ink;
        ctx.lineWidth = 1.4;
        ctx.globalAlpha = 0.55;
        ctx.setLineDash([5, 5]);
        (data.routes || []).forEach((names) => {
            const pts = names.map((n) => byName[n]).filter(Boolean);
            if (pts.length < 2) return;
            ctx.beginPath();
            pts.forEach(([x, y], i) => (i ? ctx.lineTo(x, y) : ctx.moveTo(x, y)));
            ctx.stroke();
        });
        ctx.setLineDash([]);
        ctx.globalAlpha = 1;

        // Les villes ; départ en mandarine, arrivée cerclée d'encre
        const boxes = [];
        const free = (b) => !boxes.some((o) => b.x < o.x + o.w && b.x + b.w > o.x && b.y < o.y + o.h && b.y + b.h > o.y);
        state.points = [];
        cities.forEach((c) => {
            const [x, y] = byName[c.name];
            const isFrom = String(c.id) === state.from, isTo = String(c.id) === state.to, isHover = state.hover === c.id;
            state.points.push({ id: c.id, x, y });
            ctx.beginPath();
            ctx.arc(x, y, isFrom || isTo ? 8 : isHover ? 6 : 4.5, 0, Math.PI * 2);
            ctx.fillStyle = isFrom ? C.accent : C.ink;
            ctx.fill();
            ctx.lineWidth = isTo ? 3 : 2;
            ctx.strokeStyle = isTo ? C.ink : C.sheet;
            if (isTo) { ctx.fillStyle = C.sheet; ctx.fill(); }
            ctx.stroke();
            boxes.push({ x: x - 5, y: y - 5, w: 10, h: 10 });
        });
        cities.forEach((c) => {
            const [x, y] = byName[c.name];
            const strong = String(c.id) === state.from || String(c.id) === state.to || state.hover === c.id;
            ctx.font = `${strong ? 600 : 500} 13px ${strong ? fontMono : fontBody}`;
            const w = ctx.measureText(c.name).width;
            const candidates = [[x + 11, y + 4], [x - 11 - w, y + 4], [x - w / 2, y - 12], [x - w / 2, y + 20]];
            for (const [lx, ly] of candidates) {
                const b = { x: lx - 4, y: ly - 13, w: w + 8, h: 18 };
                if (!free(b)) continue;
                boxes.push(b);
                if (strong) {
                    ctx.fillStyle = C.ink;
                    ctx.beginPath(); ctx.roundRect ? ctx.roundRect(b.x, b.y, b.w, b.h, 4) : ctx.rect(b.x, b.y, b.w, b.h); ctx.fill();
                    ctx.fillStyle = C.sheet;
                } else {
                    ctx.fillStyle = C.ink;
                }
                ctx.fillText(c.name, lx, ly);
                break;
            }
        });
    }

    // --- Mise en route ----------------------------------------------------------------------------
    const plain = [...document.querySelectorAll('canvas[data-survey]')];
    const home = document.getElementById('survey-map');
    const dataNode = document.getElementById('map-data');
    const data = home && dataNode ? JSON.parse(dataNode.textContent) : null;
    const fromSel = document.getElementById('from'), toSel = document.getElementById('to');
    const state = { from: fromSel?.value || '', to: toSel?.value || '', hover: null, points: [] };

    const drawAll = () => {
        plain.forEach(drawPlain);
        if (home && data && (data.cities || []).length) drawHome(home, data, state);
    };

    if (home && data) {
        const nearest = (ev) => {
            const r = home.getBoundingClientRect();
            const mx = ev.clientX - r.left, my = ev.clientY - r.top;
            let best = null, dist = 16;
            state.points.forEach((p) => { const d = Math.hypot(p.x - mx, p.y - my); if (d < dist) { dist = d; best = p; } });
            return best;
        };
        home.addEventListener('mousemove', (ev) => {
            const p = nearest(ev);
            home.style.cursor = p ? 'pointer' : 'default';
            const id = p ? p.id : null;
            if (id !== state.hover) { state.hover = id; drawHome(home, data, state); }
        });
        // Un clic choisit le départ, puis l'arrivée ; un troisième clic recommence
        home.addEventListener('click', (ev) => {
            const p = nearest(ev);
            if (!p || !fromSel || !toSel) return;
            const id = String(p.id);
            if (!state.from || (state.from && state.to)) { state.from = id; state.to = ''; }
            else if (id !== state.from) { state.to = id; }
            fromSel.value = state.from;
            toSel.value = state.to;
            drawHome(home, data, state);
        });
        [fromSel, toSel].forEach((sel) => sel && sel.addEventListener('change', () => {
            state.from = fromSel.value; state.to = toSel.value; drawHome(home, data, state);
        }));
    }

    drawAll();
    let frame;
    window.addEventListener('resize', () => { cancelAnimationFrame(frame); frame = requestAnimationFrame(drawAll); });
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(drawAll);
})();
