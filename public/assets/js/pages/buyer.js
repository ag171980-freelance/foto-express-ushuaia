/* Paso "Tus datos". Se guardan solo hasta cerrar la pestaña. */
import { PICKUP, getCart, priceCart, selectedZone, summaryHTML, dropUnavailable } from '../cart.js';
import { $, esc, lcFirst } from '../core/dom.js';
import { clearErrorsOnInput, isDni, isEmail, isPhone, validate } from '../core/forms.js';
import { shop, url } from '../core/shop.js';
import { session } from '../core/storage.js';

export function init() {
  dropUnavailable();
  const cart = getCart();
  if (!cart.items.length || !cart.zone) { location.replace(url('/carrito')); return; }

  const form = $('#buyer');
  const isPickup = cart.zone === PICKUP;
  const change = `<a href="${url('/carrito')}#envio">Cambiar</a>`;
  $('#side-summary').innerHTML = summaryHTML(cart, priceCart(cart));

  Object.entries(session.get('buyer', {})).forEach(([name, value]) => { if (form.elements[name]) form.elements[name].value = value; });
  if (isPickup) {
    $('#h-address span').textContent = 'Retiro en sucursal';
    $('#address-note').innerHTML = `Lo retirás en <b>${esc(shop.pickup.address)}</b>, ${esc(lcFirst(shop.pickup.hours))}${cart.urgent ? `, con retiro urgente en ${esc(shop.urgent.time)}` : ''}. ${change}`;
  } else {
    $('#h-address span').textContent = 'Dirección de entrega';
    $('#address-note').innerHTML = `Elegiste ${esc(selectedZone(cart).name)}. ${change}`;
    $('#address-fields').hidden = false;
    form.elements.zip.value = cart.zip;
  }

  const required = (message) => (value) => (value ? '' : message);
  const rules = {
    first_name: required('Escribí tu nombre.'),
    last_name: required('Escribí tu apellido.'),
    dni: (v) => (isDni(v) ? '' : 'El DNI tiene 7 u 8 números.'),
    phone: (v) => (isPhone(v) ? '' : 'Revisá el teléfono: faltan números.'),
    email: (v) => (!v ? 'Escribí tu correo.' : isEmail(v) ? '' : 'Revisá el correo: parece incompleto.'),
    ...(isPickup ? {} : {
      address: (v) => (!v ? 'Escribí la calle y el número.' : /\d/.test(v) ? '' : 'Falta el número de la calle.'),
      city: required('Escribí la localidad o el barrio.'),
      province: required('Elegí la provincia.'),
    }),
  };

  clearErrorsOnInput(form);
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    if (!validate(form, rules)) return;
    session.set('buyer', Object.fromEntries([...new FormData(form)].map(([name, value]) => [name, value.trim()])));
    location.href = url('/pago');
  });
}
