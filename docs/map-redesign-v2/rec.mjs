// บันทึกวิดีโอจาก Chrome จริง: node rec.mjs plan.json outDir
// plan = {clips: [{name, url, w, h, steps: [{eval|click|wait|log}]}]} → outDir/<name>.mp4 + .gif และรายงานผลตรวจ
import {spawn, execFileSync} from 'node:child_process';
import {readFileSync, writeFileSync, mkdirSync, rmSync} from 'node:fs';
import {join, resolve} from 'node:path';

const [planFile, outArg] = process.argv.slice(2);
const outDir = resolve(outArg);
const plan = JSON.parse(readFileSync(planFile, 'utf8'));
mkdirSync(outDir, {recursive: true});
const CH = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const FF = process.env.FFMPEG || 'ffmpeg';
const port = 9300 + Math.floor(Math.random() * 500);
const prof = join(outDir, '.chrome-prof-' + port);
const chrome = spawn(CH, ['--headless=new', '--hide-scrollbars', '--no-first-run', '--remote-debugging-port=' + port, '--user-data-dir=' + prof, 'about:blank'], {stdio: 'ignore'});
const sleep = ms => new Promise(r => setTimeout(r, ms));
let target;
for (let i = 0; i < 60; i++) { try { const l = await (await fetch(`http://127.0.0.1:${port}/json/list`)).json(); if (l.length) { target = await (await fetch(`http://127.0.0.1:${port}/json/new?about:blank`, {method: 'PUT'})).json(); break; } } catch {} await sleep(200); }
const ws = new WebSocket(target.webSocketDebuggerUrl);
await new Promise(r => ws.addEventListener('open', r));
let id = 0; const pending = new Map(); const errors = []; let frames = null;
ws.addEventListener('message', e => {
  const m = JSON.parse(e.data);
  if (m.id && pending.has(m.id)) { pending.get(m.id)(m); pending.delete(m.id); }
  if (m.method === 'Page.screencastFrame') {
    if (frames) frames.push({t: m.params.metadata.timestamp, data: m.params.data});
    ws.send(JSON.stringify({id: ++id, method: 'Page.screencastFrameAck', params: {sessionId: m.params.sessionId}}));
  }
  if (m.method === 'Runtime.exceptionThrown') errors.push(m.params.exceptionDetails.exception?.description || m.params.exceptionDetails.text);
  if (m.method === 'Runtime.consoleAPICalled' && m.params.type === 'error') errors.push(m.params.args.map(a => a.value || a.description).join(' '));
});
const send = (method, params = {}) => new Promise(r => { const i = ++id; pending.set(i, r); ws.send(JSON.stringify({id: i, method, params})); });
const ev = async expr => { const r = await send('Runtime.evaluate', {expression: expr, awaitPromise: true, returnByValue: true}); if (r.result?.exceptionDetails) throw Error(expr + ' -> ' + JSON.stringify(r.result.exceptionDetails.exception?.description)); return r.result?.result?.value; };
await send('Runtime.enable'); await send('Page.enable');
async function click(sel) {
  const p = await ev(`(() => { const n = document.querySelector(${JSON.stringify(sel)}); if (!n) return null; n.scrollIntoView({block: 'nearest'}); const r = n.getBoundingClientRect(); return {x: r.x + r.width / 2, y: r.y + r.height / 2}; })()`);
  if (!p) throw Error('not found ' + sel);
  for (const type of ['mouseMoved', 'mousePressed', 'mouseReleased']) await send('Input.dispatchMouseEvent', {type, x: p.x, y: p.y, button: 'left', clickCount: 1});
}

const report = [];
for (const c of plan.clips) {
  errors.length = 0;
  await send('Emulation.setDeviceMetricsOverride', {width: c.w, height: c.h, deviceScaleFactor: 1, mobile: false});
  await send('Page.navigate', {url: c.url});
  for (let i = 0; i < 80; i++) { await sleep(250); if (await ev('!!(window.EMCCSim && window.EMCCProto && EMCCProto.initialized)').catch(() => false)) break; }
  for (let i = 0; i < 30; i++) { if (await ev('[...document.querySelectorAll(".leaflet-tile")].every(t => t.complete)')) break; await sleep(250); }
  await sleep(800);
  for (const st of c.setup || []) { if (st.eval) await ev(st.eval); if (st.click) await click(st.click); await sleep(st.wait || 400); }
  await sleep(600);
  frames = [];
  await send('Page.startScreencast', {format: 'jpeg', quality: 88, everyNthFrame: 1});
  await sleep(700);
  const logs = [];
  for (const st of c.steps) {
    if (st.eval) await ev(st.eval);
    if (st.click) await click(st.click);
    await sleep(st.wait || 500);
    if (st.log) logs.push(await ev(st.log));
  }
  await send('Page.stopScreencast');
  await sleep(200);
  // เฟรมตามเวลาจริง → ffmpeg concat (ระยะเวลาแต่ละเฟรม = ห่างจากเฟรมถัดไป)
  const fdir = join(outDir, '.frames-' + c.name); rmSync(fdir, {recursive: true, force: true}); mkdirSync(fdir, {recursive: true});
  const lines = [];
  frames.forEach((f, i) => {
    const file = join(fdir, String(i).padStart(5, '0') + '.jpg');
    writeFileSync(file, Buffer.from(f.data, 'base64'));
    const dur = (i < frames.length - 1 ? Math.max(0.001, frames[i + 1].t - f.t) : 1.2) + (i === 0 ? 0.8 : 0); // ค้างเฟรมแรก 0.8 วิ ให้เห็นสภาพก่อนเปลี่ยน
    lines.push(`file '${file.replace(/\\/g, '/')}'`, `duration ${dur.toFixed(4)}`);
  });
  lines.push(`file '${join(fdir, String(frames.length - 1).padStart(5, '0') + '.jpg').replace(/\\/g, '/')}'`);
  writeFileSync(join(fdir, 'list.txt'), lines.join('\n'));
  const mp4 = join(outDir, c.name + '.mp4'), gif = join(outDir, c.name + '.gif');
  execFileSync(FF, ['-y', '-loglevel', 'error', '-f', 'concat', '-safe', '0', '-i', join(fdir, 'list.txt'), '-vf', 'fps=30,scale=trunc(iw/2)*2:trunc(ih/2)*2,format=yuv420p', '-c:v', 'libx264', '-crf', '18', '-preset', 'medium', '-movflags', '+faststart', mp4]);
  execFileSync(FF, ['-y', '-loglevel', 'error', '-i', mp4, '-vf', 'fps=20,scale=1024:-1:flags=lanczos,split[a][b];[a]palettegen=max_colors=200[p];[b][p]paletteuse=dither=sierra2_4a', gif]);
  rmSync(fdir, {recursive: true, force: true});
  const span = frames.length ? frames[frames.length - 1].t - frames[0].t : 0;
  report.push({clip: c.name, frames: frames.length, seconds: +span.toFixed(1), fps: +(frames.length / Math.max(span, .001)).toFixed(1), logs, errors: [...errors]});
}
console.log(JSON.stringify(report, null, 1));
ws.close(); chrome.kill(); await sleep(1500); try { rmSync(prof, {recursive: true, force: true}); } catch {}
process.exit(0);
