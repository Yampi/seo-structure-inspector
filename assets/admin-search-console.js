/**
 * Baloa SEO - Panel de Search Console (Pro).
 * Componente Alpine "baloaGsc". Todos los textos visibles llegan traducidos desde PHP (BALOA_GSC.strings)
 * o están en la plantilla. Se renderiza con x-text (sin innerHTML).
 */
(function () {
    'use strict';

    var CFG = window.BALOA_GSC || { ajax_url: '', nonce: '', prefix: '', strings: {} };
    var S = CFG.strings || {};

    var TAB_SECTIONS = {
        overview: ['summary', 'trend', 'top', 'drops', 'broken', 'inspection', 'redirects', 'report'],
        performance: ['ctr', 'near', 'cannibal', 'noperf'],
        indexing: ['sitemaps', 'inspection', 'indexnow'],
        broken: ['broken', 'blocked', 'redirects', 'log'],
        report: ['report']
    };
    var NEEDS_GSC = ['summary', 'trend', 'top', 'ctr', 'near', 'drops', 'cannibal', 'noperf', 'sitemaps', 'inspection', 'blocked', 'report'];
    // Pestañas que solo tienen sentido con Search Console conectado.
    var GSC_TABS = ['overview', 'performance', 'report'];
    var BLOCKED_CODES = ['forbidden', 'server_error'];
    // 404 visibles antes de pulsar «Ver todas».
    var BROKEN_VISIBLE = 10;

    function fmt(template, values) {
        return String(template || '').replace(/%(\d+)\$[sd]/g, function (m, i) {
            var v = values[parseInt(i, 10) - 1];
            return v === undefined ? '' : String(v);
        });
    }

    function post(action, data) {
        var body = new FormData();
        body.append('action', CFG.prefix + action);
        body.append('nonce', CFG.nonce);
        Object.keys(data || {}).forEach(function (k) { body.append(k, data[k]); });

        return fetch(CFG.ajax_url, { method: 'POST', credentials: 'same-origin', body: body })
            .then(function (res) {
                return res.text().then(function (text) {
                    var json = null;
                    try { json = JSON.parse(text); } catch (e) { json = null; }
                    if (!json || typeof json.success === 'undefined') {
                        return { ok: false, message: S.unknown_error };
                    }
                    if (!json.success) {
                        return { ok: false, message: (json.data && json.data.message) || S.unknown_error, kind: json.data && json.data.kind };
                    }
                    return { ok: true, data: json.data };
                });
            })
            .catch(function () { return { ok: false, message: S.network_error }; });
    }

    function component() {
        // Promesas de carga por pestaña. Fuera del estado de Alpine: una promesa dentro de un proxy reactivo rompe la reactividad.
        var tabPromises = {};

        return {
            strings: S,
            loaded: false,
            state: { connected: false, account: null, property: null, conflicts: [], log_enabled: true, ai_available: false, crypto_ok: true },
            globalError: '',
            showWizard: false,
            step: 1,
            jsonText: '',
            saveError: '',
            pendingAccess: '',
            test: null,
            sites: [],
            selectedSite: '',
            copied: false,
            tab: 'performance',
            tabLoaded: {},
            sections: {},
            lastFetched: 0,
            // Todas las claves declaradas: con Alpine 3.14, :disabled="busy.x" deja el botón desactivado si la clave no existe.
            busy: { refresh: false, save: false, test: false, property: false, report: false, sitemap: false, inspect: false, indexnow: false, redirect: false, log: false },
            chartHover: null,
            chartRange: 90,
            reportError: '',
            feedUrl: '',
            sitemapMsg: { text: '', ok: true },
            redirectMsg: { text: '', ok: true, where: '', indexLink: '' },
            targets: {},
            manual: { source: '', target: '' },
            showAllBroken: false,
            showLog: false,
            showNewRedirect: false,
            showConnection: false,
            inspect: { running: false, error: '', info: '', onlyIssues: true },
            indexNowUrl: '',
            indexNowError: '',

            init: function () {
                var self = this;
                post('status').then(function (r) {
                    self.loaded = true;
                    if (!r.ok) { self.globalError = r.message; return; }
                    self.state = r.data;
                    if (!self.state.connected) {
                        self.openWizard(1);
                    } else if (!self.state.property) {
                        self.openWizard(6);
                        self.testConnection();
                    } else {
                        self.setTab('overview');
                    }
                });
            },

            // ── Estado de secciones ─────────────────────────────
            sec: function (name) { return this.sections[name] || { status: 'idle', data: null, error: '' }; },
            isReady: function () { return !!(this.state.connected && this.state.property); },
            isLoading: function (name) { return this.sec(name).status === 'loading'; },
            isError: function (name) { return this.sec(name).status === 'error'; },
            isEmpty: function (name) {
                var s = this.sec(name);
                if (s.status !== 'ready' || !s.data || name === 'indexnow') { return false; }
                if (name === 'summary') {
                    var m = s.data.metrics;
                    return !m || (m.current.impressions === 0 && m.previous.impressions === 0);
                }
                if (name === 'drops') {
                    var g = s.data.gains || { pages: [], queries: [] };
                    return !s.data.pages.length && !s.data.queries.length && !g.pages.length && !g.queries.length;
                }
                if (name === 'top') { return !s.data.pages.length && !s.data.queries.length; }
                if (name === 'report') { return !s.data.last; }
                // Sin inspecciones no se puede afirmar que no haya 403/5xx: lo explica otro aviso.
                if (name === 'blocked' && !s.data.inspected) { return false; }
                if (name === 'trend') {
                    return !(s.data.days || []).some(function (d) { return d.clicks > 0 || d.impressions > 0; });
                }
                return this.items(name).length === 0;
            },
            isFilled: function (name) { return this.sec(name).status === 'ready' && !this.isEmpty(name); },
            items: function (name) {
                var d = this.sec(name).data;
                if (!d) { return []; }
                if (name === 'sitemaps') { return d.sitemaps || []; }
                return d.items || [];
            },
            setSection: function (name, patch) {
                this.sections[name] = Object.assign({}, this.sec(name), patch);
            },

            loadSection: function (name) {
                var self = this;
                self.setSection(name, { status: 'loading', error: '' });
                return post('section', { section: name }).then(function (r) {
                    if (!r.ok) { self.setSection(name, { status: 'error', error: r.message }); return; }
                    self.setSection(name, { status: 'ready', data: r.data });
                    if (r.data && r.data.fetched_at) { self.lastFetched = Math.max(self.lastFetched, r.data.fetched_at); }
                    if (name === 'broken') { self.prefillTargets(r.data.items || []); }
                    if (name === 'sitemaps' && r.data.suggested && !self.feedUrl) { self.feedUrl = r.data.suggested; }
                });
            },

            loadTab: function (tab) {
                var self = this;
                var chain = Promise.resolve();
                (TAB_SECTIONS[tab] || []).forEach(function (name) {
                    if (!self.isReady() && NEEDS_GSC.indexOf(name) !== -1) { return; }
                    chain = chain.then(function () { return self.loadSection(name); });
                });
                self.tabLoaded[tab] = true;
                tabPromises[tab] = chain;
                return chain;
            },

            setTab: function (tab) {
                if (!this.isReady() && GSC_TABS.indexOf(tab) !== -1) { tab = 'broken'; }
                this.tab = tab;
                if (!this.tabLoaded[tab]) { this.loadTab(tab); }
                // goTo() espera a esta promesa para desplazarse cuando la pestaña ya cargó.
                return tabPromises[tab] || Promise.resolve();
            },

            // Cambio desde la barra de pestañas: si la barra quedó por encima de la pantalla, la nueva
            // pestaña se abre con la barra arriba, en vez de dejar al usuario a media página.
            selectTab: function (tab) {
                var nav = this.$refs.tabs;
                var bar = document.getElementById('wpadminbar');
                var offset = bar ? bar.offsetHeight : 0;
                var above = nav && nav.getBoundingClientRect().top < offset;
                this.setTab(tab);
                if (!above) { return; }
                this.$nextTick(function () {
                    window.scrollTo(0, window.scrollY + nav.getBoundingClientRect().top - offset);
                });
            },

            refreshAll: function () {
                var self = this;
                self.busy.refresh = true;
                post('refresh').then(function (r) {
                    self.busy.refresh = false;
                    if (!r.ok) { self.globalError = r.message; return; }
                    self.sections = {};
                    self.tabLoaded = {};
                    tabPromises = {};
                    self.lastFetched = 0;
                    self.reportError = '';
                    self.loadTab(self.tab);
                });
            },

            lastFetchedLabel: function () {
                return this.lastFetched ? fmt(S.fetched_at, [new Date(this.lastFetched * 1000).toLocaleString()]) : '';
            },

            // ── Asistente ───────────────────────────────────────
            openWizard: function (step) { this.showWizard = true; this.step = step; },
            closeWizard: function () {
                this.showWizard = false;
                this.sections = {};
                this.tabLoaded = {};
                tabPromises = {};
                this.setTab(this.isReady() ? 'overview' : 'broken');
            },

            readFile: function (event) {
                var self = this;
                var file = event.target.files && event.target.files[0];
                if (!file) { return; }
                var reader = new FileReader();
                reader.onload = function () { self.jsonText = String(reader.result || ''); };
                reader.onerror = function () { self.saveError = S.read_error; };
                reader.readAsText(file);
            },

            firstFailure: function () {
                return ((this.test && this.test.steps) || []).filter(function (s) { return !s.ok; })[0] || null;
            },

            saveCredentials: function () {
                var self = this;
                self.busy.save = true;
                self.saveError = '';
                post('save_credentials', { json: self.jsonText }).then(function (r) {
                    self.busy.save = false;
                    if (!r.ok) { self.saveError = r.message; return; }
                    self.jsonText = '';
                    self.applyTest(r.data);
                    var failed = self.firstFailure();
                    if (failed && ['sites', 'property', 'data'].indexOf(failed.id) !== -1) {
                        self.pendingAccess = failed.message;
                        self.step = 5;
                    } else {
                        self.step = 6;
                    }
                });
            },

            applyTest: function (data) {
                this.state = data.state;
                this.test = data.test;
                this.sites = (data.test && data.test.sites) || [];
                this.selectedSite = (this.state.property && this.state.property.site_url) || (this.sites[0] && this.sites[0].site_url) || '';
                if (data.test && data.test.ok) { this.pendingAccess = ''; }
            },

            testConnection: function () {
                var self = this;
                if (!self.state.connected) { return; }
                self.busy.test = true;
                post('test').then(function (r) {
                    self.busy.test = false;
                    if (!r.ok) { self.test = { ok: false, steps: [{ id: 'error', label: '', ok: false, message: r.message }] }; return; }
                    self.applyTest(r.data);
                });
            },

            loadProperties: function () {
                var self = this;
                post('properties').then(function (r) {
                    if (!r.ok) { self.test = { ok: false, steps: [{ id: 'error', label: '', ok: false, message: r.message }] }; return; }
                    self.sites = r.data.sites || [];
                    self.selectedSite = (r.data.property && r.data.property.site_url) || (self.sites[0] && self.sites[0].site_url) || '';
                });
            },

            saveProperty: function () {
                var self = this;
                self.busy.property = true;
                post('set_property', { site_url: self.selectedSite }).then(function (r) {
                    self.busy.property = false;
                    if (!r.ok) { self.test = { ok: false, steps: [{ id: 'property', label: '', ok: false, message: r.message }] }; return; }
                    self.state = r.data;
                    self.testConnection();
                });
            },

            disconnect: function () {
                var self = this;
                if (!window.confirm(S.confirm_logout)) { return; }
                post('disconnect').then(function (r) {
                    if (!r.ok) { self.globalError = r.message; return; }
                    self.state = r.data;
                    self.test = null;
                    self.sites = [];
                    self.sections = {};
                    self.tabLoaded = {};
                    tabPromises = {};
                    self.openWizard(1);
                });
            },

            copyEmail: function () {
                var self = this;
                var email = self.state.account ? self.state.account.client_email : '';
                var done = function () { self.copied = true; setTimeout(function () { self.copied = false; }, 2000); };
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(email).then(done, function () {});
                    return;
                }
                var ta = document.createElement('textarea');
                ta.value = email;
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); done(); } catch (e) { /* el email sigue visible para copiarlo a mano */ }
                document.body.removeChild(ta);
            },

            // Nombre corto de la propiedad para la barra superior (sin sc-domain: ni protocolo).
            propertyLabel: function () {
                var site = this.state.property ? String(this.state.property.site_url || '') : '';
                return site.replace(/^sc-domain:/, '').replace(/^https?:\/\//, '').replace(/\/$/, '');
            },
            permissionLabel: function (p) {
                var map = { siteOwner: S.perm_owner, siteFullUser: S.perm_full, siteRestrictedUser: S.perm_restricted };
                return map[p] || p || '';
            },
            verdictLabel: function (v) {
                var map = { PASS: S.verdict_pass, FAIL: S.verdict_fail, NEUTRAL: S.verdict_neutral, PARTIAL: S.verdict_partial };
                return map[v] || v || '';
            },

            // ── Formato ─────────────────────────────────────────
            num: function (n) { return new Intl.NumberFormat(undefined).format(Number(n || 0)); },
            pct: function (x) { return new Intl.NumberFormat(undefined, { style: 'percent', maximumFractionDigits: 2 }).format(Number(x || 0)); },
            pos: function (x) { return new Intl.NumberFormat(undefined, { minimumFractionDigits: 1, maximumFractionDigits: 1 }).format(Number(x || 0)); },
            signed: function (text, value) { return (value > 0 ? '+' : (value < 0 ? '−' : '')) + text; },
            plural: function (n, key) {
                n = Number(n || 0);
                return this.num(n) + ' ' + (n === 1 ? S[key + '_one'] : S[key + '_other']);
            },
            date: function (iso) { var d = new Date(iso); return isNaN(d.getTime()) ? String(iso || '') : d.toLocaleString(); },
            // Fechas de la base de datos ("Y-m-d H:i:s" en UTC).
            dbDate: function (value) {
                if (!value) { return '—'; }
                var d = new Date(String(value).replace(' ', 'T') + 'Z');
                return isNaN(d.getTime()) ? String(value) : d.toLocaleString();
            },
            // Solo el día y el mes de una fecha de la base de datos ("16 sep").
            shortDbDate: function (value) {
                if (!value) { return '—'; }
                var d = new Date(String(value).replace(' ', 'T') + 'Z');
                return isNaN(d.getTime()) ? String(value) : d.toLocaleDateString(undefined, { day: 'numeric', month: 'short' });
            },
            shortUrl: function (url) {
                url = String(url || '');
                try { url = decodeURI(url); } catch (e) { /* se muestra tal cual */ }
                var home = String(this.state.home_url || '').replace(/\/$/, '');
                if (home && url.indexOf(home) === 0) { return url.slice(home.length) || '/'; }
                return url.replace(/^https?:\/\//, '');
            },

            // ── Rendimiento ─────────────────────────────────────
            rangeLabel: function () {
                var d = this.sec('summary').data;
                if (!d || !d.ranges) { return ''; }
                return fmt(S.range, [d.ranges.current.start, d.ranges.current.end, d.ranges.previous.start, d.ranges.previous.end]);
            },
            kpis: function () {
                var d = this.sec('summary').data;
                if (!d || !d.metrics) { return []; }
                var cur = d.metrics.current, ch = d.metrics.change, self = this;
                var pctChange = function (v) {
                    if (v === null || v === undefined) { return { text: S.no_previous, trend: 'flat' }; }
                    return { text: self.signed(self.num(Math.abs(v)) + ' %', v), trend: v > 0 ? 'good' : (v < 0 ? 'bad' : 'flat') };
                };
                var ctr = ch.ctr === null || ch.ctr === undefined
                    ? { text: S.no_previous, trend: 'flat' }
                    : { text: self.signed(self.num(Math.abs(ch.ctr)) + ' ' + S.points, ch.ctr), trend: ch.ctr > 0 ? 'good' : (ch.ctr < 0 ? 'bad' : 'flat') };
                var position = { text: S.no_previous, trend: 'flat' };
                if (ch.position !== null && ch.position !== undefined) {
                    var label = ch.position > 0 ? S.position_worse : (ch.position < 0 ? S.position_better : S.position_same);
                    position = { text: self.signed(self.pos(Math.abs(ch.position)) + ' ' + label, ch.position), trend: ch.position < 0 ? 'good' : (ch.position > 0 ? 'bad' : 'flat') };
                }
                var clicks = pctChange(ch.clicks), impressions = pctChange(ch.impressions);
                return [
                    { id: 'clicks', label: S.clicks, value: self.num(cur.clicks), change: clicks.text, trend: clicks.trend, help: S.help_clicks, color: 'var(--accent-blue)' },
                    { id: 'impressions', label: S.impressions, value: self.num(cur.impressions), change: impressions.text, trend: impressions.trend, help: S.help_impressions, color: 'var(--accent-cyan)' },
                    { id: 'ctr', label: S.ctr, value: self.pct(cur.ctr), change: ctr.text, trend: ctr.trend, help: S.help_ctr, color: 'var(--accent-bright)' },
                    { id: 'position', label: S.position, value: cur.impressions > 0 ? self.pos(cur.position) : '—', change: position.text, trend: position.trend, help: S.help_position, color: 'var(--green)' }
                ];
            },
            dropGroups: function () {
                var d = this.sec('drops').data;
                if (!d || this.isEmpty('drops')) { return []; }
                var g = d.gains || { pages: [], queries: [] };
                return [
                    { id: 'pages', label: S.pages, keyLabel: S.page, gains: g.pages || [], drops: d.pages || [] },
                    { id: 'queries', label: S.queries, keyLabel: S.query, gains: g.queries || [], drops: d.queries || [] }
                ];
            },
            topGroups: function () {
                var d = this.sec('top').data;
                if (!d || this.isEmpty('top')) { return []; }
                return [
                    { id: 'pages', label: S.top_pages, keyLabel: S.page, rows: d.pages || [] },
                    { id: 'queries', label: S.top_queries, keyLabel: S.query, rows: d.queries || [] }
                ];
            },
            deltaBadge: function (trend, row) {
                if (row && (row.clicks_previous === null || row.clicks_previous === undefined)) { return 'bgsc-b-b'; }
                return trend === 'good' ? 'bgsc-b-g' : (trend === 'bad' ? 'bgsc-b-r' : 'bgsc-b-n');
            },
            // Ancho de la barra de una fila frente a la mayor de su lista.
            barWidth: function (value, rows, key) {
                var max = Math.max.apply(null, rows.map(function (r) { return Number(r[key] || 0); }));
                return (max > 0 ? Math.max(3, Math.round(Number(value || 0) / max * 100)) : 0) + '%';
            },
            // Variación de clics frente al periodo anterior (null = la fila no existía antes).
            clicksDelta: function (row) {
                if (row.clicks_previous === null || row.clicks_previous === undefined) { return { text: S.new_entry, trend: 'good' }; }
                var diff = row.clicks - row.clicks_previous;
                return { text: this.signed(this.num(Math.abs(diff)), diff), trend: diff > 0 ? 'good' : (diff < 0 ? 'bad' : 'flat') };
            },

            // ── Gráfica (SVG propio: dos series, cada una con su escala, como en Search Console) ──
            // Días de la gráfica según el periodo elegido (28 o 90).
            chartDays: function () {
                var days = (this.sec('trend').data || {}).days || [];
                return days.slice(-this.chartRange);
            },
            chart: function () {
                var days = this.chartDays();
                var W = 1000, H = 200;
                var out = { clicks: '', impressions: '', maxClicks: 0, maxImpressions: 0, labels: [], days: days };
                if (days.length < 2) { return out; }
                out.maxClicks = Math.max.apply(null, days.map(function (x) { return x.clicks; }));
                out.maxImpressions = Math.max.apply(null, days.map(function (x) { return x.impressions; }));
                var step = W / (days.length - 1);
                var line = function (key, max) {
                    return days.map(function (x, i) {
                        var y = max > 0 ? H - (x[key] / max) * (H - 10) : H;
                        return (i ? 'L' : 'M') + (i * step).toFixed(1) + ' ' + y.toFixed(1);
                    }).join(' ');
                };
                out.clicks = line('clicks', out.maxClicks);
                out.impressions = line('impressions', out.maxImpressions);
                var self = this;
                [0, Math.floor((days.length - 1) / 2), days.length - 1].forEach(function (i, n) {
                    out.labels.push({ id: n, left: (i / (days.length - 1) * 100) + '%', text: self.shortDate(days[i].date), align: ['start', 'middle', 'end'][n] });
                });
                return out;
            },
            chartMove: function (event) {
                var days = this.chartDays();
                if (days.length < 2) { return; }
                var rect = event.currentTarget.getBoundingClientRect();
                var ratio = Math.min(1, Math.max(0, (event.clientX - rect.left) / rect.width));
                var i = Math.round(ratio * (days.length - 1));
                this.chartHover = { x: i * 1000 / (days.length - 1), left: (i / (days.length - 1) * 100) + '%', day: days[i] };
            },
            chartTooltip: function () {
                var h = this.chartHover;
                if (!h) { return ''; }
                return this.shortDate(h.day.date) + ' · ' + this.plural(h.day.clicks, 'click') + ' · ' + this.plural(h.day.impressions, 'impression');
            },
            chartSummary: function () {
                var days = this.chartDays();
                if (!days.length) { return ''; }
                var clicks = 0, impressions = 0;
                days.forEach(function (x) { clicks += x.clicks; impressions += x.impressions; });
                return fmt(S.chart_summary, [this.num(days.length), this.plural(clicks, 'click'), this.plural(impressions, 'impression')]);
            },
            shortDate: function (iso) {
                var d = new Date(String(iso) + 'T00:00:00Z');
                return isNaN(d.getTime()) ? String(iso || '') : d.toLocaleDateString(undefined, { day: 'numeric', month: 'short', timeZone: 'UTC' });
            },
            noperfLabel: function () {
                var d = this.sec('noperf').data;
                if (!d) { return ''; }
                var text = fmt(S.noperf_count, [this.num(d.total), this.num(d.checked)]);
                return d.total > (d.items || []).length ? text + ' ' + fmt(S.showing_first, [d.items.length]) : text;
            },
            // ── Resumen ─────────────────────────────────────────
            sparkPath: function (id) {
                var days = ((this.sec('trend').data || {}).days || []).slice(-28);
                var points = [];
                days.forEach(function (d, i) { if (d[id] !== null && d[id] !== undefined) { points.push({ i: i, v: Number(d[id]) }); } });
                if (points.length < 2) { return ''; }
                var vals = points.map(function (p) { return p.v; });
                var min = Math.min.apply(null, vals), max = Math.max.apply(null, vals);
                var span = max - min || 1, last = days.length - 1;
                return points.map(function (p, n) {
                    var y = (p.v - min) / span;
                    if (id === 'position') { y = 1 - y; } // posición: más bajo es mejor, se dibuja más alto
                    return (n ? 'L' : 'M') + (p.i / last * 100).toFixed(1) + ' ' + (28 - y * 26).toFixed(1);
                }).join(' ');
            },
            chartMarkers: function () {
                var d = this.sec('trend').data;
                var days = this.chartDays();
                if (days.length < 2 || !d.events) { return []; }
                var index = {}, marks = {};
                days.forEach(function (x, i) { index[x.date] = i; });
                d.events.forEach(function (ev) {
                    if (index[ev.date] === undefined) { return; }
                    var m = marks[ev.date] || (marks[ev.date] = { date: ev.date, left: (index[ev.date] / (days.length - 1) * 100) + '%', post: false, lines: [] });
                    if (ev.type === 'post') { m.post = true; }
                    m.lines.push((ev.type === 'post' ? S.ev_post : S.ev_redirect) + ': ' + ev.label);
                });
                var self = this;
                return Object.keys(marks).sort().map(function (k) {
                    var m = marks[k];
                    m.title = self.shortDate(m.date) + ' · ' + m.lines.join(' · ');
                    return m;
                });
            },
            blockedFromInspection: function () {
                return this.items('inspection').filter(function (r) {
                    return (r.issues || []).some(function (c) { return BLOCKED_CODES.indexOf(c) !== -1; });
                });
            },
            signals: function () {
                var self = this, out = [];
                var sum = this.sec('summary').data;
                if (sum && sum.metrics) {
                    var ch = sum.metrics.change.clicks;
                    if (ch === null || ch === undefined) {
                        out.push({ id: 'traffic', level: '', title: S.sig_traffic_none, text: S.sig_traffic_none_text });
                    } else {
                        var level = ch > 5 ? 'good' : (ch < -5 ? 'critical' : '');
                        var title = ch > 5 ? S.sig_traffic_up : (ch < -5 ? S.sig_traffic_down : S.sig_traffic_flat);
                        out.push({ id: 'traffic', level: level, title: title, text: fmt(S.sig_traffic_text, [self.signed(self.num(Math.abs(ch)) + ' %', ch)]), action: S.sig_traffic_action, go: function () { self.goTo('overview', 'bgsc-movers'); } });
                    }
                }
                var broken = this.sec('broken').data;
                if (broken) {
                    var n = (broken.items || []).length;
                    out.push(n > 0
                        ? { id: 'broken', level: 'critical', title: fmt(S.sig_broken_some, [self.num(n)]), text: S.sig_broken_some_text, action: S.sig_broken_action, go: function () { self.goTo('broken'); } }
                        : { id: 'broken', level: 'good', title: S.sig_broken_none, text: S.sig_broken_none_text });
                }
                var insp = this.sec('inspection').data;
                if (insp && insp.status) {
                    var st = insp.status;
                    if (!st.inspected) {
                        out.push({ id: 'index', level: 'warning', title: S.sig_index_none, text: S.sig_index_none_text, action: S.sig_index_none_action, go: function () { self.goTo('indexing', 'bgsc-inspection'); } });
                    } else if (st.with_issues > 0) {
                        out.push({ id: 'index', level: 'warning', title: fmt(S.sig_index_issues, [self.num(st.with_issues)]), text: fmt(S.sig_index_issues_text, [self.num(st.with_issues), self.num(st.inspected)]), action: S.sig_index_issues_action, go: function () { self.goTo('indexing', 'bgsc-inspection'); } });
                    } else {
                        out.push({ id: 'index', level: 'good', title: S.sig_index_ok, text: fmt(S.sig_index_ok_text, [self.num(st.inspected)]) });
                    }
                }
                return out;
            },
            errorBoxes: function () {
                var broken = this.sec('broken').data, insp = this.sec('inspection').data, red = this.sec('redirects').data;
                var boxes = [];
                if (broken) {
                    var n = (broken.items || []).length, noise = (broken.noise || {}).total || 0;
                    boxes.push({ id: 'real', label: S.box_real, value: this.num(n), level: n ? 'critical' : 'good', note: n ? S.note_redirect : S.note_none });
                    boxes.push({ id: 'noise', label: S.box_noise, value: this.num(noise), level: '', note: S.note_hidden });
                }
                if (insp && insp.status) {
                    var blocked = this.blockedFromInspection().length;
                    boxes.push(insp.status.inspected
                        ? { id: 'blocked', label: S.box_blocked, value: this.num(blocked), level: blocked ? 'warning' : 'good', note: blocked ? S.note_server : S.note_none }
                        : { id: 'blocked', label: S.box_blocked, value: '—', level: '', note: S.note_not_inspected });
                }
                if (red) {
                    var active = (red.items || []).filter(function (r) { return r.status === 'active'; });
                    var uses = active.reduce(function (t, r) { return t + Number(r.hits || 0); }, 0);
                    boxes.push({ id: 'redirects', label: S.box_redirects, value: this.num(active.length), level: '', note: fmt(S.note_uses, [this.num(uses)]) });
                }
                return boxes;
            },
            goTo: function (tab, id) {
                var self = this;
                var loaded = self.setTab(tab);
                if (!id) { return; }
                // El registro y el alta de redirecciones están plegados: se abren antes de desplazarse.
                if (id === 'bgsc-log') { self.showLog = true; }
                if (id === 'bgsc-new-redirect-source') { self.showNewRedirect = true; }
                // Se espera a que la pestaña cargue y a un fotograma para que el panel ya sea visible.
                // Desplazamiento instantáneo: el suave se cancela al enfocar un campo.
                loaded.then(function () {
                    self.$nextTick(function () {
                        window.requestAnimationFrame(function () {
                            var el = document.getElementById(id);
                            if (!el) { return; }
                            el.scrollIntoView({ block: 'start' });
                            if (el.tagName === 'INPUT') { el.focus({ preventScroll: true }); }
                        });
                    });
                });
            },

            // ── Informe de IA ───────────────────────────────────
            reportLast: function () {
                var d = this.sec('report').data;
                return (d && d.last) || null;
            },
            reportFindings: function () {
                var last = this.reportLast();
                return last ? last.report.findings : [];
            },
            reportMeta: function () {
                var last = this.reportLast();
                if (!last) { return ''; }
                var when = new Date(last.generated_at * 1000).toLocaleString();
                var range = last.range || {};
                return fmt(S.report_meta, [when, last.provider || '', range.start || '—', range.end || '—']);
            },
            openReport: function (generate) {
                this.setTab('report');
                if (generate) { this.generateReport(); }
            },
            generateReport: function () {
                var self = this;
                self.busy.report = true;
                self.reportError = '';
                post('ai_report').then(function (r) {
                    self.busy.report = false;
                    if (!r.ok) { self.reportError = r.message; return; }
                    var d = Object.assign({ available: true }, self.sec('report').data || {}, { last: r.data.last });
                    self.setSection('report', { status: 'ready', data: d });
                });
            },
            confidenceLabel: function (c) { return S['conf_' + c] || S.conf_low; },
            confidenceClass: function (c) { return c === 'high' ? 'badge-green' : (c === 'medium' ? 'badge-orange' : 'badge-blue'); },
            findingActionLabel: function (f) {
                var a = f.action || {};
                if (a.type === 'redirect') { return fmt(S.action_redirect, [a.source, a.label]); }
                if (a.type === 'edit_post') { return fmt(S.action_edit, [a.label]); }
                if (a.type === 'open_tab') { return fmt(S.action_tab, [S['tab_' + a.tab] || a.tab]); }
                return '';
            },
            runFindingRedirect: function (f) {
                var self = this;
                self.createRedirect(f.action.source, f.action.target, 'report', function () {
                    if (self.sec('broken').data) { self.loadSection('broken'); }
                });
            },

            // ── Sitemaps ────────────────────────────────────────
            submitSitemap: function () {
                var self = this;
                self.busy.sitemap = true;
                self.sitemapMsg = { text: '', ok: true };
                post('submit_sitemap', { feed: self.feedUrl }).then(function (r) {
                    self.busy.sitemap = false;
                    if (!r.ok) { self.sitemapMsg = { text: r.message, ok: false }; return; }
                    self.setSection('sitemaps', { status: 'ready', data: r.data });
                    self.sitemapMsg = { text: S.sitemap_sent, ok: true };
                });
            },

            // ── Inspección ──────────────────────────────────────
            inspectStatus: function () {
                var d = this.sec('inspection').data;
                return (d && d.status) || { pending: 0, total: 0, inspected: 0, with_issues: 0, quota_used: 0, quota_limit: 0 };
            },
            inspectionLabel: function () {
                var st = this.inspectStatus();
                var text = fmt(S.inspect_status, [this.num(st.inspected), this.num(st.with_issues), this.num(st.quota_used), this.num(st.quota_limit)]);
                return st.pending > 0 ? text + ' ' + fmt(S.inspect_queue, [this.num(st.total - st.pending), this.num(st.total)]) : text;
            },
            inspectionPct: function () {
                var st = this.inspectStatus();
                return st.total ? Math.round((st.total - st.pending) / st.total * 100) : 0;
            },
            inspectionRows: function () {
                var rows = this.items('inspection');
                if (!this.inspect.onlyIssues) { return rows; }
                return rows.filter(function (r) { return r.error || (r.issues && r.issues.length); });
            },
            setInspectStatus: function (status) {
                var d = Object.assign({ items: [] }, this.sec('inspection').data || {});
                d.status = status;
                this.setSection('inspection', { status: 'ready', data: d });
            },
            startInspection: function (includeFresh) {
                var self = this;
                self.busy.inspect = true;
                self.inspect.error = '';
                self.inspect.info = '';
                post('inspect_start', { include_fresh: includeFresh ? '1' : '0' }).then(function (r) {
                    self.busy.inspect = false;
                    if (!r.ok) { self.inspect.error = r.message; return; }
                    self.setInspectStatus(r.data);
                    if (r.data.pending > 0) { self.runInspection(); } else { self.inspect.info = S.inspect_nothing; }
                });
            },
            runInspection: function () {
                var self = this;
                self.inspect.running = true;
                self.inspect.error = '';
                self.inspect.info = '';
                var batches = 0;
                var next = function () {
                    if (!self.inspect.running || self.inspectStatus().pending === 0) {
                        self.inspect.running = false;
                        return self.loadSection('inspection');
                    }
                    return post('inspect_batch').then(function (r) {
                        if (!r.ok) { self.inspect.error = r.message; self.inspect.running = false; return self.loadSection('inspection'); }
                        self.setInspectStatus(r.data);
                        if (r.data.stopped) { self.inspect.error = r.data.stopped; self.inspect.running = false; return self.loadSection('inspection'); }
                        batches++;
                        if (batches % 10 === 0) { self.loadSection('inspection'); }
                        return next();
                    });
                };
                return next();
            },
            cancelInspection: function () {
                var self = this;
                post('inspect_cancel').then(function (r) {
                    if (r.ok) { self.setInspectStatus(r.data); }
                });
            },

            // ── IndexNow ────────────────────────────────────────
            indexNowLast: function () {
                var d = this.sec('indexnow').data;
                return d && d.last ? d.last : null;
            },
            indexNowLastLabel: function () {
                var last = this.indexNowLast();
                if (!last) { return ''; }
                var when = new Date(last.time * 1000).toLocaleString();
                var code = last.code ? fmt(S.indexnow_code, [last.code]) : S.indexnow_no_code;
                return fmt(S.indexnow_last, [when, this.plural(last.count, 'url'), code]);
            },
            indexNowAction: function (action, data) {
                var self = this;
                self.busy.indexnow = true;
                self.indexNowError = '';
                return post(action, data).then(function (r) {
                    self.busy.indexnow = false;
                    if (!r.ok) { self.indexNowError = r.message; return; }
                    self.setSection('indexnow', { status: 'ready', data: r.data });
                });
            },
            toggleIndexNow: function (checked) { this.indexNowAction('indexnow_toggle', { enabled: checked ? '1' : '0' }); },
            sendIndexNow: function () { this.indexNowAction('indexnow_send', { url: this.indexNowUrl }); },

            // ── Redirecciones y 404 ─────────────────────────────
            conflicts: function () {
                var d = this.sec('redirects').data;
                return (d && d.conflicts) || this.state.conflicts || [];
            },
            gscMetric: function (row) {
                var d = this.sec('broken').data;
                if (!d || !d.gsc_loaded || row.clicks === null || row.clicks === undefined) { return '—'; }
                return this.num(row.clicks) + ' / ' + this.num(row.impressions);
            },
            reasonTexts: function (row) {
                var self = this, out = [];
                var host = function (url) { try { return new URL(url).host; } catch (e) { return url; } };
                (row.reasons || []).forEach(function (r) {
                    if (r === 'gsc_traffic') { out.push(fmt(S.reason_traffic, [self.num(row.clicks), self.num(row.impressions)])); }
                    if (r === 'inspection') { out.push(S.reason_inspection); }
                    if (r === 'soft_404') { out.push(S.reason_soft); }
                    if (r === 'internal_link') { out.push(fmt(S.reason_internal, [self.shortUrl(row.referer)])); }
                    if (r === 'external_link') { out.push(fmt(S.reason_external, [host(row.referer)])); }
                });
                if (!out.length) { out.push(S.reason_unknown); }
                return out;
            },
            brokenRows: function () {
                var rows = this.items('broken');
                return this.showAllBroken ? rows : rows.slice(0, BROKEN_VISIBLE);
            },
            brokenMetric: function (row) {
                return row.clicks > 0
                    ? fmt(S.broken_lost, [this.num(row.clicks)])
                    : fmt(S.broken_seen, [this.num(row.clicks), this.num(row.impressions)]);
            },
            showAllLabel: function () { return fmt(S.show_all, [this.num(this.items('broken').length)]); },
            activeRedirects: function () {
                return this.items('redirects').filter(function (r) { return r.status === 'active'; });
            },
            redirectUses: function () {
                return this.activeRedirects().reduce(function (t, r) { return t + Number(r.hits || 0); }, 0);
            },
            blockedNote: function () {
                var d = this.sec('blocked').data || {}, n = this.items('blocked').length;
                return n ? fmt(S.blocked_some, [this.num(n), this.num(d.inspected || 0)]) : fmt(S.blocked_none, [this.num(d.inspected || 0)]);
            },
            toggleLogList: function () {
                this.showLog = !this.showLog;
                if (this.showLog) { this.goTo('broken', 'bgsc-log'); }
            },
            redirectUsesLabel: function () { return fmt(S.redirect_uses, [this.num(this.redirectUses())]); },
            noise: function () {
                var d = this.sec('broken').data;
                return (d && d.noise) || { total: 0, groups: {}, spike: false, new_24h: 0, avg_prev: 0 };
            },
            noiseGroups: function () {
                var g = this.noise().groups || {};
                return ['login', 'panels', 'server', 'other'].map(function (id) { return { id: id, label: S['noise_' + id], count: g[id] || 0 }; });
            },
            noiseSpikeText: function () {
                var n = this.noise();
                return fmt(S.noise_spike, [this.num(n.new_24h), this.num(n.avg_prev)]);
            },
            reinspect: function (url) {
                var self = this;
                self.busy.inspect = true;
                self.inspect.error = '';
                post('inspect_start', { url: url }).then(function (r) {
                    self.busy.inspect = false;
                    if (!r.ok) { self.inspect.error = r.message; return; }
                    self.setInspectStatus(r.data);
                    return self.runInspection().then(function () { return self.loadSection('blocked'); });
                });
            },
            prefillTargets: function (rows) {
                var self = this;
                rows.forEach(function (row) {
                    if (!self.targets[row.path] && row.suggestion) { self.targets[row.path] = row.suggestion.url; }
                });
            },
            createRedirect: function (source, target, where, onDone) {
                var self = this;
                self.busy.redirect = true;
                self.redirectMsg = { text: '', ok: true, where: where, indexLink: '' };
                post('redirect_create', { source: source, target: target }).then(function (r) {
                    self.busy.redirect = false;
                    if (!r.ok) { self.redirectMsg = { text: r.message, ok: false, where: where, indexLink: '' }; return; }
                    self.setSection('redirects', { status: 'ready', data: r.data });
                    var created = (r.data.items || []).filter(function (i) { return String(i.id) === String(r.data.created); })[0] || {};
                    self.redirectMsg = {
                        text: fmt(S.redirect_created, [created.source_path || source, self.shortUrl(created.target_url || target)]),
                        ok: true,
                        where: where,
                        indexLink: created.index_link || ''
                    };
                    if (onDone) { onDone(); }
                });
            },
            approveRedirect: function (row) {
                var self = this;
                self.createRedirect(row.path, self.targets[row.path], 'broken', function () {
                    var d = self.sec('broken').data;
                    if (d) { self.setSection('broken', { data: Object.assign({}, d, { items: d.items.filter(function (i) { return i.path !== row.path; }) }) }); }
                    self.loadSection('log');
                });
            },
            createManualRedirect: function () {
                var self = this;
                self.createRedirect(self.manual.source, self.manual.target, 'redirects', function () {
                    self.manual = { source: '', target: '' };
                });
            },
            toggleRedirect: function (row) {
                var self = this;
                self.busy.redirect = true;
                post('redirect_toggle', { id: row.id, active: row.status === 'active' ? '0' : '1' }).then(function (r) {
                    self.busy.redirect = false;
                    if (!r.ok) { self.redirectMsg = { text: r.message, ok: false, where: 'redirects', indexLink: '' }; return; }
                    self.redirectMsg = { text: '', ok: true, where: '', indexLink: '' };
                    self.setSection('redirects', { status: 'ready', data: r.data });
                });
            },
            deleteRedirect: function (row) {
                var self = this;
                if (!window.confirm(S.confirm_delete)) { return; }
                self.busy.redirect = true;
                post('redirect_delete', { id: row.id }).then(function (r) {
                    self.busy.redirect = false;
                    if (!r.ok) { self.redirectMsg = { text: r.message, ok: false, where: 'redirects', indexLink: '' }; return; }
                    self.setSection('redirects', { status: 'ready', data: r.data });
                });
            },
            logEnabled: function () {
                var d = this.sec('log').data;
                return d ? !!d.enabled : !!this.state.log_enabled;
            },
            logAction: function (action, data) {
                var self = this;
                self.busy.log = true;
                post(action, data || {}).then(function (r) {
                    self.busy.log = false;
                    if (!r.ok) { self.setSection('log', { status: 'error', error: r.message }); return; }
                    self.setSection('log', { status: 'ready', data: r.data });
                });
            },
            toggleLog: function (checked) { this.logAction('log_toggle', { enabled: checked ? '1' : '0' }); },
            deleteLogRow: function (row) { this.logAction('log_delete', { id: row.id }); },
            clearLog: function () {
                if (window.confirm(S.confirm_clear)) { this.logAction('log_clear'); }
            }
        };
    }

    document.addEventListener('alpine:init', function () {
        window.Alpine.data('baloaGsc', component);
    });
})();
