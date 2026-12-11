const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const calls = [], handlers = {}, page = {}, doc = {};
const window = { URLSearchParams, fetch: (url, opts) => { calls.push([url,opts]); return Promise.resolve(); },
  setTimeout: () => 1, clearTimeout: () => {}, addEventListener: (e,fn) => {page[e]=fn;} };
const document = {addEventListener:(e,fn)=>{doc[e]=fn;}};
vm.runInNewContext(fs.readFileSync('assets/js/hg-map-telemetry.js','utf8'),{window,document});
const layer={on:(e,fn)=>{handlers[e]=fn;}};
assert.equal(window.HGMapTelemetry.attach(layer,'osm','public'),layer);
handlers.tileloadstart({coords:{x:123,y:456}});handlers.tileload({tile:{src:'private'}});
handlers.tileloadstart();handlers.tileerror();page.pagehide();
assert.equal(calls.length,1);
assert.equal(calls[0][0],'/maps/api?ajax=tile_telemetry');
assert.equal(calls[0][1].credentials,'omit');
assert.deepEqual(Object.fromEntries(calls[0][1].body),{provider:'osm',surface:'public',opens:'1',started:'2',loaded:'1',failed:'1',aborted:'0'});
page.pagehide();assert.equal(calls.length,1);
console.log('Map telemetry client regression passed');
