/* Carrito: productos, entrega, cupón y total. */
import {
  BY_STORE, PICKUP, countLabel, dropUnavailable, getCart, itemDetails, priceCart, saveCart, totalsHTML, zonesFor,
} from '../cart.js';
import { post } from '../core/api.js';
import { $, esc, icon, money, plural, scrollBehavior, toast } from '../core/dom.js';
import { nextTier } from '../core/pricing.js';
import { productBySlug, shop, url, whatsappUrl } from '../core/shop.js';
import { openStoreClosed } from '../store-closed.js';

const root = $('#cart-root');
/** Mensajes de error que se muestran en el próximo dibujo. */
let errors = {};

/* ---------- Partes ---------- */
function hintHTML({ product, item, groupQty }, next) {
  const copies = plural(next.min - groupQty, 'copia', 'copias');
  return product.kind === 'print'
    ? `Con <b>${copies} ${esc(product.name)}</b> más en el mismo papel pasás a ${next.percent}% menos.`
    : `Con <b>${copies}</b> más${item.option ? ` de ${esc(item.option)}` : ''} pasás a ${next.percent}% menos.`;
}

function itemHTML(line) {
  const { item, product } = line;
  const isPrint = product.kind === 'print';
  const next = product.discount ? nextTier(line.groupQty, shop.tiers) : null;
  const isDesigned = item.model && item.model !== BY_STORE;
  const thumbs = isDesigned
    ? `<span class="tp tp-prod"><img src="${esc(item.photos[0].src)}" alt=""></span>`
    : item.photos.length
    ? item.photos.slice(0, 3).map((p) => `<span class="tp"><img src="${esc(p.src)}" alt=""></span>`).join('')
    : `<span class="tp tp-prod"><img src="${esc(product.image)}" alt=""></span>`;
  const tags = [...itemDetails(item, product).split(', '), !isDesigned && item.photos.length && plural(item.photos.length, 'foto', 'fotos'), item.note && `“${item.note}”`].filter(Boolean);
  const details = [
    [isPrint ? 'Copias' : 'Cantidad', line.qty],
    ['Precio por unidad', money(line.unit)],
    line.tier && ['Descuento', `${line.tier.percent}% (- ${money(line.discount)})`],
    product.readyHours && ['Listo en', `${product.readyHours} hs`],
  ].filter(Boolean);
  return `
    <article class="cart-item">
      <div class="ci-top">
        <div class="ci-thumb" aria-hidden="true">${thumbs}</div>
        <div>
          <div class="ci-title">
            <div>
              <h3><a href="${url(product.path)}">${esc(product.title)}</a></h3>
              <div class="ci-tags">${tags.map((t) => `<span class="badge">${esc(t)}</span>`).join('')}</div>
            </div>
            <div class="ci-total">${line.discount ? `<s>${money(line.gross)}</s>` : ''}<b>${money(line.total)}</b></div>
          </div>
        </div>
      </div>
      <dl class="ci-detail">${details.map(([name, value]) => `<div><dt>${name}</dt><dd>${value}</dd></div>`).join('')}</dl>
      <div class="ci-actions">
        <span class="ci-hint">${next ? hintHTML(line, next) : ''}</span>
        <span class="ci-btns">
          <a class="icon-btn" href="${url(product.path)}?editar=${item.id}">${icon('pencil-simple')}Editar</a>
          <button class="icon-btn danger" type="button" data-remove="${item.id}">${icon('trash')}Quitar</button>
        </span>
      </div>
    </article>`;
}

