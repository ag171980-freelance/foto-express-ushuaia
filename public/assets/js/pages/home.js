/* Inicio: comparador de tamaños, antes y después, y reseñas. */
import { $, $$, esc, icon, money, plural, prefersReduced, scrollBehavior } from '../core/dom.js';
import { bestPrice, cm as formatCm, frameStyle, packPrice, shop, sizes, url } from '../core/shop.js';

const REFERENCE = { width: 10, height: 15 };

export function init() {
  if ($('#size-list')) initSizes();
  if ($('#ba')) initBeforeAfter();
  const reviews = $('#reviews');
  if (reviews) initReviews(reviews);
}

/** Muestra el tamaño elegido a escala, al lado de una copia 10×15. */
function initSizes() {
  const list = $('#size-list');
  const stage = $('#size-stage');
  const reference = $('#size-ref');
  const print = $('#size-print');
  let current = sizes.find((s) => s.slug === '10x15') ?? sizes[0];

  list.innerHTML = sizes.map((s) => `
    <button class="size-opt" type="button" data-size="${s.slug}" aria-pressed="${s === current}"><strong>${esc(s.name)}</strong><span>${packPrice(s)}</span></button>`).join('');

  function layout() {
    const { width, height, frame, name } = current;
    const style = getComputedStyle(stage);
    const availableH = stage.clientHeight - parseFloat(style.paddingTop) - parseFloat(style.paddingBottom);
    const availableW = stage.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight) - 28;
    const showReference = width !== REFERENCE.width || height !== REFERENCE.height;
    const cm = Math.min(
      18,
      availableH / Math.max(height, showReference ? REFERENCE.height : 0),
      (availableW - (showReference ? 28 : 0)) / (width + (showReference ? REFERENCE.width : 0)),
    );
    const setSize = (el, w, h) => { el.style.width = `${w * cm}px`; el.style.height = `${h * cm}px`; };
    stage.style.setProperty('--cm', `${cm}px`);
    reference.style.display = showReference ? '' : 'none';
    setSize(reference, REFERENCE.width, REFERENCE.height);
    setSize(print, width, height);
    $('img', print).style.cssText = frame ? frameStyle(current) : '';
    $('#size-print-cap').textContent = name;
  }

  function renderInfo() {
    const s = current;
    const hasTiers = s.discount && shop.tiers.length > 0;
    $('#size-info').innerHTML = `
      <div>
        <h3 class="h-sub">${esc(s.title)}</h3>
        <p class="muted">${formatCm(s.width)} × ${formatCm(s.height)} cm${s.frame ? `, con imagen de ${formatCm(s.frame.width)} × ${formatCm(s.frame.height)}` : ''}</p>
      </div>
      <div>
        <div class="price">${money(s.price)} <small>por copia</small></div>
        ${s.pack > 1 ? `<div class="muted">Se venden de a ${s.pack}: ${money(s.price * s.pack)}</div>` : ''}
        ${hasTiers ? `<div class="price-from">desde ${money(bestPrice(s))} pidiendo ${shop.tiers.at(-1).min} o más</div>` : ''}
      </div>
      ${hasTiers && shop.tiers.length > 1 ? `<div class="tier-strip">${shop.tiers.map((t) => `<div><b>${money(s.price * (1 - t.percent / 100))}</b><span>desde ${t.min}</span></div>`).join('')}</div>` : ''}
      <ul class="size-facts">
        ${s.readyHours || shop.readyText ? `<li>${icon('clock')}${s.readyHours ? `Listo en ${s.readyHours} hs` : esc(shop.readyText)}</li>` : ''}
        <li>${icon('drop')}${s.lustreOnly ? 'Papel lustre' : 'Papel brillo o lustre'}</li>
        <li>${icon('frame-corners')}${s.frame ? 'Marco blanco incluido' : 'Con o sin borde blanco'}</li>
      </ul>
      <div><a class="btn btn-primary" href="${url(s.path)}">${icon('upload-simple')}Subir fotos</a></div>`;
  }

  list.addEventListener('click', (e) => {
    const button = e.target.closest('[data-size]');
    if (!button) return;
    current = sizes.find((s) => s.slug === button.dataset.size);
    $$('.size-opt', list).forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
    layout();
    renderInfo();
  });
  addEventListener('resize', layout);
  layout();
  renderInfo();
}

