/* Diseñador de tazas: pone la foto y la frase del cliente en un modelo, muestra cómo queda
   y arma el archivo para imprimir. Los modelos salen de config/modelos.php, en milímetros. */
import { upload } from './core/api.js';
import { BY_STORE } from './cart.js';
import { $, $$, clamp, esc } from './core/dom.js';

const PRINT_DPI = 300;
const MIN_DPI = 120;
const MM_PER_INCH = 25.4;
const MAX_ZOOM = 3;
const SCREEN_SIDE = 1600;
const FLAT_WIDTH = 1600;
const SAMPLE_TEXT = 'Tu frase';
const CENTERED = { zoom: 1, x: 0.5, y: 0.5 };
const FONTS = { hand: { family: 'Caveat', weight: 700, line: 1 }, sans: { family: 'Archivo', weight: 800, line: 1.1 } };

async function loadImage(src) {
  const image = new Image();
  image.src = src;
  await image.decode();
  return image;
}
const makeCanvas = (width, height) => Object.assign(document.createElement('canvas'), { width: Math.round(width), height: Math.round(height) });
/** Copia chica para dibujar en pantalla: con una foto de celular entera, arrastrar se traba. */
function forScreen(image) {
  const scale = Math.min(1, SCREEN_SIDE / Math.max(image.width, image.height));
  const canvas = makeCanvas(image.width * scale, image.height * scale);
  canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
  return canvas;
}
const toJpeg = (canvas, quality) => new Promise((resolve, reject) => {
  canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error('No se pudo armar el diseño. Probá de nuevo.'))), 'image/jpeg', quality);
});

/** Anota los 300 dpi en el JPG, para que se abra con la medida justa de impresión. */
async function withDpi(blob, dpi) {
  const bytes = new Uint8Array(await blob.arrayBuffer());
  const isJfif = bytes[2] === 0xff && bytes[3] === 0xe0 && String.fromCharCode(...bytes.slice(6, 10)) === 'JFIF';
  if (!isJfif) return blob;
  bytes.set([1, dpi >> 8, dpi & 255, dpi >> 8, dpi & 255], 13);
  return new Blob([bytes], { type: 'image/jpeg' });
}

/* ---------- Dibujo del modelo ---------- */
/** Dibuja girado sobre el centro del rectángulo. draw recibe la esquina de arriba a la izquierda. */
function rotated(ctx, [x, y, w, h], degrees, draw) {
  ctx.save();
  ctx.translate(x + w / 2, y + h / 2);
  ctx.rotate(degrees * Math.PI / 180);
  draw(-w / 2, -h / 2);
  ctx.restore();
}

function shapePath(ctx, shape, x, y, w, h) {
  ctx.beginPath();
  if (shape === 'circulo') ctx.ellipse(x + w / 2, y + h / 2, w / 2, h / 2, 0, 0, Math.PI * 2);
  else if (shape === 'redondeada') ctx.roundRect(x, y, w, h, 4);
  else if (shape === 'corazon') {
    const curve = (...points) => ctx.bezierCurveTo(...points.map((n, i) => (i % 2 ? y + h * n : x + w * n)));
    ctx.moveTo(x + w / 2, y + h);
    curve(0.2, 0.78, 0, 0.56, 0, 0.3);
    curve(0, 0.1, 0.13, 0, 0.27, 0);
    curve(0.38, 0, 0.46, 0.06, 0.5, 0.16);
    curve(0.54, 0.06, 0.62, 0, 0.73, 0);
    curve(0.87, 0, 1, 0.1, 1, 0.3);
    curve(1, 0.56, 0.8, 0.78, 0.5, 1);
    ctx.closePath();
  } else ctx.rect(x, y, w, h);
}

/** La foto cubre el hueco entero, con el acercamiento y el corrimiento elegidos. scale = mm por píxel de la foto. */
function photoArea(image, w, h, { zoom, x, y }) {
  const scale = Math.max(w / image.width, h / image.height) * zoom;
  const width = image.width * scale;
  const height = image.height * scale;
  return { scale, width, height, left: (w - width) * x, top: (h - height) * y };
}

function wrap(ctx, text, width) {
  const lines = [];
  let line = '';
  for (const word of text.split(/\s+/)) {
    const next = line ? `${line} ${word}` : word;
    if (line && ctx.measureText(next).width > width) {
      lines.push(line);
      line = word;
    } else line = next;
  }
  return [...lines, line];
}

