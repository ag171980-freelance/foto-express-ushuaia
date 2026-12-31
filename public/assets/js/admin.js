/* Panel: menú en el celular, cambio de sección sin recargar, confirmaciones y opciones de producto. */
import { $, $$, prefersReduced, toast, togglePanel } from './core/dom.js';
import { initAccordions } from './core/slide.js';

const menu = $('.admin-menu');
const setNav = (open) => {
  document.body.classList.toggle('is-nav-open', open);
  menu.setAttribute('aria-expanded', String(open));
};
const isNavOpen = () => document.body.classList.contains('is-nav-open');
menu.addEventListener('click', () => setNav(!isNavOpen()));
document.addEventListener('click', (e) => {
  if (isNavOpen() && !e.target.closest('.admin-nav, .admin-menu')) setNav(false);
});
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && isNavOpen()) { setNav(false); menu.focus(); }
});

// Pie del menú: al tocar el nombre aparece "Cambiar contraseña". Se cierra al tocar otra cosa.
function setAccount(open) {
  const button = $('.nav-user');
  if (open === (button.getAttribute('aria-expanded') === 'true')) return;
  button.setAttribute('aria-expanded', String(open));
  togglePanel($('#nav-more'), open);
}
document.addEventListener('click', (e) => {
  if (e.target.closest('.nav-user')) setAccount($('.nav-user').getAttribute('aria-expanded') !== 'true');
  else if (!e.target.closest('.nav-account')) setAccount(false);
});
// El menú tiene su propio desplazamiento: al cargar, la sección actual queda a la vista.
$('.nav-links [aria-current]')?.scrollIntoView({ block: 'nearest' });

// Lo que no se puede deshacer pregunta antes. El segundo envío se bloquea.
document.addEventListener('submit', (e) => {
  const form = e.target;
  if (form.dataset.confirm && !confirm(form.dataset.confirm)) { e.preventDefault(); return; }
  if (form.method === 'post') {
    if (form.dataset.sent) e.preventDefault();
    form.dataset.sent = '1';
  }
});
addEventListener('pageshow', () => document.querySelectorAll('[data-sent]').forEach((form) => { delete form.dataset.sent; }));

document.addEventListener('click', (e) => {
  if (!e.target.closest('#add-option')) return;
  const list = $('#options');
  const row = list.lastElementChild.cloneNode(true);
  row.querySelectorAll('input').forEach((input) => { input.value = ''; });
  list.append(row);
  $('input', row).focus();
});

// Comprobante de un pedido: se imprime una copia sola, y su título es el nombre del PDF.
document.addEventListener('click', async (e) => {
  const receipt = e.target.closest('[data-print]')?.closest('.receipt');
  if (!receipt || document.body.classList.contains('is-printing')) return;
  const { title } = document;
  const copy = receipt.cloneNode(true);
  document.body.append(copy);
  document.body.classList.add('is-printing');
  document.title = receipt.dataset.title;
  await $('img', copy)?.decode().catch(() => {});   // que el logo esté listo antes de imprimir
  addEventListener('afterprint', () => {
    copy.remove();
    document.body.classList.remove('is-printing');
    document.title = title;
  }, { once: true });
  print();
});

/* ---------- Accesos de una cuenta ----------
   "pedidos.cancelar" depende de "pedidos": marcarlo marca la sección, y quitar la sección lo quita. */
document.addEventListener('change', (e) => {
  if (e.target.name !== 'permissions[]') return;
  const { value, checked, form } = e.target;
  $$('[name="permissions[]"]', form).forEach((box) => {
    if (checked && value.startsWith(`${box.value}.`)) box.checked = true;
    if (!checked && box.value.startsWith(`${value}.`)) box.checked = false;
  });
});
document.addEventListener('click', (e) => {
  if (!e.target.closest('#perms-default')) return;
  $$('[name="permissions[]"]').forEach((box) => { box.checked = 'default' in box.dataset; });
});

