/* Selector de fotos: las sube apenas se eligen, de a pocas a la vez, y muestra el avance.
   Lo usan el configurador de copias y los productos que llevan fotos. */
import { upload } from './core/api.js';
import { $, clamp, esc, plural, toast } from './core/dom.js';
import { shop, url } from './core/shop.js';

const PARALLEL_UPLOADS = 3;
const RETRIES = 2;
const THUMB_SIDE = 700;
const MAX_COPIES = 999;
const NO_PREVIEW = url('/assets/img/foto-sin-vista.svg');

const isPhoto = (file) => file.type.startsWith('image/') || /\.(heic|heif)$/i.test(file.name);
const wait = (ms) => new Promise((resolve) => { setTimeout(resolve, ms); });

/** Miniatura en JPG y medidas de la foto en píxeles. null si el navegador no puede leer la foto (HEIC fuera de Safari). */
async function makeThumb(file) {
  const source = URL.createObjectURL(file);
  try {
    const image = new Image();
    image.src = source;
    await image.decode();
    const scale = Math.min(1, THUMB_SIDE / Math.max(image.naturalWidth, image.naturalHeight));
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
    canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
    canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
    const blob = await new Promise((resolve) => { canvas.toBlob(resolve, 'image/jpeg', 0.78); });
    return blob && { blob, land: canvas.width > canvas.height, w: image.naturalWidth, h: image.naturalHeight };
  } catch {
    return null;
  } finally {
    URL.revokeObjectURL(source);
  }
}

export class PhotoPicker {
  #queue = [];
  #active = 0;
  #seq = 0;

  /** renderItem(photo) devuelve el HTML de una foto, con data-photo="id" en el elemento principal. */
  constructor({ max, renderItem, onChange, photos = [] }) {
    this.max = max;
    this.renderItem = renderItem;
    this.onChange = onChange;
    this.photos = photos.map((p) => ({ ...p, id: this.#nextId(), status: 'done' }));
    this.input = $('#file-input');
    this.dropzone = $('#dropzone');
    this.list = $('#photo-grid');
    this.status = $('#upload-status');
    this.#listen();
  }

  get isUploading() { return this.photos.some((p) => p.status === 'waiting' || p.status === 'uploading'); }
  get hasErrors() { return this.photos.some((p) => p.status === 'error'); }
  get isReady() { return this.photos.length > 0 && !this.isUploading && !this.hasErrors; }

  /** Lo que se guarda en el carrito. */
  toCart() {
    return this.photos.map(({ token, name, src, land, w, h, qty }) => ({ token, name, src, land, w, h, qty }));
  }

  clear() {
    this.photos = [];
    this.#queue = [];
    this.render();
  }

  render() {
    this.list.innerHTML = this.photos.map((p) => this.renderItem(p)).join('');
    this.#renderStatus();
    this.onChange();
  }

  /** El avance, que va sobre la foto, o el error con el botón para reintentar. */
  static overlay(photo) {
    if (photo.status === 'done') return '';
    if (photo.status === 'error') {
      return `<div class="photo-state is-error"><span>${esc(photo.error)}</span><button class="btn btn-sm btn-dark" type="button" data-retry>Reintentar</button></div>`;
    }
    return `<div class="photo-state"><span class="photo-bar"><span data-bar style="width:${Math.round(photo.progress * 100)}%"></span></span></div>`;
  }

  #nextId() { this.#seq += 1; return 'p' + this.#seq; }

  #listen() {
    this.input.addEventListener('change', () => {
      this.#add([...this.input.files]);
      this.input.value = '';
    });
    for (const type of ['dragenter', 'dragover', 'dragleave', 'drop']) {
      this.dropzone.addEventListener(type, (e) => {
        e.preventDefault();
        this.dropzone.classList.toggle('is-over', type === 'dragenter' || type === 'dragover');
      });
    }
    this.dropzone.addEventListener('drop', (e) => this.#add([...e.dataTransfer.files]));

    this.list.addEventListener('click', (e) => {
      const photo = this.#photoOf(e.target);
      if (!photo) return;
      const step = e.target.closest('[data-step]');
      if (step) this.#setQty(photo, photo.qty + Number(step.dataset.step), $('input', step.parentElement));
      else if (e.target.closest('[data-remove]')) this.#remove(photo);
      else if (e.target.closest('[data-retry]')) this.#enqueue(photo);
    });
    this.list.addEventListener('change', (e) => {
      if (e.target.type === 'number') this.#setQty(this.#photoOf(e.target), parseInt(e.target.value, 10) || 1, e.target);
    });
    addEventListener('beforeunload', (e) => { if (this.isUploading) e.preventDefault(); });
  }

  #photoOf(element) {
    const id = element.closest('[data-photo]')?.dataset.photo;
    return this.photos.find((p) => p.id === id);
  }

  #setQty(photo, qty, input) {
    photo.qty = clamp(qty, 1, MAX_COPIES);
    input.value = photo.qty;
    this.onChange();
  }

  #remove(photo) {
    this.photos = this.photos.filter((p) => p !== photo);
    this.#queue = this.#queue.filter((p) => p !== photo);
    this.render();
  }

