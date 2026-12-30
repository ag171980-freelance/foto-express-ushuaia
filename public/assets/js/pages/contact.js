/* Formulario de consultas. */
import { post } from '../core/api.js';
import { $, toast } from '../core/dom.js';
import { clearErrorsOnInput, isEmail, isPhone, showErrors, validate } from '../core/forms.js';
import { whatsappUrl } from '../core/shop.js';
import { slide } from '../core/slide.js';

const RULES = {
  name: (v) => (v ? '' : 'Escribí tu nombre.'),
  email: (v) => (isEmail(v) ? '' : 'Revisá el mail: lo usamos para responderte.'),
  phone: (v) => (!v || isPhone(v) ? '' : 'Revisá el teléfono: faltan números.'),
  reason: (v) => (v ? '' : 'Elegí el motivo de tu consulta.'),
  body: (v) => (v.length >= 10 ? '' : v ? 'Contanos un poco más.' : 'Escribí tu consulta.'),
};

export function init() {
  const form = $('#ct-form');
  const done = $('#ct-done');
  const orderField = $('#ct-order-field');
  const { elements } = form;

  clearErrorsOnInput(form);
  elements.reason.addEventListener('change', () => {
    slide(orderField, elements.reason.selectedOptions[0].hasAttribute('data-order'));
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!validate(form, RULES)) return;
    const data = Object.fromEntries(new FormData(form));
    if (orderField.hidden) delete data.order_number;
    const button = $('[type="submit"]', form);
    button.disabled = true;
    try {
      await post('/api/consultas', data);
      $('#ct-done-mail').textContent = data.email;
      form.hidden = true;
      done.hidden = false;
      done.focus();
    } catch (error) {
      if (error.data?.fields) showErrors(form, error.data.fields);
      else toast(error.message, 'error');
    } finally {
      button.disabled = false;
    }
  });

  $('#ct-again').addEventListener('click', () => {
    elements.body.value = '';
    done.hidden = true;
    form.hidden = false;
    elements.body.focus();
  });

  // Arma el mensaje de WhatsApp con lo que ya se escribió.
  $('#ct-wa')?.addEventListener('click', () => {
    const value = (name) => elements[name].value.trim();
    const lines = [
      value('name') && `Hola, soy ${value('name')}.`,
      value('reason') && `Motivo: ${elements.reason.selectedOptions[0].textContent.trim()}.`,
      !orderField.hidden && value('order_number') && `Pedido: ${value('order_number')}.`,
      value('body'),
    ].filter(Boolean);
    open(whatsappUrl(lines.join('\n') || 'Hola, tengo una consulta.'), '_blank', 'noopener');
  });
}
