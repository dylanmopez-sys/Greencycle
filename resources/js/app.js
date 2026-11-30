//
const statusElement = document.querySelector("[data-app-status]");
if (statusElement) {
    statusElement.textContent = "Laravel, JavaScript y Vite están funcionando.";
}

import './login.js';

if (document.querySelector('[data-page="shop"]')) {
    import('./shop.js');
}

if (document.querySelector('[data-page="inventory"]')) {
    import('./inventory.js');
}