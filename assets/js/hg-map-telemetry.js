(function (window, document) {
  'use strict';
  // Count Leaflet events; browser cache hits are included. Never send URLs or coordinates.
  var fields = ['opens', 'started', 'loaded', 'failed', 'aborted'];
  function attach(layer, provider, surface) {
    if (!layer || !window.fetch || !window.URLSearchParams ||
        ['osm', 'esri'].indexOf(provider) === -1 ||
        ['public', 'admin'].indexOf(surface) === -1) return layer;
    var counts = { opens: 1, started: 0, loaded: 0, failed: 0, aborted: 0 };
    var timer = null;
    function flush() {
      if (timer !== null) { window.clearTimeout(timer); timer = null; }
      if (!fields.some(function (field) { return counts[field] > 0; })) return;
      var body = new window.URLSearchParams();
      body.set('provider', provider);
      body.set('surface', surface);
      fields.forEach(function (field) {
        body.set(field, String(Math.min(10000, counts[field])));
        counts[field] = 0;
      });
      // Best effort, no retries, no cookies, no extra requests to the tile provider.
      try {
        window.fetch('/maps/api?ajax=tile_telemetry', {
          method: 'POST', mode: 'same-origin', credentials: 'omit',
          headers: { 'X-HG-Map-Telemetry': '1' }, body: body, keepalive: true
        }).catch(function () {});
      } catch (ignored) {}
    }
    function schedule() {
      if (timer === null) timer = window.setTimeout(flush, 30000);
    }
    var events = { tileloadstart: 'started', tileload: 'loaded', tileerror: 'failed', tileabort: 'aborted' };
    Object.keys(events).forEach(function (event) {
      layer.on(event, function () {
        counts[events[event]]++;
        schedule();
      });
    });
    document.addEventListener('visibilitychange', function () {
      if (document.visibilityState === 'hidden') flush();
    });
    window.addEventListener('pagehide', flush);
    schedule();
    return layer;
  }
  window.HGMapTelemetry = { attach: attach };
})(window, document);