/** La línea va y viene sola. Si alguien la mueve, espera 4 segundos antes de seguir. */
function initBeforeAfter() {
  const PERIOD = 6000;
  const box = $('#ba');
  const range = $('input', box);
  const setPosition = (value) => { box.style.setProperty('--pos', `${value}%`); range.value = value; };
  range.addEventListener('input', () => setPosition(range.value));
  if (prefersReduced()) return;

  let visible = false;
  let frame = 0;
  let last = 0;
  let phase = 0;
  let idleUntil = 0;
  function tick(time) {
    frame = 0;
    if (!visible) return;
    if (time > idleUntil) {
      phase += (last ? Math.min(time - last, 50) : 0) / PERIOD;
      setPosition(Math.round((50 - 35 * Math.sin(phase * 2 * Math.PI)) * 10) / 10);
    }
    last = time;
    frame = requestAnimationFrame(tick);
  }
  ['pointerdown', 'input', 'keydown', 'focus'].forEach((type) => range.addEventListener(type, () => { idleUntil = performance.now() + 4000; }));
  new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    last = 0;
    if (visible && !frame) frame = requestAnimationFrame(tick);
  }, { threshold: 0.3 }).observe(box);
}

/** Pide las reseñas a Google recién cuando la persona se acerca a esa parte: cada consulta cuenta para el tope. */
function initReviews(section) {
  const observer = new IntersectionObserver(([entry]) => {
    if (!entry.isIntersecting) return;
    observer.disconnect();
    loadReviews(section).catch(() => {});   // sin reseñas, la sección no aparece
  }, { rootMargin: '0px 0px 600px 0px' });
  observer.observe($('#envios'));
}

async function loadReviews(section) {
  const response = await fetch(url('/api/resenas'));
  if (!response.ok) return;
  const { rating, total, url: mapsUrl, reviews } = await response.json();
  if (!reviews.length) return;

  const safe = (link) => (/^https:\/\//.test(link) ? esc(link) : '');
  const link = (href, content) => (safe(href) ? `<a href="${safe(href)}" target="_blank" rel="noopener">${content}</a>` : content);
  const stars = (n) => `<span class="stars stars-sm" role="img" aria-label="${n} de 5 estrellas">${icon('star', 'ph-fill').repeat(n)}</span>`;
  const score = rating.toLocaleString('es-AR', { minimumFractionDigits: 1 });
  $('#reviews-score').innerHTML = `<b>${score}</b> ${link(mapsUrl, `${plural(total, 'reseña', 'reseñas')} en Google Maps`)}`;
  const track = $('#reviews-track');
  track.innerHTML = reviews.map((r) => `
    <article class="review">
      ${stars(r.stars)}
      <blockquote>${r.text ? `“${esc(r.text)}”` : ''}</blockquote>
      <footer>
        ${safe(r.photo) ? `<img class="avatar" src="${safe(r.photo)}" alt="" width="40" height="40" loading="lazy" referrerpolicy="no-referrer">` : `<span class="avatar">${esc(r.author.charAt(0).toUpperCase())}</span>`}
        <div><cite>${link(r.authorUrl, esc(r.author))}</cite><small>${esc(r.when)}${safe(r.url) ? `${r.when ? ', ' : ''}${link(r.url, 'ver en Google Maps')}` : ''}</small></div>
      </footer>
    </article>`).join('');
  section.hidden = false;

  const controls = $('.track-ctrls', section);
  new ResizeObserver(() => { controls.hidden = track.scrollWidth <= track.clientWidth + 1; }).observe(track);
  $$('[data-track]', section).forEach((button) => button.addEventListener('click', () => {
    const step = $('.review', track).offsetWidth + 16;
    track.scrollBy({ left: Number(button.dataset.track) * step, behavior: scrollBehavior() });
  }));
}
