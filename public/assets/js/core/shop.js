/* Datos que el servidor deja en la página (src/Services/ShopData.php). */
export const shop = JSON.parse(document.getElementById('shop-data').textContent);

export const url = (path) => shop.base + path;

const bySlug = new Map((shop.products || []).map((p) => [p.slug, p]));
export const productBySlug = (slug) => bySlug.get(slug) || null;

/** Tamaños de copia, de menor a mayor. */
export const sizes = (shop.sizes || []).map(productBySlug);

export const maxPercent = Math.max(0, ...(shop.tiers || []).map((t) => t.percent));
export const bestPrice = (product) => (product.discount ? Math.round(product.price * (1 - maxPercent / 100)) : product.price);

export const PAPERS = { brillo: 'Brillo', mate: 'Mate' };
export const BORDERS = { sin: 'Sin borde', con: 'Con borde blanco' };
export const borderName = (product, border) => (product.polaroid ? 'Marco Polaroid' : BORDERS[border]);

export const whatsappUrl = (text) => shop.whatsapp && `${shop.whatsapp}?text=${encodeURIComponent(text)}`;