function minimumHTML(price) {
  if (!shop.minOrder || !price.usesMinimum) return '';
  const outside = [...new Set(price.lines.filter((l) => l.skipsMinimum).map((l) => l.product.title))].join(' ni ');
  if (!price.minimumAdjustment) return `<div class="min-ok">${icon('check-circle')}Superaste la compra mínima de ${money(shop.minOrder)}.</div>`;
  return `
    <div class="min-alert" role="status">
      <div class="ma-head">
        ${icon('warning-circle')}
        <div>
          <strong>La compra mínima es de ${money(shop.minOrder)}</strong>
          <p>${outside ? `Sin contar ${esc(outside)}, tus` : 'Tus'} productos suman ${money(price.countedTotal)}. Si no agregás nada más, se cobra igual ${money(shop.minOrder)}: te faltan ${money(price.minimumAdjustment)} para aprovecharlos.</p>
        </div>
      </div>
      <div class="min-bar" aria-hidden="true"><span style="width:${Math.min(100, Math.round(price.countedTotal / shop.minOrder * 100))}%"></span></div>
      <div><a class="btn btn-dark btn-sm" href="${url('/revelar')}">${icon('plus')}Agregar más fotos</a></div>
    </div>`;
}

const optionHTML = (cart, { id, iconName, name, detail, price }) => `
  <label class="opt-card">
    <input type="radio" name="zone" value="${id}" ${cart.zone === id ? 'checked' : ''}>
    <span class="radio" aria-hidden="true"></span>
    <i class="ph ph-${iconName} opt-icon" aria-hidden="true"></i>
    <span class="opt-body"><strong>${esc(name)}</strong><span>${esc(detail)}</span></span>
    <span class="opt-price">${id === PICKUP ? '' : money(price)}</span>
  </label>`;

function deliveryHTML(cart) {
  const zones = zonesFor(cart.zip);
  const pickup = { id: PICKUP, iconName: 'storefront', name: 'Retiro en sucursal', detail: `${shop.pickup.address}. ${shop.pickup.hours}.` };
  const help = !cart.zip ? 'Con tu código postal te mostramos los envíos y su precio.' : zones.length ? '' : `Todavía no enviamos a ese código postal. ${esc(shop.shippingOther)}`;
  return `
    <fieldset class="opt-group">
      <legend class="${shop.zones.length ? 'ship-legend' : 'sr-only'}">Lo retirás</legend>
      ${optionHTML(cart, pickup)}
      ${shop.urgent && cart.zone === PICKUP ? `
      <label class="check opt-sub">
        <input type="checkbox" name="urgent" ${cart.urgent ? 'checked' : ''}>
        <span><strong>Retiro urgente en ${esc(shop.urgent.time)}</strong> <span class="muted">(+ ${money(shop.urgent.price)})</span></span>
      </label>` : ''}
    </fieldset>
    ${shop.zones.length ? `
    <div class="ship-send">
      <h3 class="ship-legend">Te lo enviamos</h3>
      <form class="field" id="zip-form" novalidate>
        <label for="zip">Código postal</label>
        <div class="coupon-row">
          <input class="input" id="zip" name="zip" inputmode="numeric" autocomplete="postal-code" maxlength="8" placeholder="Ej: 9420" value="${esc(errors.zipValue ?? cart.zip)}" ${errors.zip ? 'aria-invalid="true"' : ''}>
          <button class="btn btn-ghost" type="submit">${cart.zip ? 'Cambiar' : 'Ver envíos'}</button>
        </div>
        <span class="field-error" role="alert" ${errors.zip ? '' : 'hidden'}>${esc(errors.zip)}</span>
        <span class="field-help">${help}</span>
      </form>
      ${zones.length ? `<fieldset class="opt-group"><legend class="sr-only">Envíos</legend>${zones.map((z) => optionHTML(cart, { ...z, iconName: 'truck' })).join('')}</fieldset>` : ''}
    </div>` : ''}`;
}

function couponHTML(cart) {
  if (cart.coupon) {
    return `<div class="coupon-on"><span>${icon('ticket')}${esc(cart.coupon.code)}: ${cart.coupon.percent}% de descuento</span><button class="link-btn" type="button" data-coupon-remove>Quitar</button></div>`;
  }
  return `
    <form class="field" id="coupon-form" novalidate>
      <label for="coupon">Código de descuento</label>
      <div class="coupon-row">
        <input class="input" id="coupon" name="coupon" autocomplete="off" maxlength="30" value="${esc(errors.couponValue)}" ${errors.coupon ? 'aria-invalid="true"' : ''}>
        <button class="btn btn-ghost" type="submit">Aplicar</button>
      </div>
      <span class="field-error" role="alert" ${errors.coupon ? '' : 'hidden'}>${esc(errors.coupon)}</span>
    </form>`;
}