  #add(files) {
    const valid = files.filter(isPhoto);
    const room = this.max - this.photos.length;
    if (valid.length < files.length) toast('Algunos archivos no son fotos. Usá JPG, PNG o HEIC.', 'error');
    if (valid.length > room) toast(`Podés cargar hasta ${plural(this.max, 'foto', 'fotos')} acá.`, 'error');
    valid.slice(0, Math.max(0, room)).forEach((file) => {
      const photo = { id: this.#nextId(), file, name: file.name, src: NO_PREVIEW, land: false, qty: 1, progress: 0 };
      this.photos.push(photo);
      if (file.size > shop.maxPhotoBytes) {
        photo.status = 'error';
        photo.error = `Pesa más de ${Math.floor(shop.maxPhotoBytes / 1048576)} MB.`;
      } else {
        photo.status = 'waiting';
        this.#queue.push(photo);
      }
    });
    this.render();
    this.#next();
  }

  #enqueue(photo) {
    photo.status = 'waiting';
    photo.progress = 0;
    this.#queue.push(photo);
    this.render();
    this.#next();
  }

  #next() {
    while (this.#active < PARALLEL_UPLOADS && this.#queue.length) {
      this.#active += 1;
      this.#upload(this.#queue.shift()).finally(() => {
        this.#active -= 1;
        this.#next();
      });
    }
  }

  async #upload(photo) {
    photo.status = 'uploading';
    const thumb = await makeThumb(photo.file);
    if (thumb) {
      photo.src = URL.createObjectURL(thumb.blob);
      Object.assign(photo, { land: thumb.land, w: thumb.w, h: thumb.h });
      this.#refresh(photo);
    }
    const form = new FormData();
    form.append('photo', photo.file, photo.name);
    if (thumb) form.append('thumb', thumb.blob, 'thumb.jpg');

    try {
      const saved = await this.#send(form, photo);
      if (photo.src.startsWith('blob:')) URL.revokeObjectURL(photo.src);
      Object.assign(photo, { token: saved.token, src: saved.src, status: 'done', file: null });
    } catch (error) {
      Object.assign(photo, { status: 'error', error: error.message });
    }
    this.#refresh(photo);
    this.#renderStatus();
    this.onChange();
  }

  /** Reintenta solo si se cortó la conexión: un rechazo del servidor no cambia por insistir. */
  async #send(form, photo) {
    for (let attempt = 0; ; attempt += 1) {
      try {
        return await upload('/api/fotos', form, (progress) => {
          photo.progress = progress;
          const bar = $(`[data-photo="${photo.id}"] [data-bar]`, this.list);
          if (bar) bar.style.width = `${Math.round(progress * 100)}%`;
        });
      } catch (error) {
        if (error.status !== 0 || attempt === RETRIES) throw error;
        await wait(1500 * (attempt + 1));
      }
    }
  }

  /** Redibuja una sola foto, para no molestar si se está escribiendo en otra. */
  #refresh(photo) {
    const element = $(`[data-photo="${photo.id}"]`, this.list);
    if (element) element.outerHTML = this.renderItem(photo);
  }

  #renderStatus() {
    const done = this.photos.filter((p) => p.status === 'done').length;
    this.status.hidden = !this.isUploading;
    this.status.textContent = this.isUploading ? `Subiendo fotos: ${done} de ${this.photos.length}. No cierres la página.` : '';
  }
}
