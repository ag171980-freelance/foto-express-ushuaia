/* Utilidades de la página: buscar elementos, dar formato y mostrar avisos. */
export const $ = (selector, root = document) => root.querySelector(selector);
export const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

const ENTITIES = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
/** Escapa un texto antes de meterlo en HTML. */
export const esc = (text) => String(text ?? '').replace(/[&<>"']/g, (c) => ENTITIES[c]);

export const money = (amount) => '$\u00a0' + Math.round(amount).toLocaleString('es-AR');
export const plural = (n, one, many) => `${n} ${n === 1 ? one : many}`;
export const lcFirst = (text) => text.charAt(0).toLowerCase() + text.slice(1);
export const clamp = (value, min, max) => Math.max(min, Math.min(max, value));
export const icon = (name, weight = 'ph') => `<i class="${weight} ph-${name}" aria-hidden="true"></i>`;

export const prefersReduced = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
export const scrollBehavior = () => (prefersReduced() ? 'auto' : 'smooth');

/** Muestra u oculta un panel con la transición de su CSS (.is-open). Recién se oculta del todo cuando termina. */
export function togglePanel(panel, open) {
  if (open) {
    panel.hidden = false;
    void panel.offsetWidth;   // sin esto arranca directamente abierto
    panel.classList.add('is-open');
    return;
  }
  panel.classList.remove('is-open');
  Promise.allSettled(panel.getAnimations({ subtree: true }).map((a) => a.finished)).then(() => {
    if (!panel.classList.contains('is-open')) panel.hidden = true;
  });
}

const TOAST_ICONS = { ok: 'check-circle', error: 'warning-circle', info: 'info' };
export function toast(message, type = 'ok') {
  let wrap = $('.toast-wrap');
  if (!wrap) {
    wrap = document.createElement('div');
    wrap.className = 'toast-wrap';
    wrap.setAttribute('role', 'status');
    document.body.append(wrap);
  }
  const box = document.createElement('div');
  box.className = `toast toast-${type}`;
  box.innerHTML = `${icon(TOAST_ICONS[type], 'ph-fill')}<span>${esc(message)}</span>`;
  wrap.append(box);
  setTimeout(() => {
    box.classList.add('out');
    setTimeout(() => box.remove(), 300);
  }, type === 'error' ? 5000 : 3200);
}