const emptyHTML = () => `
  <div class="empty cart-empty">
    <div class="print" aria-hidden="true">${icon('image')}</div>
    <h2>Tu carrito está vacío</h2>
    <p>Subí tus fotos, elegí el tamaño y acá vas a ver el detalle y el precio final.</p>
    <a class="btn btn-primary" href="${url('/revelar')}">${icon('upload-simple')}Subir fotos</a>
  </div>`;

/** Botón para seguir: si falta elegir la entrega, lleva hasta ahí. */
function continueHTML(cart, label, missingLabel, classes = '') {
  if (!shop.storeOpen) return `<button class="btn btn-primary ${classes}" type="button" data-store-closed>Pedidos en pausa</button>`;
  return cart.zone
    ? `<a class="btn btn-primary ${classes}" href="${url('/datos')}">${label}</a>`
    : `<button class="btn btn-primary ${classes}" type="button" data-need-zone>${missingLabel}</button>`;
}

/* ---------- Dibujo ---------- */
function render() {
  const cart = getCart();
  document.body.classList.toggle('has-paybar', cart.items.length > 0);
  if (!cart.items.length) { root.innerHTML = emptyHTML(); return; }
  const price = priceCart(cart);
  const minimum = minimumHTML(price);
  const whatsapp = whatsappUrl('Hola, tengo una duda con mi pedido.');
  root.innerHTML = `
    <div class="co-grid">
      <div>
        ${minimum ? `<section class="co-section" aria-label="Compra mínima">${minimum}</section>` : ''}
        <section class="co-section" aria-labelledby="h-items">
          <h2 id="h-items">Productos <span class="muted">${countLabel(cart)}</span></h2>
          <div>${price.lines.map(itemHTML).join('')}</div>
          <div><a class="btn btn-ghost btn-sm" href="${url('/revelar')}">${icon('plus')}Agregar otro tamaño</a></div>
        </section>
        <section class="co-section" aria-labelledby="h-ship" id="envio">
          <h2 id="h-ship">${shop.zones.length ? `${icon('truck')}¿Cómo lo recibís?` : `${icon('storefront')}Dónde lo retirás`}</h2>
          ${deliveryHTML(cart)}
        </section>
        <section class="co-section" aria-labelledby="h-coupon">
          <h2 id="h-coupon">${icon('ticket')}Cupón de descuento</h2>
          ${couponHTML(cart)}
        </section>
      </div>
      <aside class="co-side">
        <div class="summary">
          <h2>Resumen</h2>
          ${totalsHTML(cart, price)}
          ${continueHTML(cart, 'Continuar con tus datos', 'Continuar con tus datos', 'btn-block')}
          ${shop.storeOpen ? '' : '<p class="field-help">En este momento no estamos recibiendo pedidos por la web.</p>'}
        </div>
        ${whatsapp ? `<div class="side-trust"><div><i class="i-wa" aria-hidden="true"></i>¿Dudas? <a href="${esc(whatsapp)}" target="_blank" rel="noopener">Escribinos por WhatsApp</a></div></div>` : ''}
      </aside>
    </div>
    <div class="paybar">
      <div><small>Total</small><b>${money(price.total)}</b></div>
      ${continueHTML(cart, 'Continuar', 'Elegir entrega')}
    </div>`;
}

/** Cambia el carrito, redibuja sin mover la página y devuelve el foco. */
function update(change, focusSelector = '') {
  const cart = getCart();
  change(cart);
  saveCart(cart);
  const y = scrollY;
  render();
  scrollTo(0, y);
  if (focusSelector) $(focusSelector, root)?.focus({ preventScroll: true });
  errors = {};
}
const showError = (values, focusSelector) => { errors = values; update(() => {}, focusSelector); };

