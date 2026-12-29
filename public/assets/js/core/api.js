/* Llamadas al servidor. */
import { shop, url } from './shop.js';

const NETWORK_ERROR = 'No hay conexión con el servidor. Revisá tu internet y probá de nuevo.';

export class ApiError extends Error {
  constructor(message, status = 0, data = {}) {
    super(message);
    this.status = status;
    this.data = data;
  }
}

export async function post(path, body) {
  let response;
  try {
    response = await fetch(url(path), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': shop.csrf },
      body: JSON.stringify(body),
    });
  } catch {
    throw new ApiError(NETWORK_ERROR);
  }
  const data = await response.json().catch(() => ({}));
  if (!response.ok) throw new ApiError(data.error || NETWORK_ERROR, response.status, data);
  return data;
}

/** Sube un formulario con archivos. Usa XMLHttpRequest porque fetch no informa el avance. */
export function upload(path, form, onProgress) {
  return new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    xhr.open('POST', url(path));
    xhr.setRequestHeader('X-CSRF-Token', shop.csrf);
    xhr.responseType = 'json';
    xhr.upload.onprogress = (e) => { if (e.lengthComputable) onProgress(e.loaded / e.total); };
    xhr.onload = () => (xhr.status < 300 && xhr.response
      ? resolve(xhr.response)
      : reject(new ApiError(xhr.response?.error || 'No se pudo subir la foto.', xhr.status)));
    xhr.onerror = () => reject(new ApiError(NETWORK_ERROR));
    xhr.send(form);
  });
}
