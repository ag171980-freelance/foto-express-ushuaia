/* Paso "Pago": elige cómo pagar y confirma el pedido. */
import { PICKUP, clearCart, getCart, priceCart, selectedZone, summaryHTML } from '../cart.js';
import { post } from '../core/api.js';
import { $, esc, money } from '../core/dom.js';
import { isEmail, setFieldError } from '../core/forms.js';
import { shop, url } from '../core/shop.js';
import { session } from '../core/storage.js';

const ONLINE = 'mercadopago';

/** Solo lo que el servidor necesita: los precios los pone él. */
const toOrderItem = ({ slug, qty, option, paper, border, note, model, photos }) => ({
  slug, qty, option, paper, border, note, model, photos: photos.map((p) => ({ token: p.token, qty: p.qty })),
});

export function init() {
  const cart = getCart();
  const buyer = session.get('buyer');
  if (!cart.items.length || !cart.zone) { location.replace(url('/carrito')); return; }
  if (!buyer) { location.replace(url('/datos')); return; }

  const isPickup = cart.zone === PICKUP;
  const price = priceCart(cart);
  const button = $('#confirm-btn');
  let payment = null;

  function renderOptions() {
    $('#pay-options').innerHTML = '<legend class="sr-only">Forma de pago</legend>' + shop.payments.map((p) => {
      const disabled = p.pickupOnly && !isPickup;
      return `
        <label class="opt-card">
          <input type="radio" name="payment" value="${p.id}" ${disabled ? 'disabled' : ''}>
          <span class="radio" aria-hidden="true"></span>
          ${p.image ? `<img class="opt-logo" src="${p.image}" alt="" width="30" height="28">` : `<i class="ph ph-${p.icon} opt-icon" aria-hidden="true"></i>`}
          <span class="opt-body"><strong>${esc(p.name)}</strong><span>${disabled ? 'Solo si retirás en sucursal.' : esc(p.detail)}</span></span>
        </label>`;
    }).join('');
  }

  function renderRecap() {
    const zone = selectedZone(cart);
    const place = isPickup
      ? `Retiro en sucursal${cart.urgent ? `, urgente en ${esc(shop.urgent.time)}` : ''}<br>${esc(shop.pickup.address)}`
      : `${esc(zone.name)}<br>${esc([buyer.address, buyer.city, buyer.province, cart.zip].join(', '))}`;
    $('#recap').innerHTML = `
      <div class="recap">
        <div class="recap-head"><span>Datos</span><a href="${url('/datos')}">Cambiar</a></div>
        <p>${esc(buyer.first_name)} ${esc(buyer.last_name)}<br>DNI ${esc(buyer.dni)}<br>${esc(buyer.phone)}${buyer.email ? '<br>' + esc(buyer.email) : ''}</p>
      </div>
      <div class="recap">
        <div class="recap-head"><span>Entrega</span><a href="${url('/carrito')}#envio">Cambiar</a></div>
        <p>${place}</p>
      </div>`;
  }

  /** Mercado Pago necesita un correo: si no lo dejó en sus datos, se pide acá. */
  const emailInput = $('#f-pay-email');
  const needsEmail = () => payment === ONLINE && !isEmail(buyer.email ?? '');

  function setBusy(busy) {
    button.disabled = busy;
    button.innerHTML = busy
      ? '<span class="btn-spin" aria-hidden="true"></span>Confirmando'
      : `<span class="btn-pay">${payment === ONLINE ? 'Ir a pagar' : 'Confirmar pedido <span class="nw">de'} <b>${money(price.total)}</b>${payment === ONLINE ? '' : '</span>'}</span>`;
  }

  function showError(message) {
    $('#pay-error').textContent = message;
    $('#pay-error').hidden = !message;
  }

  $('#pay-options').addEventListener('change', (e) => {
    payment = e.target.value;
    showError('');
    $('#pay-email').hidden = !needsEmail();
    if (!button.disabled) setBusy(false);
  });
  emailInput.addEventListener('input', () => setFieldError(emailInput, ''));
  // Si vuelve atrás desde Mercado Pago, el navegador puede mostrar esta página como la dejó: va a la del pedido.
  addEventListener('pageshow', (e) => { if (e.persisted && !getCart().items.length) location.reload(); });

  $('#pay-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!payment) {
      showError('Elegí una forma de pago.');
      $('#pay-options input:not(:disabled)')?.focus();
      return;
    }
    const data = { ...buyer };
    if (needsEmail()) {
      data.email = emailInput.value.trim();
      if (!isEmail(data.email)) {
        setFieldError(emailInput, data.email ? 'Revisá el correo: parece incompleto.' : 'Escribí tu correo.');
        emailInput.focus();
        return;
      }
    }
    setBusy(true);
    try {
      const { redirect, pay } = await post('/api/pedidos', {
        items: cart.items.map(toOrderItem),
        delivery: { zone: cart.zone, zip: cart.zip, urgent: cart.urgent },
        coupon: cart.coupon?.code ?? '',
        buyer: data,
        payment,
        total: price.total,
      });
      clearCart();
      if (pay) {
        history.replaceState(null, '', redirect);   // "atrás" desde Mercado Pago muestra el pedido, no un carrito vacío
        location.href = pay;
      } else {
        location.replace(redirect);
      }
    } catch (error) {
      setBusy(false);
      showError(error.message);
      $('#pay-error').scrollIntoView({ block: 'center' });
    }
  });

  $('#side-summary').innerHTML = summaryHTML(cart, price);
  renderOptions();
  renderRecap();
  setBusy(false);
  if (!shop.storeOpen) {
    button.disabled = true;
    showError('En este momento no estamos recibiendo pedidos por la web.');
  }
}
