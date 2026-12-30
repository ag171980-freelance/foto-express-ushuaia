/* Listado de una categoría: vista en grilla o lista, y cambio de categoría,
   orden y página sin recargar. La dirección no cambia: lo que se está viendo
   queda anotado en history.state, para volver ahí al recargar o con "atrás".
   Los enlaces siguen siendo reales: sin JavaScript, o en otra pestaña, funcionan igual. */
import { $, $$, prefersReduced, scrollBehavior } from '../core/dom.js';
import { local } from '../core/storage.js';

const SWAPPED = ['.crumbs', '.cat-head', '.tb-count', '#cat-results'];
const FADE = 160;
const loaded = new Map();   // dirección → promesa con el HTML

const isCatalog = (link) => link?.origin === location.origin && link.pathname.includes('/categoria/');
const wait = (ms) => new Promise((resolve) => { setTimeout(resolve, ms); });

function fetchPage(url) {
  if (!loaded.has(url)) {
    const request = fetch(url).then((response) => {
      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      return response.text();
    });
    request.catch(() => loaded.delete(url));
    loaded.set(url, request);
  }
  return loaded.get(url);
}

function setView(view) {
  $('#products').className = `products is-${view}`;
  $$('[data-view]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.view === view)));
}
const savedView = () => (local.get('view') === 'list' ? 'list' : 'grid');

/** Marca la categoría actual en las pestañas y en los menús. */
function markCurrent(url) {
  const { pathname } = new URL(url);
  $$('.cat-tabs a, .nav-drop-panel a, .mnav-group a').forEach((link) => {
    if (link.pathname === pathname) link.setAttribute('aria-current', 'page');
    else link.removeAttribute('aria-current');
  });
  const tabs = $('.cat-tabs');
  const tab = tabs && $('[aria-current]', tabs);   // con una sola categoría no hay pestañas
  if (tab) tabs.scrollTo({ left: tab.offsetLeft - tabs.offsetLeft - (tabs.clientWidth - tab.offsetWidth) / 2, behavior: scrollBehavior() });
}

let lastRequest = 0;
async function show(url) {
  const request = ++lastRequest;
  const main = $('.catalog');
  main.classList.add('is-swapping');
  main.setAttribute('aria-busy', 'true');
  markCurrent(url);

  let html;
  try {
    [html] = await Promise.all([fetchPage(url), wait(prefersReduced() ? 0 : FADE)]);
  } catch {
    if (request === lastRequest) location.href = url;   // que el navegador muestre el problema
    return;
  }
  if (request !== lastRequest) return;   // ya se eligió otra

  const next = new DOMParser().parseFromString(html, 'text/html');
  if (!$('#cat-results', next)) { location.href = url; return; }
  const results = $('#cat-results');
  const hadFocus = results.contains(document.activeElement);
  const before = results.offsetHeight;
  SWAPPED.forEach((selector) => $(selector).replaceChildren(...$(selector, next).childNodes));
  $('#sort-form').elements.orden.value = $('#sort-form [selected]', next).value;
  document.title = next.title;
  setView(savedView());
  history.replaceState({ ...history.state, catalog: url }, '');

  main.classList.remove('is-swapping');
  main.removeAttribute('aria-busy');
  if (hadFocus) results.focus({ preventScroll: true });
  if (!prefersReduced()) {
    results.getAnimations().forEach((a) => a.cancel());
    results.animate([{ height: `${before}px`, overflow: 'clip' }, { height: `${results.offsetHeight}px`, overflow: 'clip' }],
      { duration: 400, easing: 'cubic-bezier(.16,1,.3,1)' });
  }
  if ($('.cat-tabs, .cat-toolbar').getBoundingClientRect().top < $('#site-header').offsetHeight) scrollTo({ top: 0, behavior: scrollBehavior() });
}

export function init() {
  $$('[data-view]').forEach((b) => b.addEventListener('click', () => {
    setView(b.dataset.view);
    local.set('view', b.dataset.view);
  }));
  setView(savedView());

  document.addEventListener('click', (e) => {
    const link = e.target.closest('a');
    if (!isCatalog(link) || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    show(link.href);
  });
  // Se adelanta la carga al apuntar o tocar, así el cambio es inmediato.
  ['pointerover', 'touchstart'].forEach((type) => document.addEventListener(type, (e) => {
    const link = e.target.closest?.('.cat-tabs a, .pager a');
    if (link) fetchPage(link.href).catch(() => {});
  }, { passive: true }));

  $('#sort-form').addEventListener('change', (e) => {
    const url = new URL($('.cat-tabs [aria-current]')?.href ?? location.href);
    url.search = new URLSearchParams({ orden: e.target.value });
    show(url.href);
  });

  const saved = history.state?.catalog;
  if (saved && saved !== location.href) show(saved);
}