/* ---------- Eventos ---------- */
function onClick(e) {
  const remove = e.target.closest('[data-remove]');
  if (remove) {
    update((cart) => { cart.items = cart.items.filter((i) => i.id !== remove.dataset.remove); });
    toast('Quitaste el producto del carrito.', 'info');
  } else if (e.target.closest('[data-coupon-remove]')) {
    update((cart) => { cart.coupon = null; }, '#coupon');
  } else if (e.target.closest('[data-store-closed]')) {
    openStoreClosed();
  } else if (e.target.closest('[data-need-zone]')) {
    $('#envio').scrollIntoView({ behavior: scrollBehavior(), block: 'start' });
    toast('Elegí cómo recibir tu pedido.', 'error');
  }
}

function onChange(e) {
  const { name, value, checked } = e.target;
  if (name === 'zone') update((cart) => { cart.zone = value; }, `[name="zone"][value="${value}"]`);
  if (name === 'urgent') update((cart) => { cart.urgent = checked; }, '[name="urgent"]');
}

/** Acepta 9410 y también V9410ABC. */
const parseZip = (text) => text.toUpperCase().replace(/\s/g, '').match(/^[A-Z]?([1-9]\d{3})(?:[A-Z]{3})?$/)?.[1];

async function onSubmit(e) {
  e.preventDefault();
  if (e.target.id === 'zip-form') {
    const text = e.target.elements.zip.value.trim();
    const zip = parseZip(text);
    if (!zip) { showError({ zip: 'Revisá el código postal: son 4 números, como 9420.', zipValue: text }, '#zip'); return; }
    const [zone] = zonesFor(zip);
    update((cart) => { cart.zip = zip; }, zone ? `[name="zone"][value="${zone.id}"]` : '#zip');
    return;
  }
  const code = e.target.elements.coupon.value.trim();
  if (!code) { showError({ coupon: 'Escribí un código.' }, '#coupon'); return; }
  try {
    const coupon = await post('/api/cupon', { code });
    update((cart) => { cart.coupon = coupon; }, '[data-coupon-remove]');
    toast(`Aplicaste el cupón ${coupon.code}.`);
  } catch (error) {
    showError({ coupon: error.message, couponValue: code }, '#coupon');
  }
}

/** Las fotos se guardan unos días: si el carrito es viejo, saca las que ya no están. */
async function dropExpiredPhotos() {
  const tokens = getCart().items.flatMap((i) => i.photos.map((p) => p.token));
  if (!tokens.length) return;
  const available = new Set((await post('/api/fotos/vigentes', { tokens })).tokens);
  const missing = tokens.filter((t) => !available.has(t)).length;
  if (!missing) return;
  update((cart) => {
    cart.items = cart.items.flatMap((item) => {
      const photos = item.photos.filter((p) => available.has(p.token));
      if (photos.length === item.photos.length) return [item];
      // Un producto que lleva una cantidad fija de fotos no sirve incompleto.
      // Tampoco un tamaño que se vende de a 2 o de a 4 si quedan copias sueltas.
      const product = productBySlug(item.slug);
      const isUseful = photos.length > 0 && product.photoMode === 'each' && photos.reduce((sum, p) => sum + p.qty, 0) % product.pack === 0;
      return isUseful ? [{ ...item, photos }] : [];
    });
  });
  toast('Algunas fotos de tu carrito vencieron y las quitamos. Subilas de nuevo.', 'error');
}

export function init() {
  const removed = dropUnavailable();
  if (removed.length) toast(`Cambió o ya no está a la venta: ${removed.join(', ')}.`, 'error');
  root.addEventListener('click', onClick);
  root.addEventListener('change', onChange);
  root.addEventListener('submit', onSubmit);
  render();
  if (location.hash === '#envio') $('#envio')?.scrollIntoView();
  dropExpiredPhotos().catch(() => { /* sin conexión: el servidor lo controla al confirmar */ });
}
