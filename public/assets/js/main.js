/* Arranque de la tienda. Cada página carga solo su módulo. */
import { initLayout } from './layout.js';

const PAGES = {
  home: () => import('./pages/home.js'),
  category: () => import('./pages/category.js'),
  prints: () => import('./pages/prints.js'),
  product: () => import('./pages/product.js'),
  cart: () => import('./pages/cart.js'),
  buyer: () => import('./pages/buyer.js'),
  payment: () => import('./pages/payment.js'),
  order: () => import('./pages/order.js'),
  contact: () => import('./pages/contact.js'),
  help: () => import('./pages/help.js'),
};

initLayout();
const page = await PAGES[document.body.dataset.page]?.();
page?.init();
