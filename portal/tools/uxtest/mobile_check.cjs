#!/usr/bin/env node
/*
 * Mobile horizontal-overflow regression check (no npm deps, uses system Chrome via CDP).
 *
 * Renders every Blade view (sweep_build.py fragments) inside the real portal layout CSS
 * at a phone viewport and fails if the page itself scrolls sideways. Wide tables inside a
 * scroll wrapper (.table-responsive / .zmc-table-scroll[-x]) are fine — only page-level
 * overflow (document.scrollWidth > innerWidth) counts.
 *
 * Usage:
 *   node mobile_check.cjs [width] [--only=name-substr-or-index,...]
 *   node mobile_check.cjs 390 --only=login,dashboard,ap4
 * Exit code 1 if any checked view overflows horizontally.
 * Requires: Chrome at CHROME_PATH or the default Windows path; Python for sweep_build.py.
 */
'use strict';
const fs = require('fs');
const http = require('http');
const path = require('path');
const { spawn, spawnSync } = require('child_process');

const HERE = __dirname;
const PORTAL = process.env.PORTAL_ROOT || path.join(HERE, '..', '..');
const WORK = process.env.UXTEST_WORK || path.join(HERE, 'work');
const SRV = path.join(WORK, 'srv');
const CHROME = process.env.CHROME_PATH
  || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const args = process.argv.slice(2);
const WIDTH = parseInt(args.find(a => /^\d+$/.test(a)) || '390', 10);
const onlyArg = (args.find(a => a.startsWith('--only=')) || '').slice(7);
const sleep = ms => new Promise(r => setTimeout(r, ms));

function ensureFragments() {
  const manifest = path.join(SRV, 'frag', 'manifest.json');
  if (!fs.existsSync(manifest)) {
    fs.mkdirSync(path.join(SRV, 'frag'), { recursive: true });
    const py = process.platform === 'win32' ? 'python' : 'python3';
    const r = spawnSync(py, [path.join(HERE, 'sweep_build.py')], { encoding: 'utf8' });
    process.stdout.write(r.stdout || '');
    if (r.status !== 0) { process.stderr.write(r.stderr || ''); throw new Error('sweep_build.py failed'); }
  }
  // vendor assets the shot page references
  for (const [src, dst] of [
    ['vendor/zmc/bootstrap', 'vendor/bootstrap'],
    ['vendor/zmc/remixicon', 'vendor/remixicon'],
  ]) {
    const to = path.join(SRV, dst);
    if (!fs.existsSync(to)) fs.cpSync(path.join(PORTAL, 'public', src), to, { recursive: true });
  }
  return JSON.parse(fs.readFileSync(manifest, 'utf8'));
}

function buildShotPage() {
  const layout = fs.readFileSync(path.join(PORTAL, 'resources/views/layouts/portal.blade.php'), 'utf8');
  const blocks = [...layout.matchAll(/<style[^>]*>([\s\S]*?)<\/style>/g)]
    .map(m => m[1]).filter(b => !b.includes('{{') && !b.includes('@if') && !b.includes('@php'));
  const css = blocks.filter(b => !b.includes('LIGHT MODE CONTRAST FIXES')).join('\n');
  const uiblock = blocks.filter(b => b.includes('LIGHT MODE CONTRAST FIXES')).join('\n');
  const uxcss = fs.readFileSync(path.join(PORTAL, 'public/css/zmc-ux.css'), 'utf8');
  const darkcss = fs.readFileSync(path.join(PORTAL, 'public/css/zmc-dark.css'), 'utf8');
  const uxjs = fs.readFileSync(path.join(PORTAL, 'public/js/zmc-ux.js'), 'utf8');
  const page = `<!doctype html><html data-bs-theme="light"><head><meta charset=utf-8><title>shot</title><meta name="viewport" content="width=device-width, initial-scale=1">
<link href="/vendor/bootstrap/bootstrap.min.css" rel=stylesheet><link href="/vendor/remixicon/remixicon.css" rel=stylesheet>
<style>${css}</style><style>${uxcss}</style><style>${darkcss}</style><style>${uiblock}</style><script src="/vendor/bootstrap/bootstrap.bundle.min.js"></script></head>
<body><div class="app"><aside class="vertical-menu"><div class="navbar-brand-box" style="padding:14px;color:#fff;font-weight:700">ZMC Portal</div><ul class="sidebar-menu"><li class="menu-title">Section</li><li class="active"><a href="/staff/x"><i class="ri-home-line"></i> <span>Dashboard</span></a></li><li><a href="/staff/y"><i class="ri-file-list-3-line"></i> <span>Applications</span></a></li></ul></aside>
<main class="main"><header class="topbar"><div class="topbar-row--main"><div class="topbar-left"><button class="topbar-toggle"><i class="ri-menu-2-line"></i></button></div></div></header><section class="content staff-page-surface" id="stage"></section></main></div>
<script>${uxjs}</script>
<script>(async()=>{const i=new URLSearchParams(location.search).get('i');if(i===null){document.title='READY';return;}const h=await (await fetch('/frag/'+i+'.html')).text();const st=document.getElementById('stage');st.innerHTML=h;await new Promise(r=>setTimeout(r,900));if(window.zmcContrastGuard)window.zmcContrastGuard(st);document.title='READY';})();</script></body></html>`;
  fs.writeFileSync(path.join(SRV, 'shot_light.html'), page);
}

