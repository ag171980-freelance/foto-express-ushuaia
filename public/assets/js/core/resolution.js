/* ¿A la foto le alcanzan los píxeles para el tamaño elegido? */
const CM_PER_INCH = 2.54;
export const IDEAL_DPI = 300;
/** Por debajo de esto se nota borrosa. Coincide con la tabla de tamaños de Ayuda. */
export const MIN_DPI = 150;

export const pixelsFor = (cm, dpi) => Math.round(cm / CM_PER_INCH * dpi);

/** La foto cubre todo el papel (o la ventana del marco) y lo que sobra se recorta: manda el lado más justo.
    Sin medidas (un HEIC que el navegador no puede leer) no se avisa. */
export function isLowResolution({ w, h }, { width, height, frame }) {
  if (!w || !h) return false;
  const print = frame ?? { width, height };
  const [short, long] = [print.width, print.height].sort((a, b) => a - b);
  const turns = !frame || short !== long;
  const [printWidth, printHeight] = turns && w > h ? [long, short] : [short, long];
  return w < pixelsFor(printWidth, MIN_DPI) || h < pixelsFor(printHeight, MIN_DPI);
}
