/* Datos que el servidor deja en la página (src/Services/ShopData.php). */
import { money } from './dom.js';

export const shop = JSON.parse(document.getElementById('shop-data').textContent);

export const url = (path) => shop.base + path;

const bySlug = new Map((shop.products || []).map((p) => [p.slug, p]));
export const productBySlug = (slug) => bySlug.get(slug) || null;

/** Tamaños de copia, de menor a mayor. */
export const sizes = (shop.sizes || []).map(productBySlug);

export const maxPercent = Math.max(0, ...(shop.tiers || []).map((t) => t.percent));
export const bestPrice = (product) => (product.discount ? Math.round(product.price * (1 - maxPercent / 100)) : product.price);

export const PAPERS = { lustre: 'Lustre', brillo: 'Brillo' };
export const BORDERS = { sin: 'Sin borde', con: 'Con borde blanco' };
export const borderName = (product, border) => (product.frame ? 'Con marco blanco' : BORDERS[border]);

/** 8.8 => "8,8" */
export const cm = (n) => n.toLocaleString('es-AR');
/** Precio de lo mínimo que se puede comprar: "$ 3.000 x 2" si se vende de a 2. */
export const packPrice = (product) => money(product.price * product.pack) + (product.pack > 1 ? ` x ${product.pack}` : '');

/** Las fotos con marco (Polaroid, Fuji Instant) tienen una ventana; si no es cuadrada, una foto apaisada va con el marco girado. */
export const turnsFrame = ({ frame }) => frame.width !== frame.height;
/** Ubica la imagen en la ventana del marco: margen igual arriba y a los costados, y más ancho abajo. */
export function frameStyle({ width, height, frame }, turned = false) {
  const margin = (width - frame.width) / 2;
  const [w, h, fw, fh] = turned ? [height, width, frame.height, frame.width] : [width, height, frame.width, frame.height];
  const percent = (part, total) => `${(part / total * 100).toFixed(2)}%`;
  return `position:absolute;left:${percent(margin, w)};top:${percent(margin, h)};width:${percent(fw, w)};height:${percent(fh, h)}`;
}

export const whatsappUrl = (text) => shop.whatsapp && `${shop.whatsapp}?text=${encodeURIComponent(text)}`;
