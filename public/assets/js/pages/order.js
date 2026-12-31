/* Página del pedido: mientras Mercado Pago confirma el pago, vuelve a consultar sola durante un minuto. */
import { $ } from '../core/dom.js';
import { session } from '../core/storage.js';

const EVERY = 6000;
const TIMES = 10;

export function init() {
  const key = `espera${location.pathname}`;
  if (!$('[data-wait-payment]')) { session.set(key, 0); return; }
  const count = session.get(key, 0);
  if (count >= TIMES) return;
  setTimeout(() => { session.set(key, count + 1); location.replace(location.pathname); }, EVERY);
}
