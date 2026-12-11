/* Anonymous, best-effort counters of OSM tile lifecycle events. No tile URLs,
 * coordinates, identifiers, cookies, persistent storage or extra tile requests. */
(function (window, document) {
  'use strict';
  var fields = ['opens', 'started', 'loaded', 'errors', 'aborted'];
  function empty() { return { opens: 0, started: 0, loaded: 0, errors: 0, aborted: 0 }; }
  var pending = { public: empty(), admin: empty() };
  var active = false;
  function flush() {
    Object.keys(pending).forEach(function (surface) {
      var batch = pending[surface];
      if (!fields.some(function (key) { return batch[key] > 0; })) return;
      pending[surface] = empty();
      var body = new URLSearchParams();
      body.set('surface', surface);
      fields.forEach(function (key) { body.set(key, String(batch[key])); });
      try {
        window.fetch('/maps/api?ajax=tile_telemetry', {
          method: 'POST', credentials: 'omit', keepalive: true,
          referrerPolicy: 'no-referrer', headers: { 'X-HG-Map-Telemetry': '1' },
          body: body
        }).catch(function () {}); // Never retry: avoid duplicates and extra traffic.
      } catch (ignored) {}
    });
  }
  function track(layer, url, surface) {
    if (url !== 'https://tile.openstreetmap.org/{z}/{x}/{y}.png' ||
        !Object.prototype.hasOwnProperty.call(pending, surface) ||
        !window.fetch || typeof URLSearchParams === 'undefined' ||
        window.navigator.globalPrivacyControl === true || window.navigator.doNotTrack === '1') return layer;
    function increment(key) {
      pending[surface][key]++;
      if (pending[surface][key] >= 1000) flush();
    }
    increment('opens');
    layer.on('tileloadstart', function () { increment('started'); });
    layer.on('tileload', function () { increment('loaded'); });
    layer.on('tileerror', function () { increment('errors'); });
    layer.on('tileabort', function () { increment('aborted'); });
    if (!active) {
      active = true;
      window.setInterval(flush, 30000);
      window.addEventListener('pagehide', flush);
      document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'hidden') flush();
      });
    }
    return layer;
  }
  window.HGMapTelemetry = { track: track };
})(window, document);
