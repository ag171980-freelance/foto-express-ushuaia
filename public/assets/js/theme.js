/* Se carga antes de dibujar la página, para que el modo oscuro no parpadee. */
try {
  if (localStorage.getItem('fe_theme') === '"dark"') document.documentElement.dataset.theme = 'dark';
} catch { /* sin almacenamiento queda el modo claro */ }
