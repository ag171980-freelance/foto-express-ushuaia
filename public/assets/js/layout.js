/* Lo que está en todas las páginas: encabezado, tema, avisos y animaciones. */
import { updateBadge } from './cart.js';
import { $, $$, icon, prefersReduced, toast, togglePanel } from './core/dom.js';
import { shop } from './core/shop.js';
import { local } from './core/storage.js';
import { initStoreClosed } from './store-closed.js';

function initTheme() {
  const button = $('#theme-toggle');
  const root = document.documentElement;
  const paint = () => { button.innerHTML = icon(root.dataset.theme === 'dark' ? 'sun' : 'moon'); };
  button.addEventListener('click', () => {
    const change = () => {
      root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
      local.set('theme', root.dataset.theme);
      paint();
    };
    if (document.startViewTransition && !prefersReduced()) document.startViewTransition(change);
    else change();
  });
  paint();
}

/** Botón que abre un panel. Se cierra con Escape o tocando afuera. */
function initPopup(container, button, panel, { hover = false } = {}) {
  const isOpen = () => button.getAttribute('aria-expanded') === 'true';
  const setOpen = (open) => {
    if (open === isOpen()) return;
    togglePanel(panel, open);
    button.setAttribute('aria-expanded', String(open));
  };
  button.addEventListener('click', () => setOpen(!isOpen()));
  panel.addEventListener('click', (e) => { if (e.target.closest('a')) setOpen(false); });
  container.addEventListener('focusout', (e) => { if (e.relatedTarget && !container.contains(e.relatedTarget)) setOpen(false); });
  document.addEventListener('click', (e) => { if (!container.contains(e.target)) setOpen(false); });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && isOpen()) { setOpen(false); button.focus(); }
  });
  if (hover && matchMedia('(hover: hover)').matches) {
    let timer;
    container.addEventListener('mouseenter', () => { clearTimeout(timer); setOpen(true); });
    container.addEventListener('mouseleave', () => { timer = setTimeout(() => setOpen(false), 180); });
  }
}

function initHeader() {
  const drop = $('.nav-drop');
  if (drop) initPopup(drop, $('.nav-drop-btn', drop), $('.nav-drop-panel', drop), { hover: true });
  const user = $('.user-menu');
  if (user) initPopup(user, $('.user-btn', user), $('.user-pop', user));

  const toggle = $('.nav-toggle');
  if (!toggle) return;
  const menu = $('.mobile-nav');
  const scrim = document.createElement('div');
  scrim.className = 'nav-scrim';
  scrim.hidden = true;
  document.body.append(scrim);
  $$('.container > *', menu).forEach((el, i) => el.style.setProperty('--i', i));

  const isOpen = () => toggle.getAttribute('aria-expanded') === 'true';
  const setOpen = (open) => {
    if (open === isOpen()) return;
    if (open) menu.style.setProperty('--menu-top', `${$('#site-header').getBoundingClientRect().bottom}px`);
    togglePanel(menu, open);
    togglePanel(scrim, open);
    toggle.setAttribute('aria-expanded', String(open));
    toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
  };
  toggle.addEventListener('click', () => setOpen(!isOpen()));
  scrim.addEventListener('click', () => setOpen(false));
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && isOpen()) { setOpen(false); toggle.focus(); }
  });
  menu.addEventListener('click', (e) => { if (e.target.closest('a')) setOpen(false); });
}

function initReveal() {
  const elements = $$('.reveal');
  if (prefersReduced() || !('IntersectionObserver' in window)) {
    elements.forEach((el) => el.classList.add('in'));
    return;
  }
  const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
    if (!entry.isIntersecting) return;
    entry.target.classList.add('in');
    observer.unobserve(entry.target);
  }), { threshold: 0.05, rootMargin: '0px 0px -40px 0px' });
  elements.forEach((el) => observer.observe(el));
}

/** Preguntas frecuentes: abre y cierra con animación. */
function initAccordions() {
  $$('.faq-list details').forEach((details) => {
    const body = $('.faq-body', details);
    $('summary', details).addEventListener('click', (e) => {
      if (prefersReduced()) return;
      e.preventDefault();
      if (details.dataset.animating) return;
      const closing = details.open;
      details.dataset.animating = '1';
      details.open = true;
      details.classList.toggle('is-closing', closing);
      const shown = { height: body.offsetHeight + 'px', paddingBottom: getComputedStyle(body).paddingBottom, opacity: 1 };
      const hidden = { height: '0px', paddingBottom: '0px', opacity: 0 };
      body.style.overflow = 'hidden';
      const animation = body.animate(closing ? [shown, hidden] : [hidden, shown],
        { duration: closing ? 280 : 340, easing: 'cubic-bezier(.16,1,.3,1)', fill: 'forwards' });
      animation.onfinish = () => {
        if (closing) details.open = false;
        animation.cancel();
        details.classList.remove('is-closing');
        body.style.overflow = '';
        delete details.dataset.animating;
      };
    });
  });
}

/** Botones de copiar (datos bancarios) y de ver la contraseña. */
function initSmallButtons() {
  document.addEventListener('click', (e) => {
    const copy = e.target.closest('[data-copy]');
    if (copy) {
      const fail = () => toast('No se pudo copiar. Copialo a mano.', 'error');
      if (navigator.clipboard) navigator.clipboard.writeText(copy.dataset.copy).then(() => toast('Copiado.'), fail);
      else fail();
    }
    const eye = e.target.closest('[data-pw]');
    if (eye) {
      const input = $('input', eye.parentElement);
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      eye.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
      eye.innerHTML = icon(show ? 'eye-slash' : 'eye');
    }
  });
}

export function initLayout() {
  initTheme();
  initHeader();
  initReveal();
  initAccordions();
  initSmallButtons();
  updateBadge();
  initStoreClosed();
  if (shop.flash) toast(shop.flash.message, shop.flash.type);
}
