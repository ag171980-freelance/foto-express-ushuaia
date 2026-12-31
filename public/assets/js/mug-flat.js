/* Taza dibujada sobre una imagen, para los equipos que no soportan la 3D de mug-3d.js. */
import { prefersReduced } from './core/dom.js';

/** La taza de assets/img/tazas, en píxeles de esa imagen (900 × 900). */
const MUG = { size: 900, centerX: 370, radius: 205, top: 206, height: 440, curve: 18, bodyTop: 190, bodyBottom: 680, corner: 46, radiusMm: 41 };

/** Envuelve el diseño en la taza. side 1: asa a la derecha. side -1: asa a la izquierda. */
function drawMug(canvas, mug, flat, size, side) {
  const ctx = canvas.getContext('2d');
  const { radius, radiusMm } = MUG;
  const centerX = side === 1 ? MUG.centerX : MUG.size - MUG.centerX;
  ctx.save();
  if (side === -1) {
    ctx.translate(MUG.size, 0);
    ctx.scale(-1, 1);
  }
  ctx.drawImage(mug, 0, 0, MUG.size, MUG.size);
  ctx.restore();

  ctx.save();
  ctx.beginPath();
  ctx.roundRect(centerX - radius, MUG.bodyTop, radius * 2, MUG.bodyBottom - MUG.bodyTop, [0, 0, MUG.corner, MUG.corner]);
  ctx.clip();
  ctx.globalCompositeOperation = 'multiply';   // conserva las sombras de la taza
  // El diseño no da la vuelta entera: lo que sobra queda repartido a los costados del asa.
  const gap = (2 * Math.PI * radiusMm - size.width) / 2;
  const fromEdge = Math.PI / 2 * radiusMm - gap;
  const middle = side === 1 ? size.width - fromEdge : fromEdge;
  const perMm = flat.width / size.width;
  for (let i = -radius; i < radius; i += 1) {
    const angle = Math.asin((i + 0.5) / radius);
    const mm = middle + angle * radiusMm;
    if (mm < 0 || mm >= size.width) continue;
    const next = Math.asin(Math.min(1, (i + 1.5) / radius));
    const from = mm * perMm;
    const width = Math.min(Math.max(1, (next - angle) * radiusMm * perMm), flat.width - from);
    if (width > 0) ctx.drawImage(flat, from, 0, width, flat.height, centerX + i, MUG.top + MUG.curve * Math.cos(angle), 1, MUG.height);
  }
  ctx.restore();
}

export class MugFlat {
  #side = 1;
  #redraw = () => {};

  constructor(canvas, flat, size) {
    this.canvas = canvas;
    this.flat = flat;
    this.size = size;
  }

  update(image) {
    this.#redraw = () => drawMug(this.canvas, image, this.flat, this.size, this.#side);
    this.#redraw();
  }

  /** Muestra el lado donde está ese punto del diseño. */
  lookAt(mm) {
    this.#side = mm < this.size.width / 2 ? -1 : 1;
    this.#redraw();
  }

  async turn() {
    const flip = () => {
      this.#side = -this.#side;
      this.#redraw();
    };
    if (prefersReduced()) { flip(); return; }
    const out = this.canvas.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 180, easing: 'ease', fill: 'forwards' });
    await out.finished;
    flip();
    out.cancel();
    this.canvas.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 280, easing: 'ease' });
  }
}
