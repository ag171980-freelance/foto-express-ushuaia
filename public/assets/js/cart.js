/* Carrito: vive en el navegador hasta que se confirma el pedido.
   Guarda qué se eligió, nunca precios: siempre salen del catálogo actual. */
import { calculate } from './core/pricing.js';
import { $$, esc, lcFirst, money, plural, prefersReduced } from './core/dom.js';
import { PAPERS, borderName, productBySlug, shop } from './core/shop.js';
import { local } from './core/storage.js';

/** Modelo que se guarda cuando el diseño lo arma el local. */
export const BY_STORE = 'local';
export const PICKUP = 'retiro';
const EMPTY = { items: [], coupon: null, zone: null, zip: '', urgent: false };

export const zonesFor = (zip) => (zip ? shop.zones.filter((z) => +zip >= z.from && +zip <= z.to) : []);

export function getCart() {
  const cart = { ...EMPTY, ...local.get('cart', {}) };
  const isValidZone = cart.zone === PICKUP || zonesFor(cart.zip).some((z) => z.id === cart.zone);
  if (!isValidZone) cart.zone = shop.zones?.length === 0 ? PICKUP : null;   // sin envíos, el retiro es la única opción
  if (cart.zone !== PICKUP || !shop.urgent) cart.urgent = false;
  return cart;
}

export function saveCart(cart) {
  // units queda anotado para el contador del encabezado.
  local.set('cart', { ...cart, items: cart.items.map((item) => ({ ...item, units: itemQty(item) })) });
  updateBadge();
}

export function clearCart() {
  local.remove('cart');
  updateBadge();
}

export const newItemId = () => 'i' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6);

/** Nombre del diseño elegido, o vacío si el producto no se diseña en la web o ese modelo ya no está. */
export function designName(item, product) {
  if (!product.design || !item.model) return '';
  if (item.model === BY_STORE) return 'a cargo del local';
  return product.design.models.find((m) => m.id === item.model)?.name ?? '';
}

/** Quita lo que ya no se vende. Devuelve los nombres de lo que se sacó. */
export function dropUnavailable() {
  const cart = getCart();
  const removed = [];
  let changed = false;
  cart.items = cart.items.filter((item) => {
    const product = productBySlug(item.slug);
    const isDesignOk = product?.design ? designName(item, product) !== '' : !item?.model;
    const ok = product && isDesignOk && (!product.options.length || product.options.some((o) => o.label === item.option));
    if (!ok) removed.push(item.title);
    else if (product.kind === 'print' && item.paper !== 'lustre' && (product.lustreOnly || !PAPERS[item.paper])) {
      item.paper = 'lustre';
      changed = true;
    }
    return ok;
  });
  if (removed.length || changed) saveCart(cart);
  return removed;
}

/** Con una foto por unidad, la cantidad es la suma de copias; si no, la que se eligió. */
export const itemQty = (item) => (productBySlug(item.slug)?.photoMode === 'each'
  ? item.photos.reduce((sum, p) => sum + p.qty, 0)
  : item.qty);

export const unitPrice = (product, option) => product.options.find((o) => o.label === option)?.price ?? product.price;

export const selectedZone = (cart) => shop.zones.find((z) => z.id === cart.zone) || null;

export function priceCart(cart) {
  const lines = cart.items.map((item) => {
    const product = productBySlug(item.slug);
    return { item, product, group: `${item.slug}|${item.paper ?? item.option ?? ''}`, unit: unitPrice(product, item.option), qty: itemQty(item), discount: product.discount, skipsMinimum: product.skipsMinimum };
  });
  return calculate(lines, {
    tiers: shop.tiers,
    minOrder: shop.minOrder,
    couponPercent: cart.coupon?.percent || 0,
    shipping: selectedZone(cart)?.price || 0,
    urgent: cart.urgent ? shop.urgent.price : 0,
  });
}

/** "24 copias y 2 productos" */
export function countLabel(cart) {
  const count = (isPrint) => cart.items
    .filter((i) => (productBySlug(i.slug).kind === 'print') === isPrint)
    .reduce((sum, i) => sum + itemQty(i), 0);
  const copies = count(true);
  const products = count(false);
  return [copies && plural(copies, 'copia', 'copias'), products && plural(products, 'producto', 'productos')].filter(Boolean).join(' y ');
}

/** "Lustre, sin borde", "Negro" o "Blanca, diseño Corazón" */
export function itemDetails(item, product) {
  const design = designName(item, product);
  if (design) return [item.option, `diseño ${design}`].filter(Boolean).join(', ');
  return product.kind === 'print' ? `${PAPERS[item.paper]}, ${lcFirst(borderName(product, item.border))}` : item.option || '';
}

export function updateBadge(bump = false) {
  // El contador se ve en todas las páginas, también donde no se carga el catálogo.
  const n = (local.get('cart', EMPTY).items || []).reduce((sum, item) => sum + (item.units || 0), 0);
  $$('[data-cart-count]').forEach((badge) => {
    badge.textContent = n > 99 ? '99+' : n;
    badge.hidden = n === 0;
    if (bump && !prefersReduced()) {
      badge.classList.remove('bump');
      void badge.offsetWidth;   // reinicia la animación
      badge.classList.add('bump');
    }
  });
}

/* ---------- Resumen de totales: carrito, datos y pago ---------- */
const row = (label, value, cls = '') => `<div class="sum-row ${cls}"><dt>${label}</dt><dd>${value}</dd></div>`;

export function totalsHTML(cart, price) {
  return `
    <dl class="sum-list">
      ${row('Productos', money(price.subtotal))}
      ${price.volumeDiscount ? row('Descuento por cantidad', '- ' + money(price.volumeDiscount), 'is-saving') : ''}
      ${price.couponDiscount ? row(`Cupón ${esc(cart.coupon.code)}`, '- ' + money(price.couponDiscount), 'is-saving') : ''}
      ${price.minimumAdjustment ? row('Ajuste a compra mínima', money(price.minimumAdjustment), 'is-adjust') : ''}
      ${price.urgent ? row(`Retiro urgente ${esc(shop.urgent.time)}`, money(price.urgent)) : ''}
      ${cart.zone === PICKUP ? row('Entrega', 'Retiro en sucursal') : row('Envío', !cart.zone ? '<span class="muted">A elegir</span>' : money(price.shipping))}
      ${row('Total', money(price.total), 'sum-total')}
    </dl>`;
}

export function summaryHTML(cart, price) {
  return `
    <div class="sum-head"><h2>Tu pedido</h2><a href="${shop.base}/carrito">Editar</a></div>
    <div class="sum-mini">
      ${price.lines.map((l) => {
        const details = itemDetails(l.item, l.product);
        return `<div class="r"><span>${l.qty} × ${esc(l.product.title)}${details ? ', ' + esc(lcFirst(details)) : ''}</span><span>${money(l.total)}</span></div>`;
      }).join('')}
    </div>
    ${totalsHTML(cart, price)}`;
}
