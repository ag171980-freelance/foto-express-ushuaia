/* Precio del carrito mientras se arma. El total que vale es el del servidor
   (src/Services/PriceCalculator.php): si se cambia una cuenta, hay que cambiar las dos.
   No usa nada de la página, así se puede probar solo (tests/). */
const percentOf = (amount, percent) => Math.round(amount * percent / 100);

/** Descuento por cantidad que corresponde, o null. */
export const tierFor = (qty, tiers) => tiers.filter((t) => qty >= t.min).at(-1) || null;
/** Próximo descuento al que se puede llegar, o null. */
export const nextTier = (qty, tiers) => tiers.find((t) => qty < t.min) || null;

/** lines: [{ group, unit, qty, discount, skipsMinimum }] con group = tamaño y papel, y discount = usa descuento por cantidad. */
export function calculate(lines, { tiers, minOrder, couponPercent = 0, shipping = 0, urgent = 0 }) {
  const qtyByGroup = {};
  lines.forEach((l) => { qtyByGroup[l.group] = (qtyByGroup[l.group] || 0) + l.qty; });

  const priced = lines.map((l) => {
    const tier = l.discount ? tierFor(qtyByGroup[l.group], tiers) : null;
    const gross = l.unit * l.qty;
    const discount = percentOf(gross, tier?.percent || 0);
    return { ...l, tier, groupQty: qtyByGroup[l.group], gross, discount, total: gross - discount };
  });

  const sum = (key) => priced.reduce((total, l) => total + l[key], 0);
  const subtotal = sum('gross');
  const volumeDiscount = sum('discount');
  const couponDiscount = percentOf(subtotal - volumeDiscount, couponPercent);
  const products = subtotal - volumeDiscount - couponDiscount;
  // La compra mínima mira solo los productos que cuentan para ella.
  const counted = priced.filter((l) => !l.skipsMinimum);
  const countedNet = counted.reduce((total, l) => total + l.total, 0);
  const countedTotal = countedNet - percentOf(countedNet, couponPercent);
  const minimumAdjustment = counted.length ? Math.max(0, minOrder - countedTotal) : 0;
  return {
    lines: priced, subtotal, volumeDiscount, couponDiscount, products, minimumAdjustment, shipping, urgent,
    countedTotal, usesMinimum: counted.length > 0,
    total: products + minimumAdjustment + shipping + urgent,
  };
}
