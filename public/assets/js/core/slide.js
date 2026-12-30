/* Abrir y cerrar bloques con una animación pareja: crece o se achica y se funde.
   Si se vuelve a tocar a mitad de camino, sigue desde donde está. */
import { prefersReduced } from './dom.js';

const TIMING = { duration: 420, easing: 'cubic-bezier(.4, 0, .2, 1)' };
const PROPS = ['height', 'marginTop', 'marginBottom', 'paddingTop', 'paddingBottom', 'borderTopWidth', 'borderBottomWidth', 'opacity'];
const running = new WeakMap();   // elemento → { open, animations }

const read = (el) => {
  const style = getComputedStyle(el);
  return { ...Object.fromEntries(PROPS.map((p) => [p, style[p]])), height: `${el.offsetHeight}px` };
};

function animate(el, open, onEnd) {
  // Con separación (gap) en el contenedor, el bloque siguiente acompaña para que no salte al final.
  let next = el.nextElementSibling;
  while (next && !next.offsetParent) next = next.nextElementSibling;
  const gap = parseFloat(getComputedStyle(el.parentElement).rowGap) || 0;

  const before = running.get(el);
  const now = before && { block: read(el), margin: next && getComputedStyle(next).marginTop };
  before?.animations.forEach((a) => a.cancel());

  const shown = { ...read(el), opacity: 1 };
  const closed = Object.fromEntries(PROPS.map((p) => [p, p === 'opacity' ? 0 : '0px']));
  const run = (target, from, to) => target.animate([from, to], { ...TIMING, fill: 'forwards' });
  el.style.overflow = 'clip';
  const animations = [run(el, now?.block ?? (open ? closed : shown), open ? shown : closed)];
  if (next && gap) {
    const margin = getComputedStyle(next).marginTop;
    const tucked = `${parseFloat(margin) - gap}px`;
    animations.push(run(next, { marginTop: now?.margin ?? (open ? tucked : margin) }, { marginTop: open ? margin : tucked }));
  }
  running.set(el, { open, animations });
  animations[0].onfinish = () => {
    onEnd();
    animations.forEach((a) => a.cancel());
    el.style.overflow = '';
    running.delete(el);
  };
}

/** Muestra u oculta un bloque que usa el atributo hidden. */
export function slide(el, open) {
  if ((running.get(el)?.open ?? !el.hidden) === open) return;
  if (prefersReduced()) { el.hidden = !open; return; }
  el.hidden = false;
  animate(el, open, () => { el.hidden = !open; });
}

/** Desplegables (details): el contenido va en un solo bloque después del summary. */
export function initAccordions() {
  document.addEventListener('click', (e) => {
    const summary = e.target.closest('summary');
    if (!summary || e.defaultPrevented || prefersReduced()) return;
    e.preventDefault();
    const details = summary.parentElement;
    const open = !details.open || details.classList.contains('is-closing');
    details.open = true;
    details.classList.toggle('is-closing', !open);
    animate(summary.nextElementSibling, open, () => {
      details.open = open;
      details.classList.remove('is-closing');
    });
  });
}
