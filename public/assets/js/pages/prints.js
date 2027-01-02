/* Configurador de copias: tamaño, papel, borde y fotos. */
import { getCart, itemQty, newItemId, saveCart, updateBadge } from '../cart.js';
import { $, esc, icon, money, plural, scrollBehavior, toast } from '../core/dom.js';
import { nextTier, tierFor } from '../core/pricing.js';
import { IDEAL_DPI, MIN_DPI, isLowResolution, pixelsFor } from '../core/resolution.js';
import { bestPrice, cm, frameStyle, maxPercent, packPrice, productBySlug, shop, sizes, turnsFrame, url } from '../core/shop.js';
import { slide } from '../core/slide.js';
import { PhotoPicker } from '../photo-picker.js';

const MAX_PHOTOS = 300;

export function init() {
  const form = $('#config');
  const editId = new URLSearchParams(location.search).get('editar');
  const editing = getCart().items.find((i) => i.id === editId) || null;
  const chosen = {
    size: productBySlug(editing?.slug ?? $('#prints').dataset.slug),
    paper: editing?.paper ?? 'lustre',
    border: editing?.border ?? 'sin',
  };

  const picker = new PhotoPicker({
    max: MAX_PHOTOS,
    photos: editing?.photos,
    renderItem: renderPhoto,
    onChange: renderSummary,
  });

  function renderPhoto(photo) {
    const { width, height, frame } = chosen.size;
    const isLandscape = photo.land && (!frame || turnsFrame(chosen.size));
    const classes = [
      'photo-print',
      isLandscape ? 'is-landscape' : 'is-portrait',
      `paper-${chosen.paper}`,
      frame ? '' : `border-${chosen.border}`,
    ].join(' ');
    const name = esc(photo.name);
    return `
      <div class="photo" data-photo="${photo.id}">
        <div class="photo-stage">
          <div class="${classes}" style="aspect-ratio:${isLandscape ? `${height} / ${width}` : `${width} / ${height}`}"><img src="${esc(photo.src)}" alt="${name}"${frame ? ` style="${frameStyle(chosen.size, isLandscape)}"` : ''}></div>
          ${photo.status === 'error' ? '' : PhotoPicker.overlay(photo)}
          <button class="photo-remove" type="button" data-remove aria-label="Quitar ${name}">${icon('x')}</button>
        </div>
        ${photo.status === 'error' ? PhotoPicker.overlay(photo) : ''}
        <div class="photo-foot">
          <span class="photo-name" title="${name}">${name}</span>
          <span class="stepper">
            <button type="button" data-step="-1" aria-label="Una copia menos">${icon('minus')}</button>
            <input type="number" min="1" max="999" value="${photo.qty}" inputmode="numeric" aria-label="Copias de ${name}">
            <button type="button" data-step="1" aria-label="Una copia más">${icon('plus')}</button>
          </span>
        </div>
        ${isLowResolution(photo, chosen.size) ? `<p class="photo-warning">${icon('warning-circle')}<span>Puede salir borrosa. ${sizeAdvice(photo)}</span></p>` : ''}
      </div>`;
  }

  /* ---------- Tamaño elegido ---------- */
  let toggle = (el, open) => { el.hidden = !open; };   // al cargar, sin animación
  function renderSize() {
    const s = chosen.size;
    const canUseGloss = !s.lustreOnly;
    if (!canUseGloss) chosen.paper = 'lustre';
    form.elements.paper.value = chosen.paper;
    form.querySelector('[name="paper"][value="brillo"]').disabled = !canUseGloss;

    document.title = `${s.title} | ${shop.name}`;
    $('#p-title').textContent = s.title;
    $('.crumbs [aria-current]').textContent = s.name;
    $('#cfg-size-label').textContent = `${cm(s.width)} × ${cm(s.height)} cm`;
    $('#paper-note').textContent = canUseGloss ? '' : `Solo lustre en ${s.name}`;
    toggle($('#border-block'), !s.frame);
    toggle($('#ladder-block'), hasTiers());
    toggle = slide;
    $('#p-price').innerHTML = `${money(s.price)} <small>por copia</small>`;
    $('#p-from').textContent = hasTiers() ? `desde ${money(bestPrice(s))} pidiendo ${shop.tiers.at(-1).min} o más` : '';
    $('#p-badges').innerHTML = [
      s.pack > 1 && `<span class="badge badge-ink">Se venden de a ${s.pack}: ${money(s.price * s.pack)}</span>`,
      (s.readyHours || shop.readyText) && `<span class="badge">${icon('clock')}${s.readyHours ? `Listo en ${s.readyHours} hs` : esc(shop.readyText)}</span>`,
      hasTiers() && `<span class="badge badge-ok">${icon('tag')}Hasta ${maxPercent}% menos por cantidad</span>`,
    ].filter(Boolean).join('');
    renderSpecs(s);
  }

  const hasTiers = () => chosen.size.discount && shop.tiers.length > 0;

  function renderSpecs(s) {
    const image = s.frame ?? s;
    const resolution = (dpi) => `${pixelsFor(image.width, dpi)} × ${pixelsFor(image.height, dpi)} px`;
    $('#spec-list').innerHTML = [
      ['Medida', `${cm(s.width)} × ${cm(s.height)} cm`],
      ...(s.frame ? [['Imagen', `${cm(s.frame.width)} × ${cm(s.frame.height)} cm`]] : []),
      ['Resolución ideal', resolution(IDEAL_DPI)],
      ['Resolución mínima', resolution(MIN_DPI)],
      ['Papel', s.lustreOnly ? 'Fotográfico, lustre' : 'Fotográfico, brillo o lustre'],
      ['Terminación', s.frame ? 'Marco blanco' : 'Con o sin borde blanco'],
      ...(s.readyHours ? [['Listo en', `${s.readyHours} hs hábiles`]] : []),
    ].map(([name, value]) => `<div><dt>${name}</dt><dd>${value}</dd></div>`).join('');
    $('#other-sizes').innerHTML = sizes.filter((x) => x !== s).slice(0, 6)
      .map((x) => `<button type="button" class="badge" data-goto="${x.slug}">${esc(x.name)} · ${packPrice(x)}</button>`).join('');
  }

  /* ---------- Precio ---------- */
  function renderSummary() {
    const s = chosen.size;
    const count = picker.photos.length;
    const qty = picker.photos.reduce((sum, p) => sum + p.qty, 0);
    const inCart = getCart().items.filter((i) => i.slug === s.slug && i.paper === chosen.paper && i.id !== editId).reduce((sum, i) => sum + itemQty(i), 0);
    const tier = hasTiers() ? tierFor(qty + inCart, shop.tiers) : null;
    const gross = qty * s.price;
    const discount = Math.round(gross * (tier?.percent || 0) / 100);
    const missing = (s.pack - qty % s.pack) % s.pack;   // para completar de a 2 o de a 4

    $('#photo-count').textContent = count ? plural(count, 'foto', 'fotos') : '';
    $('#dropzone').classList.toggle('compact', count > 0);
    $('#dropzone h2').textContent = count ? 'Agregar más fotos' : 'Arrastrá tus fotos o tocá para elegirlas';
    $('#bulk-row').hidden = count === 0;
    if (hasTiers()) renderLadder(qty + inCart, inCart);

    $('#buy-sum').innerHTML = qty ? `
      <div class="r"><span>${plural(qty, 'copia', 'copias')} × ${money(s.price)}</span><span>${money(gross)}</span></div>
      ${discount ? `<div class="r saving"><span>Descuento ${tier.percent}%</span><span>- ${money(discount)}</span></div>` : ''}
      <div class="r total"><span>Total</span><span>${money(gross - discount)}</span></div>
      ${missing ? `<p class="pack-note">${icon('info')}Se venden de a ${s.pack}: sumá ${plural(missing, 'copia', 'copias')} más.</p>` : ''}
      ${resolutionWarning()}`
      : '<p class="muted">Subí al menos una foto para ver el precio.</p>';

    $('#add-btn').disabled = !picker.isReady || missing > 0;
    $('#add-btn span').textContent = picker.isUploading ? 'Subiendo fotos' : editing ? 'Guardar cambios' : 'Agregar al carrito';
  }

  /** El tamaño más grande en el que esa foto sale bien. */
  function sizeAdvice(photo) {
    const [best] = sizes.filter((s) => !s.frame && !isLowResolution(photo, s)).sort((a, b) => b.width * b.height - a.width * a.height);
    return best ? `Hasta ${esc(best.name)} sale bien.` : 'Si tenés la original, subila en mejor calidad.';
  }

  /** Avisa, pero deja comprar igual. */
  function resolutionWarning() {
    const low = picker.photos.filter((p) => isLowResolution(p, chosen.size));
    if (!low.length) return '';
    const total = picker.photos.length;
    const which = total === 1 ? 'Tu foto tiene' : low.length === 1 ? `Una de tus ${total} fotos tiene` : low.length === total ? 'Tus fotos tienen' : `${low.length} de tus ${total} fotos tienen`;
    const advice = low.length === 1 ? sizeAdvice(low[0]) : 'Debajo de cada una ves hasta qué tamaño sale bien.';
    return `<p class="design-warning">${icon('warning-circle')}<span>${which} poca resolución para ${esc(chosen.size.name)} y ${low.length === 1 ? 'puede salir borrosa' : 'pueden salir borrosas'}. ${advice}</span></p>`;
  }

  function renderLadder(total, inCart) {
    const { tiers } = shop;
    const top = tiers.at(-1).min;
    const next = nextTier(total, tiers);
    $('#disc-sub').textContent = `Se aplica solo, por copias ${chosen.size.name} en el mismo papel.`;
    $('#ladder').innerHTML = `<div class="dt-bar"><span class="dt-fill" style="width:${Math.min(total, top) / top * 100}%"></span></div>`
      + tiers.map((t) => `<span class="dt-mark${total >= t.min ? ' on' : ''}" style="left:${t.min / top * 100}%"><b>${t.percent}%</b><i class="dt-dot"></i><small>${t.min}+</small></span>`).join('');
    const have = `Llevás <b>${plural(total, 'copia', 'copias')}</b>${inCart ? ` (${inCart} ya en tu carrito)` : ''}.`;
    $('#ladder-note').innerHTML = !total ? `Desde ${next.min} copias pagás ${next.percent}% menos.`
      : next ? `${have} Sumá ${next.min - total} y pagás ${next.percent}% menos.`
        : `${have} <b>Tenés el descuento máximo.</b>`;
  }

  /* ---------- Eventos ---------- */
  function selectSize(slug) {
    chosen.size = productBySlug(slug);
    form.elements.size.value = slug;
    if (!editing) history.replaceState(null, '', url(chosen.size.path));
    renderSize();
    picker.render();
  }

  $('#size-chips').innerHTML = sizes.map((s) => `
    <label class="size-chip"><input type="radio" name="size" value="${s.slug}"><strong>${esc(s.name)}</strong><span>${packPrice(s)}</span></label>`).join('');

  form.addEventListener('change', (e) => {
    if (e.target.name === 'size') { selectSize(e.target.value); return; }
    chosen[e.target.name] = e.target.value;
    picker.render();
  });

  $('#other-sizes').addEventListener('click', (e) => {
    const button = e.target.closest('[data-goto]');
    if (!button) return;
    selectSize(button.dataset.goto);
    scrollTo({ top: 0, behavior: scrollBehavior() });
  });

  $('#clear-photos').addEventListener('click', () => picker.clear());

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    if ($('#add-btn').disabled) return;
    const cart = getCart();
    const item = {
      id: editing?.id ?? newItemId(),
      slug: chosen.size.slug,
      title: chosen.size.title,
      paper: chosen.paper,
      border: chosen.border,
      photos: picker.toCart(),
    };
    cart.items = editing ? cart.items.map((i) => (i.id === editing.id ? item : i)) : [...cart.items, item];
    saveCart(cart);
    if (editing) { location.href = url('/carrito'); return; }
    updateBadge(true);
    toast(`Agregaste ${plural(itemQty(item), 'copia', 'copias')} ${chosen.size.name} al carrito.`);
    picker.clear();
    showCartLink();
  });

  const showCartLink = () => {
    $('#go-cart').hidden = false;
    $('#go-cart').classList.replace('btn-ghost', 'btn-dark');
  };

  form.elements.size.value = chosen.size.slug;
  form.elements.border.value = chosen.border;
  renderSize();
  picker.render();
  if (getCart().items.length) $('#go-cart').hidden = false;
}
