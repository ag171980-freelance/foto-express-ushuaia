/* Ayuda: pasos según el celular y buscador de preguntas. */
import { $, $$, plural, scrollBehavior } from '../core/dom.js';

const normalize = (text) => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

export function init() {
  $$('input[name="os"]').forEach((radio) => radio.addEventListener('change', () => {
    $$('.wa-steps').forEach((steps) => { steps.hidden = steps.dataset.os !== radio.value; });
  }));
  if ($('#help-list')) initSearch();
}

function initSearch() {
  const list = $('#help-list');
  const input = $('#help-q');
  const topics = $$('.topic');
  const items = $$('details', list).map((el) => ({ el, topic: el.dataset.topic, text: normalize(el.textContent) }));
  let topic = '';

  function apply() {
    const words = normalize(input.value).split(/\s+/).filter(Boolean);
    const matches = items.filter((i) => (!topic || i.topic === topic) && words.every((w) => i.text.includes(w)));
    items.forEach((i) => { i.el.hidden = !matches.includes(i); });
    // Si quedan una o dos respuestas, se abren para leerlas sin otro clic.
    if (words.length) matches.forEach((i) => { i.el.open = matches.length <= 2; });
    list.hidden = !matches.length;
    $('#help-empty').hidden = matches.length > 0;
    $('#help-empty-q').textContent = input.value.trim();
    $('#help-count').textContent = matches.length && (words.length || topic) ? plural(matches.length, 'pregunta', 'preguntas') : '';
  }

  function setTopic(value) {
    topic = value;
    topics.forEach((button) => {
      const isOn = button.dataset.topic === value;
      button.classList.toggle('is-on', isOn);
      button.setAttribute('aria-pressed', String(isOn));
    });
    apply();
  }

  input.addEventListener('input', apply);
  topics.forEach((button) => button.addEventListener('click', () => setTopic(button.dataset.topic)));
  $('#help-search').addEventListener('submit', (e) => {
    e.preventDefault();
    $('#preguntas').scrollIntoView({ behavior: scrollBehavior() });
  });
  $('#help-clear').addEventListener('click', () => {
    input.value = '';
    setTopic('');
    input.focus();
  });
}
