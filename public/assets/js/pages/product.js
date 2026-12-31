/* Página de producto: galería, opciones, fotos y cantidad. */
import { getCart, newItemId, saveCart, unitPrice, updateBadge } from '../cart.js';
import { $, $$, clamp, esc, icon, lcFirst, money, plural, toast } from '../core/dom.js';
import { calculate } from '../core/pricing.js';
import { productBySlug, shop, url } from '../core/shop.js';
import { Designer } from '../designer.js';
import { PhotoPicker } from '../photo-picker.js';

const MAX_UNITS = 99;
const MAX_PHOTOS = 100;

export function init() {
  const product = productBySlug($('#product').dataset.slug);
  const form = $('#pd-form');
  const editId = new URLSearchParams(location.search).get('editar');
  const editing = getCart().items.find((i) => i.id === editId && i.slug === product.slug) || null;
  const isEach = product.photoMode === 'each';
  const perUnit = product.photoMode === 'fixed' ? product.photosPerUnit : 0;
  let designer = null;
  let isSaving = false;
  let qty = editing?.qty ?? 1;

  const picker = product.photoMode === 'none' ? null : new PhotoPicker({
    max: perUnit || MAX_PHOTOS,
    photos: editing && product.design ? editing.photos.slice(-1) : editing?.photos,   // la última es la original; el diseño se arma de nuevo
    renderItem: renderPhoto,
    onChange: renderSummary,
  });

  function renderPhoto(photo) {
    const name = esc(photo.name);
    return `
      <div class="pd-photo" data-photo="${photo.id}">
        <img src="${esc(photo.src)}" alt="">
        <span class="photo-name" title="${name}">${name}</span>
        ${isEach ? `
        <span class="stepper">
          <button type="button" data-step="-1" aria-label="Una menos de ${name}">${icon('minus')}</button>
          <input type="number" min="1" max="999" value="${photo.qty}" inputmode="numeric" aria-label="Cantidad de ${name}">
          <button type="button" data-step="1" aria-label="Una más de ${name}">${icon('plus')}</button>
        </span>` : ''}
        <button class="pd-photo-rm" type="button" data-remove aria-label="Quitar ${name}">${icon('x')}</button>
        ${PhotoPicker.overlay(photo)}
      </div>`;
  }

  const option = () => form.elements.option?.value ?? '';
  const units = () => (isEach ? picker.photos.reduce((sum, p) => sum + p.qty, 0) : qty);
  const missingPhotos = () => {
    if (!picker) return 0;
    return perUnit ? perUnit - picker.photos.length : Number(picker.photos.length === 0);
  };

  function renderSummary() {
    designer?.setPhoto(picker.photos[0] ?? null);
    const unit = unitPrice(product, option());
    const missing = missingPhotos();
    const [line] = calculate([{ group: '', unit, qty: units(), discount: product.discount }], { tiers: shop.tiers, minOrder: 0 }).lines;
    const canAdd = !missing && (!picker || picker.isReady) && (!designer || designer.isReady) && !isSaving;
    $('#pd-price').textContent = money(unit);
    if (product.options.length) $('#pd-opt-value').textContent = option();
    if (picker) renderPhotoCount();
    $('#buy-sum').innerHTML = missing
      ? `<p class="muted">${perUnit === 1 ? 'Subí tu foto para ver el total.' : perUnit ? `Subí ${plural(missing, 'foto', 'fotos')}${missing < perUnit ? ' más' : ''} para ver el total.` : 'Subí al menos una foto para ver el total.'}</p>`
      : `<div class="r"><span>${units()} × ${money(unit)}</span><span>${money(line.gross)}</span></div>
         ${line.discount ? `<div class="r"><span>${line.tier.percent}% por cantidad</span><span>- ${money(line.discount)}</span></div>` : ''}
         <div class="r total"><span>Total</span><span>${money(line.total)}</span></div>`;
    $('#add-btn').disabled = !canAdd;
    $('#add-btn span').textContent = isSaving ? 'Guardando el diseño' : picker?.isUploading ? `Subiendo ${perUnit === 1 ? 'la foto' : 'fotos'}` : editing ? 'Guardar cambios' : 'Agregar al carrito';
  }

  function renderPhotoCount() {
    const count = picker.photos.length;
    $('#photo-count').textContent = perUnit === 1 ? '' : perUnit ? `${count} de ${perUnit}` : count ? plural(count, 'foto', 'fotos') : '';
    $('#dropzone').hidden = perUnit > 0 && count >= perUnit;
    $('#dropzone h2').textContent = count ? 'Agregar otra foto' : perUnit === 1 ? 'Elegir foto' : 'Elegir fotos';
  }

  function setQty(value) {
    qty = clamp(value, 1, MAX_UNITS);
    $('#qty').value = qty;
    renderSummary();
  }

  /* ---------- Galería ---------- */
  $('#pd-thumbs')?.addEventListener('click', (e) => {
    const thumb = e.target.closest('[data-src]');
    if (!thumb) return;
    $('#pd-main-img').src = thumb.dataset.src;
    $$('#pd-thumbs button').forEach((b) => b.setAttribute('aria-pressed', String(b === thumb)));
  });

  /* ---------- Formulario ---------- */
  form.addEventListener('change', (e) => { if (e.target.name === 'option') { renderSummary(); designer?.refresh(); } });
  form.elements.note?.addEventListener('input', () => {
    designer?.lookAtText();
    designer?.refresh();
  });
  $('.pd-qty')?.addEventListener('click', (e) => {
    const button = e.target.closest('[data-qty]');
    if (button) setQty(qty + Number(button.dataset.qty));
  });
  $('#qty')?.addEventListener('change', (e) => setQty(parseInt(e.target.value, 10) || 1));

  /** Las fotos del renglón. Con un diseño armado acá, primero va el archivo para imprimir y después la foto original. */
  async function photosForCart() {
    const photos = picker?.toCart() ?? [];
    if (!designer || designer.isByStore) return photos;
    return [await designer.save('diseño-para-imprimir.jpg'), ...photos];
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if ($('#add-btn').disabled) return;
    let photos;
    isSaving = Boolean(designer);
    form.inert = isSaving;   // que no cambie nada mientras se guarda
    renderSummary();
    try {
      photos = await photosForCart();
    } catch (error) {
      toast(error.message, 'error');
      return;
    } finally {
      isSaving = false;
      form.inert = false;
      renderSummary();
    }
    const cart = getCart();
    const item = {
      id: editing?.id ?? newItemId(), slug: product.slug, title: product.title, option: option(), qty, photos,
      note: form.elements.note?.value.trim() ?? '',
      ...(designer && { model: designer.modelId, crop: designer.isByStore ? undefined : { ...designer.crop } }),
    };
    const added = units();
    // El mismo producto sin fotos y con la misma opción se suma al renglón que ya está.
    const same = !editing && !picker && cart.items.find((i) => i.slug === item.slug && i.option === item.option && (i.note ?? '') === item.note);
    if (same) same.qty = Math.min(MAX_UNITS, same.qty + qty);
    else cart.items = editing ? cart.items.map((i) => (i.id === editing.id ? item : i)) : [...cart.items, item];
    saveCart(cart);
    if (editing) { location.href = url('/carrito'); return; }

    updateBadge(true);
    toast(`Agregaste ${added} × ${product.title}${item.option ? ` (${lcFirst(item.option)})` : ''} al carrito.`);
    if (form.elements.note) form.elements.note.value = '';
    picker?.clear();
    if (!isEach) setQty(1);
    $('#go-cart').hidden = false;
    $('#go-cart').classList.replace('btn-ghost', 'btn-dark');
  });

  if (editing?.option) form.elements.option.value = editing.option;
  if (editing?.note && form.elements.note) form.elements.note.value = editing.note;
  if (!isEach) $('#qty').value = qty;
  if (product.design) {
    designer = new Designer({
      design: product.design,
      getText: () => form.elements.note?.value.trim() ?? '',
      getOption: option,
      onChange: renderSummary,
      editing,
    });
  }
  if (picker) picker.render();
  else renderSummary();
  if (getCart().items.length) $('#go-cart').hidden = false;
}
