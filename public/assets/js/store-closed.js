/* Ventana de pedidos en pausa. Solo está en la página cuando el dueño los apaga desde el panel. */
import { $ } from './core/dom.js';
import { session } from './core/storage.js';

const modal = $('#store-closed');

export const openStoreClosed = () => { if (modal && !modal.open) modal.showModal(); };

/** Se abre sola una vez por visita, y de nuevo si cambia el mensaje. */
export function initStoreClosed() {
  if (!modal) { session.remove('closed_seen'); return; }
  modal.addEventListener('click', (e) => {
    if (e.target === modal || e.target.closest('[data-close]')) modal.close();   // el fondo también cierra
  });
  const message = modal.textContent;
  modal.addEventListener('close', () => session.set('closed_seen', message));
  if (session.get('closed_seen') !== message) openStoreClosed();
}
