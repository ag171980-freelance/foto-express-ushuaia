/* Datos guardados en el navegador. */
const wrap = (area) => ({
  get(key, fallback = null) {
    try { return JSON.parse(area().getItem('fe_' + key)) ?? fallback; } catch { return fallback; }
  },
  set(key, value) {
    try { area().setItem('fe_' + key, JSON.stringify(value)); return true; } catch { return false; }
  },
  remove(key) {
    try { area().removeItem('fe_' + key); } catch { /* sin almacenamiento no hay nada que borrar */ }
  },
});

/** Queda guardado entre visitas: carrito, tema y vista. */
export const local = wrap(() => localStorage);
/** Se borra al cerrar la pestaña: datos personales. */
export const session = wrap(() => sessionStorage);
