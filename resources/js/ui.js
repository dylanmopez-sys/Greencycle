export function showMessage(element, message, type = 'success') {
    element.textContent = message;
    element.dataset.type = type;
}

export function confirmDialog(message) {
    return window.confirm(message);
}

export function setBusy(button, busy) {
    button.disabled = busy;
    button.setAttribute('aria-busy', String(busy));
}