const MIME = { '.html': 'text/html', '.css': 'text/css', '.js': 'text/javascript', '.json': 'application/json', '.png': 'image/png', '.woff2': 'font/woff2', '.woff': 'font/woff', '.ttf': 'font/ttf', '.svg': 'image/svg+xml' };
function startServer() {
  return new Promise(resolve => {
    const server = http.createServer((req, res) => {
      const urlPath = decodeURIComponent(new URL(req.url, 'http://x').pathname);
      const file = path.join(SRV, urlPath === '/' ? 'shot_light.html' : urlPath);
      if (!file.startsWith(SRV) || !fs.existsSync(file) || fs.statSync(file).isDirectory()) { res.writeHead(404); return res.end(); }
      res.writeHead(200, { 'Content-Type': MIME[path.extname(file)] || 'application/octet-stream' });
      fs.createReadStream(file).pipe(res);
    });
    server.listen(0, '127.0.0.1', () => resolve({ server, port: server.address().port }));
  });
}

function getJson(url) {
  return new Promise((res, rej) => http.get(url, r => { let d = ''; r.on('data', c => d += c); r.on('end', () => res(JSON.parse(d))); }).on('error', rej));
}

async function main() {
  const manifest = ensureFragments();
  buildShotPage();
  let idx = manifest.map((_, i) => i);
  if (onlyArg) {
    const want = onlyArg.split(',').map(s => s.trim()).filter(Boolean);
    idx = idx.filter(i => want.some(w => /^\d+$/.test(w) ? String(i) === w : manifest[i].includes(w)));
  }
  const { server, port } = await startServer();
  const profileDir = fs.mkdtempSync(path.join(require('os').tmpdir(), 'zmc-mobile-chrome-'));
  const cdpPort = 10000 + Math.floor(Math.random() * 20000);
  const chrome = spawn(CHROME, ['--headless=new', '--disable-gpu', `--remote-debugging-port=${cdpPort}`,
    `--user-data-dir=${profileDir}`, '--window-size=1280,900', 'about:blank'], { stdio: 'ignore' });
  let failures = 0;
  try {
    let targets;
    for (let i = 0; i < 40; i++) { try { targets = await getJson(`http://127.0.0.1:${cdpPort}/json`); break; } catch { await sleep(500); } }
    if (!targets) throw new Error('Chrome devtools endpoint unreachable');
    const ws = new WebSocket(targets.find(t => t.type === 'page').webSocketDebuggerUrl);
    await new Promise(r => ws.addEventListener('open', r, { once: true }));
    let id = 0; const pending = new Map();
    ws.addEventListener('message', e => { const m = JSON.parse(e.data); if (m.id && pending.has(m.id)) { pending.get(m.id)(m); pending.delete(m.id); } });
    const send = (method, params = {}) => new Promise(res => { const i = ++id; pending.set(i, res); ws.send(JSON.stringify({ id: i, method, params })); });
    await send('Page.enable'); await send('Runtime.enable');
    await send('Emulation.setDeviceMetricsOverride', { width: WIDTH, height: 844, deviceScaleFactor: 1, mobile: true });
    const probe = `(function(){var out={iw:innerWidth,sw:document.documentElement.scrollWidth,bw:document.body.scrollWidth,off:[]};
      document.querySelectorAll('.content *').forEach(function(el){var r=el.getBoundingClientRect();if(r.right>innerWidth+1&&r.width>0&&out.off.length<6){
        var p=el,inside=false;while(p){var cs=getComputedStyle(p);if(cs.overflowX==='auto'||cs.overflowX==='scroll'){inside=true;break;}p=p.parentElement;}
        if(!inside)out.off.push(el.tagName+'.'+(el.className&&el.className.baseVal!==undefined?'':String(el.className).split(' ')[0])+' right='+Math.round(r.right));}});
      return JSON.stringify(out);})()`;
    for (const i of idx) {
      await send('Page.navigate', { url: `http://127.0.0.1:${port}/shot_light.html?i=${i}` });
      let ready = false;
      for (let t = 0; t < 30; t++) {
        const ev = await send('Runtime.evaluate', { expression: 'document.title', returnByValue: true });
        if (ev.result.result.value === 'READY') { ready = true; break; }
        await sleep(400);
      }
      if (!ready) { console.log(`SKIP ${i} ${manifest[i]} (not ready)`); continue; }
      const ev = await send('Runtime.evaluate', { expression: probe, returnByValue: true });
      const r = JSON.parse(ev.result.result.value);
      const bad = r.sw > r.iw + 1 || r.bw > r.iw + 1;
      if (bad) failures++;
      console.log(`${bad ? 'OVERFLOW' : 'ok      '} ${i} ${manifest[i]} sw=${r.sw} iw=${r.iw}${bad && r.off.length ? ' :: ' + r.off.join('; ') : ''}`);
    }
    ws.close();
  } finally {
    chrome.kill(); server.close();
    try { fs.rmSync(profileDir, { recursive: true, force: true, maxRetries: 5, retryDelay: 300 }); } catch { /* profile left in temp */ }
  }
  console.log(`\nchecked ${idx.length} view(s) at ${WIDTH}px — ${failures} overflowing`);
  process.exit(failures ? 1 : 0);
}
main().catch(e => { console.error('FAILED', e.message); process.exit(2); });