/** Escribe el texto lo más grande que entre en su lugar. */
function drawText(ctx, text, [x, y, w, h, color, fontName, degrees]) {
  const font = FONTS[fontName];
  rotated(ctx, [x, y, w, h], degrees, (left, top) => {
    // Se mide en grande y se achica: con letras de pocos píxeles el navegador redondea las medidas.
    const unit = 20;
    ctx.scale(1 / unit, 1 / unit);
    let size = Math.min(h * 0.5, 24) * unit;
    let lines = [];
    for (; ; size *= 0.94) {
      ctx.font = `${font.weight} ${size}px ${font.family}`;
      lines = wrap(ctx, text, w * unit);
      const fits = lines.length * size * font.line <= h * unit && lines.every((l) => ctx.measureText(l).width <= w * unit);
      if (fits || size < unit) break;
    }
    ctx.fillStyle = color;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    const step = size * font.line;
    const start = (top + h / 2) * unit - (lines.length - 1) * step / 2;
    lines.forEach((l, i) => ctx.fillText(l, (left + w / 2) * unit, start + i * step));
  });
}

/** Dibuja el modelo entero. scale = píxeles por milímetro. */
function drawDesign(ctx, scale, size, { model, overlay, photo, crop, text }) {
  ctx.save();
  ctx.setTransform(scale, 0, 0, scale, 0, 0);
  ctx.imageSmoothingQuality = 'high';
  ctx.fillStyle = model.background;
  ctx.fillRect(0, 0, size.width, size.height);
  for (const [x, y, w, h, color, degrees] of model.frames) {
    rotated(ctx, [x, y, w, h], degrees, (left, top) => {
      ctx.fillStyle = color;
      ctx.fillRect(left, top, w, h);
    });
  }
  for (const [x, y, w, h, shape, degrees] of model.photos) {
    rotated(ctx, [x, y, w, h], degrees, (left, top) => {
      shapePath(ctx, shape, left, top, w, h);
      ctx.clip();
      const area = photoArea(photo, w, h, crop);
      ctx.drawImage(photo, left + area.left, top + area.top, area.width, area.height);
    });
  }
  if (model.shade && text) {
    const shade = ctx.createLinearGradient(0, size.height * 0.45, 0, size.height);
    shade.addColorStop(0, 'rgba(0, 0, 0, 0)');
    shade.addColorStop(1, 'rgba(0, 0, 0, .65)');
    ctx.fillStyle = shade;
    ctx.fillRect(0, 0, size.width, size.height);
  }
  if (overlay) ctx.drawImage(overlay, 0, 0, size.width, size.height);
  if (text) drawText(ctx, text, model.text);
  ctx.restore();
}

/* ---------- Diseñador ---------- */
export class Designer {
  #photo = null;      // foto del cliente, en su tamaño original
  #screenPhoto = null;
  #photoUrl = '';
  #photoId = null;
  #sample = null;
  #mugs = {};
  #overlays = {};
  #mug3d = null;
  #mugFlat = null;
  #frame = 0;
  #isLoaded = false;