/* ---------- Métodos de pago ---------- */
/** Abre un detalle y cierra los demás. También lo usa Condiciones de venta. */
function openPayment(id) {
  $$('.pay-open').forEach((button) => {
    const open = button.getAttribute('aria-controls') === id;
    if (open === (button.getAttribute('aria-expanded') === 'true')) return;
    button.setAttribute('aria-expanded', String(open));
    togglePanel(document.getElementById(button.getAttribute('aria-controls')), open);
  });
}
document.addEventListener('click', (e) => {
  const button = e.target.closest('.pay-open');
  if (button) openPayment(button.getAttribute('aria-expanded') === 'true' ? '' : button.getAttribute('aria-controls'));
});

/** Interruptores de Métodos de pago y Condiciones de venta: se guardan al tocarlos. Si falla, vuelve a como estaba. */
document.addEventListener('submit', async (e) => {
  const form = e.target;
  if (e.defaultPrevented || !form.matches('.pay-switch')) return;
  e.preventDefault();
  const button = $('.switch', form);
  const turnOn = button.getAttribute('aria-checked') !== 'true';
  const body = new URLSearchParams(new FormData(form));
  button.setAttribute('aria-checked', String(turnOn));
  try {
    const response = await fetch(form.action, { method: 'POST', body });
    const next = new DOMParser().parseFromString(await response.text(), 'text/html');
    const card = form.closest('[data-method]');
    const fresh = $(`[data-method="${card.dataset.method}"]`, next);
    if (!response.ok || !fresh) throw new Error('No se guardó');
    patch(form, $('.pay-switch', fresh));
    patch($('.pay-state', card), $('.pay-state', fresh));
    if ($('#pay-none')) patch($('#pay-none'), $('#pay-none', next));
    if (turnOn && card.dataset.method === 'transferencia' && $('.pay-state.is-danger', card)) openPayment('pay-transferencia');   // faltan los datos
    if (!turnOn && card.dataset.method === 'pedidos') openPayment('term-pedidos');   // para revisar el aviso
  } catch {
    button.setAttribute('aria-checked', String(!turnOn));
    toast('No se guardó el cambio. Recargá la página y probá de nuevo.', 'error');
  }
  delete form.dataset.sent;
});

/* ---------- Cambio de sección sin recargar ----------
   La dirección no cambia: la pantalla actual queda en history.state, así "atrás" y recargar funcionan.
   Guardar y borrar siguen siendo envíos comunes del navegador. */
const main = $('.admin-main');
const FADE = 120;
const FIXED = '.admin-head, .admin-tabs, .admin-search';   // quedan quietos al filtrar dentro de una sección
let current = history.state?.panel ?? location.href;
let lastRequest = 0;

function syncNav(next) {
  const fresh = $$('.admin-nav a', next);
  const links = $$('.admin-nav a');
  if (fresh.length !== links.length) {   // le cambiaron los accesos mientras tenía el panel abierto
    $('.admin-nav').replaceChildren(...$('.admin-nav', next).childNodes);
    return;
  }
  links.forEach((link, i) => {
    link.toggleAttribute('aria-current', false);
    if (fresh[i]?.hasAttribute('aria-current')) link.setAttribute('aria-current', 'page');
    $('.nav-count', link)?.remove();
    const count = fresh[i] && $('.nav-count', fresh[i]);
    if (count) link.append(count);
  });
}

/** Pone al día un elemento sin reemplazarlo, para que no parpadee. */
function patch(el, fresh) {
  if (el.isEqualNode(fresh)) return;
  if (el.nodeType !== Node.ELEMENT_NODE || el.tagName !== fresh.tagName) { el.replaceWith(fresh.cloneNode(true)); return; }
  [...el.attributes].forEach(({ name }) => { if (!fresh.hasAttribute(name)) el.removeAttribute(name); });
  [...fresh.attributes].forEach(({ name, value }) => { if (el.getAttribute(name) !== value) el.setAttribute(name, value); });
  if (el.childNodes.length !== fresh.childNodes.length) { el.replaceChildren(...fresh.cloneNode(true).childNodes); return; }
  [...el.childNodes].forEach((child, i) => patch(child, fresh.childNodes[i]));
}

