(function() {
    if (typeof baloaStructureAuditorSeoTelemetry === 'undefined') return;

    const buffer = {};
    let sent = false;

    function recordMetric(name, value) {
        if (typeof value === 'number' && isFinite(value) && value >= 0) {
            buffer[name] = value;
        }
    }

    function flushMetrics() {
        if (sent) return;
        const metrics = Object.keys(buffer).map(function(name) {
            return { name: name, value: buffer[name] };
        });
        if (metrics.length === 0) return;
        sent = true;

        const payload = JSON.stringify({
            url: baloaStructureAuditorSeoTelemetry.url,
            metrics: metrics
        });

        if (navigator.sendBeacon) {
            const blob = new Blob([payload], { type: 'application/json' });
            navigator.sendBeacon(baloaStructureAuditorSeoTelemetry.endpoint, blob);
        } else {
            fetch(baloaStructureAuditorSeoTelemetry.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': baloaStructureAuditorSeoTelemetry.nonce
                },
                body: payload,
                keepalive: true
            });
        }
    }

    try {
        // Collect TTFB from navigation performance entries
        performance.getEntriesByType('navigation').forEach(entry => {
            if (entry.responseStart > 0) recordMetric('TTFB', entry.responseStart);
        });

        // Collect FCP
        performance.getEntriesByType('paint').forEach(entry => {
            if (entry.name === 'first-contentful-paint') {
                recordMetric('FCP', entry.startTime);
            }
        });

        // Collect LCP
        const lcpObserver = new PerformanceObserver((entryList) => {
            const entries = entryList.getEntries();
            const lastEntry = entries[entries.length - 1];
            if (lastEntry) recordMetric('LCP', lastEntry.startTime);
        });
        lcpObserver.observe({ type: 'largest-contentful-paint', buffered: true });

        // Collect CLS
        let clsValue = 0;
        const clsObserver = new PerformanceObserver((entryList) => {
            for (const entry of entryList.getEntries()) {
                if (!entry.hadRecentInput) {
                    clsValue += entry.value;
                    recordMetric('CLS', clsValue);
                }
            }
        });
        clsObserver.observe({ type: 'layout-shift', buffered: true });

        // Collect FID
        const fidObserver = new PerformanceObserver((entryList) => {
            const entries = entryList.getEntries();
            if (entries.length > 0) {
                recordMetric('FID', entries[0].processingStart - entries[0].startTime);
            }
        });
        fidObserver.observe({ type: 'first-input', buffered: true });

        // Collect INP (Interaction to Next Paint)
        let inpValue = 0;
        const inpObserver = new PerformanceObserver((entryList) => {
            for (const entry of entryList.getEntries()) {
                if (entry.duration > inpValue) {
                    inpValue = entry.duration;
                    recordMetric('INP', inpValue);
                }
            }
        });
        inpObserver.observe({ type: 'event', buffered: true, durationThreshold: 16 });

        // Dispatch a single batched payload when leaving the page
        window.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') {
                flushMetrics();
            }
        });
        window.addEventListener('pagehide', flushMetrics);
    } catch (e) {
        console.warn('BALOA RUM Telemetry not fully supported in this browser:', e);
    }
})();