  /** getText y getOption leen el formulario. onChange avisa que cambió si se puede agregar al carrito. */
  constructor({ design, getText, getOption, onChange, editing }) {
    const known = [...design.models.map((m) => m.id), BY_STORE];
    this.size = { width: design.width, height: design.height };
    this.design = design;
    this.getText = getText;
    this.getOption = getOption;
    this.onChange = onChange;
    this.modelId = known.includes(editing?.model) ? editing.model : known[0];
    this.crop = { ...CENTERED, ...editing?.crop };
    this.error = '';
    this.root = $('#designer');
    this.flat = $('#design-flat');
    this.zoom = $('#design-zoom');
    this.#build();
    this.#load().catch(() => {
      this.error = 'No pudimos cargar los modelos. Recargá la página, o elegí que lo armemos nosotros.';
      this.#showError();
    });
  }

  get isByStore() { return this.modelId === BY_STORE; }
  /** O lo arma el local, o ya se ve el diseño con la foto del cliente. */
  get isReady() { return this.isByStore || (this.#isLoaded && this.#photo !== null); }

  /** photo es la del selector: con file si se acaba de elegir, o solo con src si viene del carrito. */
  async setPhoto(photo) {
    if (!photo) {
      if (this.#photoId === null) return;
      this.#photoId = null;
      this.#photo = null;
      this.#releaseUrl();
      this.error = '';
      this.crop = { ...CENTERED };
      this.refresh();
      return;
    }
    if (photo.id === this.#photoId) return;
    this.#photoId = photo.id;
    this.#releaseUrl();
    if (photo.file) this.#photoUrl = URL.createObjectURL(photo.file);
    try {
      const image = await loadImage(this.#photoUrl || `${photo.src}/original`);
      if (this.#photoId !== photo.id) return;   // mientras cargaba la cambiaron
      this.#photo = image;
      this.#screenPhoto = forScreen(image);
      this.error = '';
    } catch {
      if (this.#photoId !== photo.id) return;
      this.error = 'Tu navegador no puede mostrar esta foto. Probá con una en JPG, o elegí que lo armemos nosotros.';
    }
    this.refresh();
  }

  refresh() {
    this.onChange();
    if (this.#frame) return;
    this.#frame = requestAnimationFrame(() => {
      this.#frame = 0;
      this.#draw();
    });
  }

  #releaseUrl() {
    if (this.#photoUrl) URL.revokeObjectURL(this.#photoUrl);
    this.#photoUrl = '';
  }

  /** Arma el archivo para imprimir y lo sube. Devuelve la foto para el carrito. */
  async save(name) {
    const scale = PRINT_DPI / MM_PER_INCH;
    const print = makeCanvas(this.size.width * scale, this.size.height * scale);
    drawDesign(print.getContext('2d'), scale, this.size, { ...this.#scene(this.#model()), photo: this.#photo });
    const thumb = makeCanvas(700, 700 * this.size.height / this.size.width);
    const ctx = thumb.getContext('2d');
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(print, 0, 0, thumb.width, thumb.height);
    const form = new FormData();
    form.append('photo', await withDpi(await toJpeg(print, 0.95), PRINT_DPI), name);
    form.append('thumb', await toJpeg(thumb, 0.8), 'thumb.jpg');
    const saved = await upload('/api/fotos', form, () => {});
    return { token: saved.token, name, src: saved.src, land: true, qty: 1 };
  }

  #model() { return this.design.models.find((m) => m.id === this.modelId); }

  /** Sin foto todavía, se muestra la de ejemplo. */
  #scene(model, sampleText = false) {
    return {
      model,
      overlay: this.#overlays[model.id],
      photo: this.#photo ? this.#screenPhoto : this.#sample,
      crop: this.#photo ? this.crop : CENTERED,
      text: this.getText() || (sampleText ? SAMPLE_TEXT : ''),
    };
  }

  async #load() {
    const [sample, overlays] = await Promise.all([
      loadImage(this.design.sample),
      Promise.all(this.design.models.filter((m) => m.overlay).map(async (m) => [m.id, await loadImage(m.overlay)])),
      ...Object.values(FONTS).map((f) => document.fonts.load(`${f.weight} 40px ${f.family}`, 'Aáñ')),
      this.#loadMug(),
    ]);
    this.#sample = sample;
    this.#overlays = Object.fromEntries(overlays);
    this.#isLoaded = true;
    this.#lookAtPhoto();
    this.refresh();
  }

  /** La taza en 3D o, si el equipo no puede mostrarla, la plana. */
  async #loadMug() {
    try {
      const { Mug3D } = await import('./mug-3d.js');
      this.#mug3d = new Mug3D($('#mug-3d'), this.flat, this.size);
    } catch {
      const [{ MugFlat }, mugs] = await Promise.all([
        import('./mug-flat.js'),
        Promise.all(Object.entries(this.design.mugs).map(async ([option, src]) => [option, await loadImage(src)])),
      ]);
      this.#mugs = Object.fromEntries(mugs);
      this.#mugFlat = new MugFlat($('#mug-flat'), this.flat, this.size);
    }
  }

  /** Deja de frente la foto. Si ocupa todo el diseño, la mitad donde va la frase. */
  #lookAtPhoto() {
    if (this.isByStore) return;
    const { photos, text } = this.#model();
    const [x, , w] = photos.at(-1);
    this.#lookAt(w > this.size.width / 2 ? text : [x, 0, w]);
  }

  /** Deja de frente la frase, que se está escribiendo. */
  lookAtText() {
    if (!this.isByStore) this.#lookAt(this.#model().text);
  }

  #lookAt([x, , w]) { (this.#mug3d ?? this.#mugFlat)?.lookAt(x + w / 2); }

  #build() {
    const { width, height } = this.size;
    $('#model-list').innerHTML = this.design.models.map((m) => `
      <label class="model-card">
        <input type="radio" name="model" value="${m.id}" ${m.id === this.modelId ? 'checked' : ''}>
        <canvas width="400" height="${Math.round(400 * height / width)}" data-model="${m.id}" aria-hidden="true"></canvas>
        <span>${esc(m.name)}</span>
      </label>`).join('') + `
      <label class="model-card is-store">
        <input type="radio" name="model" value="${BY_STORE}" ${this.isByStore ? 'checked' : ''}>
        <span><strong>Prefiero que lo armen ustedes</strong>Te mandamos el diseño por WhatsApp para que lo apruebes.</span>
      </label>`;
    this.flat.width = FLAT_WIDTH;
    this.flat.height = Math.round(FLAT_WIDTH * height / width);
    this.zoom.max = MAX_ZOOM;

    $('#model-list').addEventListener('change', (e) => {
      this.modelId = e.target.value;
      this.#lookAtPhoto();
      this.refresh();
    });
    this.zoom.addEventListener('input', () => {
      this.crop.zoom = clamp(Number(this.zoom.value), 1, MAX_ZOOM);
      this.#lookAtPhoto();
      this.refresh();
    });
    $('#mug-turn').addEventListener('click', () => this.#mugFlat.turn());
    $('#mug-heat').addEventListener('click', () => {
      this.#mug3d.setHot(!this.#mug3d.isHot);
      this.#drawMug();
    });
    this.#listenDrag();
  }

  /** Arrastrar mueve la foto dentro de su hueco. Con el teclado, las flechas. */
  #listenDrag() {
    let last = null;
    const move = (dx, dy) => {
      const [, , w, h] = this.#model().photos[0];
      const area = photoArea(this.#photo, w, h, this.crop);
      const mm = this.size.width / this.flat.clientWidth;
      // room es negativo: cuánto sobra de la foto. Si no sobra nada, en esa dirección no se mueve.
      const shift = (value, delta, room) => (room < -0.01 ? clamp(value + delta * mm / room, 0, 1) : value);
      this.crop.x = shift(this.crop.x, dx, w - area.width);
      this.crop.y = shift(this.crop.y, dy, h - area.height);
      this.#lookAtPhoto();
      this.refresh();
    };
    this.flat.addEventListener('pointerdown', (e) => {
      last = [e.clientX, e.clientY];
      this.flat.setPointerCapture(e.pointerId);
    });
    this.flat.addEventListener('pointermove', (e) => {
      if (!last) return;
      move(e.clientX - last[0], e.clientY - last[1]);
      last = [e.clientX, e.clientY];
    });
    for (const type of ['pointerup', 'pointercancel']) this.flat.addEventListener(type, () => { last = null; });
    this.flat.addEventListener('keydown', (e) => {
      const step = { ArrowLeft: [-8, 0], ArrowRight: [8, 0], ArrowUp: [0, -8], ArrowDown: [0, 8] }[e.key];
      if (!step) return;
      e.preventDefault();
      move(...step);
    });
  }

  #showError() {
    const box = $('#design-error');
    box.textContent = this.isByStore ? '' : this.error;
    box.hidden = !box.textContent;
  }

  #draw() {
    this.#showError();
    if (!this.#isLoaded) return;
    $$('[data-model]', this.root).forEach((canvas) => {
      const model = this.design.models.find((m) => m.id === canvas.dataset.model);
      drawDesign(canvas.getContext('2d'), canvas.width / this.size.width, this.size, this.#scene(model, true));
    });
    $('#design-editor').hidden = this.isByStore || !this.#photo;
    if (!this.isByStore) {
      drawDesign(this.flat.getContext('2d'), this.flat.width / this.size.width, this.size, this.#scene(this.#model(), !this.#photo));
      this.zoom.value = this.crop.zoom;
      $('#design-warning').hidden = !this.#isBlurry();
    }
    this.#drawMug();
  }

  /** La taza en el lugar de la foto del producto, y lo que va abajo. */
  #drawMug() {
    const option = this.getOption();
    const is3D = this.#mug3d !== null && !this.isByStore;
    const isFlat = this.#mugFlat !== null && !this.isByStore;
    const isMagic = this.design.magic.includes(option);
    $('#pd-main-img')?.toggleAttribute('hidden', !this.isByStore);
    $('#mug-3d').hidden = !is3D;
    $('#mug-flat').hidden = !isFlat;
    $('#mug-turn').hidden = !isFlat;
    $('#mug-heat').hidden = !is3D || !isMagic;
    if (is3D) this.#mug3d.update(isMagic);
    if (isFlat) this.#mugFlat.update(this.#mugs[option] ?? Object.values(this.#mugs)[0]);
    $('#mug-heat span').textContent = this.#mug3d?.isHot ? 'Ver fría' : 'Ver con calor';
    const note = $('#mug-note');
    note.hidden = !is3D && !(isFlat && isMagic);
    note.textContent = is3D ? 'Arrastrá la taza para girarla.' : 'Así se ve con el calor. Fría, es toda negra.';
  }

  #isBlurry() {
    if (!this.#photo) return false;
    return this.#model().photos.some(([, , w, h]) => MM_PER_INCH / photoArea(this.#photo, w, h, this.crop).scale < MIN_DPI);
  }
}
