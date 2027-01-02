/* Arma docs/manual-de-usuario.pdf con Chrome, a partir de manual.html. Uso: node docs/manual-de-usuario/generar.js
   El índice sale de los títulos con id. Para saber en qué página cae cada uno, el PDF se arma dos veces:
   la primera lee los destinos de los enlaces y la segunda escribe los números. CHROME cambia la ruta del navegador.
   Sirve para otros documentos de docs/: node docs/manual-de-usuario/generar.js entrega/entrega.html entrega-1.0.0.pdf */
const { spawn } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');
const { pathToFileURL } = require('url');

const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const [source = 'manual-de-usuario/manual.html', output = 'manual-de-usuario.pdf'] = process.argv.slice(2);
const OUT = path.join(__dirname, '..', output);
const profile = fs.mkdtempSync(path.join(os.tmpdir(), 'manual-'));
const chrome = spawn(CHROME, ['--headless=new', '--disable-gpu', '--allow-file-access-from-files', '--remote-debugging-pipe', `--user-data-dir=${profile}`, 'about:blank'], { stdio: ['ignore', 'ignore', 'ignore', 'pipe', 'pipe'] });

let lastId = 0;
let buffer = '';
let sessionId;
const pending = {};
chrome.stdio[4].on('data', (chunk) => {
  buffer += chunk;
  for (let end; (end = buffer.indexOf('\0')) >= 0; buffer = buffer.slice(end + 1)) {
    const message = JSON.parse(buffer.slice(0, end));
    pending[message.id]?.(message);
  }
});
const send = (method, params = {}) => new Promise((resolve, reject) => {
  const id = ++lastId;
  pending[id] = (m) => (m.error ? reject(new Error(`${method}: ${m.error.message}`)) : resolve(m.result));
  chrome.stdio[3].write(JSON.stringify({ id, method, params, ...(sessionId && { sessionId }) }) + '\0');
});
const run = async (expression) => {
  const { result, exceptionDetails } = await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
  if (exceptionDetails) throw new Error(exceptionDetails.exception?.description);
  return result.value;
};
const print = async () => Buffer.from((await send('Page.printToPDF', { preferCSSPageSize: true, printBackground: true, generateTaggedPDF: true, generateDocumentOutline: true })).data, 'base64');

/** Página de cada id: Chrome guarda los destinos como "/id [12 0 R /XYZ ...". */
function pagesOf(pdf) {
  const text = pdf.toString('latin1');
  const objects = new Map([...text.matchAll(/(?:^|\n)(\d+) 0 obj\s([\s\S]*?)endobj/g)].map(([, id, body]) => [id, body]));
  const order = [];
  const walk = (id) => {
    const body = objects.get(id);
    const kids = body.match(/\/Kids\s*\[([^\]]*)\]/);
    if (kids) [...kids[1].matchAll(/(\d+) 0 R/g)].forEach(([, kid]) => walk(kid));
    else order.push(id);
  };
  walk([...objects.values()].find((body) => /\/Type\s*\/Catalog/.test(body)).match(/\/Pages (\d+) 0 R/)[1]);
  return Object.fromEntries([...text.matchAll(/\/([\w-]+)\s*\[(\d+) 0 R\s*\/XYZ/g)].map(([, id, page]) => [id, order.indexOf(page) + 1]));
}

const INDEX = `(pages) => {
  const groups = [];
  for (const title of document.querySelectorAll('h1[id], h2[id]')) {
    if (title.tagName === 'H1') groups.push([]);
    groups.at(-1).push('<a' + (title.tagName === 'H1' ? ' class="cap"' : '') + ' href="#' + title.id + '"><span>' + title.textContent + '</span><span>' + (pages[title.id] ?? '00') + '</span></a>');
  }
  document.querySelector('#indice').innerHTML = groups.map((links) => '<section>' + links.join('') + '</section>').join('');
}`;

(async () => {
  const { targetId } = await send('Target.createTarget', { url: 'about:blank' });
  ({ sessionId } = await send('Target.attachToTarget', { targetId, flatten: true }));
  await send('Page.enable');
  await send('Page.navigate', { url: pathToFileURL(path.join(__dirname, '..', source)).href });
  await new Promise((resolve) => { setTimeout(resolve, 1500); });
  const broken = await run("document.fonts.ready.then(() => [...document.images].filter((i) => !i.naturalWidth).map((i) => i.src).concat([...document.querySelectorAll('a[href^=\"#\"]')].filter((a) => !document.querySelector(a.hash)).map((a) => a.hash)))");
  if (broken.length) throw new Error(`No se encuentra: ${broken.join(', ')}`);
  if (await run("!!document.querySelector('#indice')")) {
    await run(`(${INDEX})({})`);
    const pages = pagesOf(await print());
    const missing = await run(`(${INDEX})(${JSON.stringify(pages)}); [...document.querySelectorAll('#indice a')].filter((a) => a.textContent.endsWith('00')).map((a) => a.hash)`);
    if (missing.length) throw new Error(`Sin página en el índice: ${missing.join(', ')}`);
  }
  const pdf = await print();
  fs.writeFileSync(OUT, pdf);
  console.log(`${path.relative(process.cwd(), OUT)}: ${(pdf.length / 1048576).toFixed(1)} MB`);
  await send('Browser.close');
})().catch((error) => { console.error(error.message); process.exitCode = 1; chrome.kill(); }).finally(() => {
  setTimeout(() => { try { fs.rmSync(profile, { recursive: true, force: true }); } catch { /* lo borra el sistema */ } }, 1500);
});
