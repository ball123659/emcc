// ใช้: node shot.mjs plan.json outDir — เปิด Chrome headless, ทำตามขั้นตอน, จับภาพ, รายงาน console error
import {spawn} from 'node:child_process';
import {readFileSync, writeFileSync, mkdirSync} from 'node:fs';
import {join} from 'node:path';

const [planFile, outDir] = process.argv.slice(2);
const plan = JSON.parse(readFileSync(planFile, 'utf8'));
mkdirSync(outDir, {recursive: true});
const CH = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const port = 9300 + Math.floor(Math.random() * 500);
const prof = join(process.cwd(), '.chrome-prof-' + port);
const chrome = spawn(CH, ['--headless=new', '--disable-gpu', '--hide-scrollbars', '--no-first-run', '--remote-debugging-port=' + port, '--user-data-dir=' + prof, 'about:blank'], {stdio: 'ignore'});
const sleep = ms => new Promise(r => setTimeout(r, ms));
let target;
for (let i = 0; i < 50; i++) { try { const l = await (await fetch(`http://127.0.0.1:${port}/json/list`)).json(); if (l.length) { target = await (await fetch(`http://127.0.0.1:${port}/json/new?about:blank`, {method: 'PUT'})).json(); break; } } catch {} await sleep(200); }
const ws = new WebSocket(target.webSocketDebuggerUrl);
await new Promise(r => ws.addEventListener('open', r));
let id = 0; const pending = new Map(); const errors = [];
ws.addEventListener('message', e => {
  const m = JSON.parse(e.data);
  if (m.id && pending.has(m.id)) { pending.get(m.id)(m); pending.delete(m.id); }
  if (m.method === 'Runtime.exceptionThrown') errors.push(m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text);
  if (m.method === 'Log.entryAdded' && m.params.entry.level === 'error' && !/tile\.openstreetmap/.test(m.params.entry.url || '')) errors.push(m.params.entry.text + ' ' + (m.params.entry.url || ''));
  if (m.method === 'Runtime.consoleAPICalled' && m.params.type === 'error') errors.push(m.params.args.map(a => a.value || a.description).join(' '));
});
const send = (method, params = {}) => new Promise(r => { const i = ++id; pending.set(i, r); ws.send(JSON.stringify({id: i, method, params})); });
const ev = async expr => { const r = await send('Runtime.evaluate', {expression: expr, awaitPromise: true, returnByValue: true}); if (r.result?.exceptionDetails) throw Error(expr + ' -> ' + JSON.stringify(r.result.exceptionDetails.exception?.description)); return r.result?.result?.value; };
await send('Runtime.enable'); await send('Log.enable'); await send('Page.enable');

async function clickAt(x, y) {
  await send('Input.dispatchMouseEvent', {type: 'mouseMoved', x, y});
  await send('Input.dispatchMouseEvent', {type: 'mousePressed', x, y, button: 'left', clickCount: 1});
  await send('Input.dispatchMouseEvent', {type: 'mouseReleased', x, y, button: 'left', clickCount: 1});
}
async function rectOf(expr) { return ev(`(() => { const n = ${expr}; if (!n) return null; const r = n.getBoundingClientRect(); return {x: r.x + r.width / 2, y: r.y + r.height / 2}; })()`); }

const report = [];
for (const s of plan.shots) {
  errors.length = 0;
  await send('Emulation.setDeviceMetricsOverride', {width: s.w, height: s.h, deviceScaleFactor: 1, mobile: !!s.mobile});
  if (s.mobile) await send('Emulation.setTouchEmulationEnabled', {enabled: false});
  await send('Page.navigate', {url: s.url});
  for (let i = 0; i < 60; i++) { await sleep(250); if (await ev('!!(window.EMCCProto ? EMCCProto.initialized : document.querySelector(".leaflet-marker-icon"))').catch(() => false)) break; }
  await sleep(1200);
  for (const st of s.steps || []) {
    if (st.eval) await ev(st.eval);
    if (st.click) { const p = await rectOf(`document.querySelector(${JSON.stringify(st.click)})`); if (!p) throw Error('not found ' + st.click); await clickAt(p.x, p.y); }
    if (st.marker) {
      if (st.marker.startsWith("@")) st.marker = await ev(`EMCCProto.state.stations.find(s => s.status === ${JSON.stringify(st.marker.slice(1))} && s.lat !== null).id`);
      await ev(`new Promise(r => { const m = EMCCProto.markers.get(${JSON.stringify(st.marker)}); if (EMCCProto.group.getVisibleParent(m) === m && m.getElement()) return r(); EMCCProto.group.zoomToShowLayer(m, () => setTimeout(r, 400)); })`);
      await sleep(500);
      const p = await rectOf(`EMCCProto.markers.get(${JSON.stringify(st.marker)}).getElement()`);
      if (!p) throw Error('marker not visible ' + st.marker);
      await clickAt(p.x, p.y);
    }
    if (st.hover) { const p = await rectOf(`document.querySelector(${JSON.stringify(st.hover)})`); if (p) await send('Input.dispatchMouseEvent', {type: 'mouseMoved', x: p.x, y: p.y}); }
    await sleep(st.wait || 500);
  }
  for (let i = 0; i < 20; i++) { if (await ev('[...document.querySelectorAll(".leaflet-tile")].every(t => t.complete)')) break; await sleep(250); }
  await sleep(s.settle || 700);
  const checks = await ev(`({overflowX: document.documentElement.scrollWidth > innerWidth || document.body.scrollWidth > innerWidth, mapW: (document.querySelector('.leaflet-container')||{}).clientWidth, mapH: (document.querySelector('.leaflet-container')||{}).clientHeight, sel: window.EMCCProto ? EMCCProto.state.activeId : null})`);
  const shot = await send('Page.captureScreenshot', {format: 'png'});
  writeFileSync(join(outDir, s.name + '.png'), Buffer.from(shot.result.data, 'base64'));
  report.push({name: s.name, size: s.w + 'x' + s.h, ...checks, errors: [...errors]});
}
console.log(JSON.stringify(report, null, 1));
ws.close(); chrome.kill(); process.exit(0);