/** Cambia solo lo que está debajo del título, las pestañas y el buscador. */
function replaceBelow(content) {
  const names = (list) => list.map((el) => el.classList[0]).join();
  const fixed = [...main.children].filter((el) => el.matches(FIXED));
  const fresh = [...content.children];
  const freshFixed = fresh.filter((el) => el.matches(FIXED));
  if (!fixed.length || names(fixed) !== names(freshFixed)) {
    main.replaceChildren(...content.childNodes);
    return;
  }
  [...main.children].forEach((el) => { if (!fixed.includes(el)) el.remove(); });
  let next = 0;
  fresh.forEach((el) => {
    if (el === freshFixed[next]) patch(fixed[next++], el);
    else main.insertBefore(el, fixed[next] ?? null);
  });
  $$('.admin-search input', main).forEach((input) => { input.value = input.getAttribute('value') ?? ''; });
}

async function show(url, { push = true, scroll = 0 } = {}) {
  const request = ++lastRequest;
  setNav(false);
  // Misma pantalla con otro filtro, búsqueda o página: el encabezado queda quieto.
  const filtering = new URL(url).pathname === new URL(current).pathname;
  main.classList.toggle('is-filtering', filtering);
  main.classList.toggle('is-swapping', !filtering);
  main.setAttribute('aria-busy', 'true');
  let next;
  try {
    const [response] = await Promise.all([
      fetch(url),
      new Promise((resolve) => { setTimeout(resolve, prefersReduced() ? 0 : FADE); }),
    ]);
    next = new DOMParser().parseFromString(await response.text(), 'text/html');
  } catch { /* sin conexión: lo muestra el navegador */ }
  if (request !== lastRequest) return;   // ya se eligió otra sección
  const content = next && $('.admin-main', next);
  if (!content) { location.href = url; return; }   // sesión vencida o error: página completa

  if (push) {
    history.replaceState({ ...history.state, scroll: scrollY }, '');
    history.pushState({ panel: url }, '');
  }
  current = url;
  const hadFocus = !filtering && main.contains(document.activeElement);
  if (filtering) replaceBelow(content);
  else main.replaceChildren(...content.childNodes);
  syncNav(next);
  document.title = next.title;
  const head = $('.admin-head', main);
  if (!filtering || !push || !head || head.getBoundingClientRect().bottom < 64) scrollTo(0, scroll);
  if (hadFocus || document.activeElement === document.body) main.focus({ preventScroll: true });
  void main.offsetWidth;   // para que lo nuevo entre con transición
  main.classList.remove('is-swapping', 'is-filtering');
  main.removeAttribute('aria-busy');
}

document.addEventListener('click', (e) => {
  const link = e.target.closest('.admin-nav a, .admin-main a');
  if (!link || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
  if (link.target || 'download' in link.dataset || 'external' in link.dataset || link.origin !== location.origin || !/\/admin(\/|$)/.test(link.pathname)) return;
  e.preventDefault();
  show(link.href);
});

document.addEventListener('submit', (e) => {
  if (e.defaultPrevented || !e.target.matches('.admin-search')) return;
  e.preventDefault();
  const url = new URL(e.target.action);
  url.search = new URLSearchParams(new FormData(e.target));
  show(url.href);
});

initAccordions();

addEventListener('popstate', (e) => show(e.state?.panel ?? location.href, { push: false, scroll: e.state?.scroll ?? 0 }));
if (history.state?.panel) show(history.state.panel, { push: false, scroll: history.state.scroll ?? 0 });
