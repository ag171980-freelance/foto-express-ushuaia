/* Validación de formularios. */
import { $ } from './dom.js';

export function setFieldError(input, message) {
  const error = $('.field-error', input.closest('.field'));
  if (message) input.setAttribute('aria-invalid', 'true');
  else input.removeAttribute('aria-invalid');
  if (error) {
    error.textContent = message || '';
    error.hidden = !message;
  }
}

/** Muestra los errores ({ campo: mensaje }) y lleva el foco al primero. */
export function showErrors(form, errors) {
  const inputs = Object.keys(errors).map((name) => form.elements[name]).filter(Boolean);
  inputs.forEach((input) => setFieldError(input, errors[input.name]));
  inputs[0]?.focus();
}

/** rules: { campo: (valor) => mensaje o '' }. */
export function validate(form, rules) {
  const errors = {};
  for (const [name, rule] of Object.entries(rules)) {
    const message = rule(form.elements[name].value.trim());
    if (message) errors[name] = message;
    else setFieldError(form.elements[name], '');
  }
  showErrors(form, errors);
  return Object.keys(errors).length === 0;
}

/** Saca el error de un campo apenas se lo corrige. */
export function clearErrorsOnInput(form) {
  form.addEventListener('input', (e) => {
    if (e.target.getAttribute('aria-invalid') === 'true') setFieldError(e.target, '');
  });
}

const digits = (value) => value.replace(/\D/g, '');
export const isEmail = (value) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value);
export const isPhone = (value) => digits(value).length >= 8;
export const isDni = (value) => /^\d{7,8}$/.test(value.replace(/\./g, ''));
