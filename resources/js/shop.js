import { api } from './api.js';
import { showMessage, confirmDialog, setBusy } from './ui.js';
import { setCoins, loadCoins } from './balance.js';

const container = document.getElementById('items');
const feedback = document.getElementById('feedback');

async function loadItems() {
    try {
        const response = await api('/shop/items');
        const items = response.data ?? response;

        container.replaceChildren();

        if (items.length === 0) {
            container.textContent = 'No hay productos disponibles.';
            return;
        }

        items.forEach(item => {
            const card = document.createElement('li');
            card.className = 'card';

            const name = document.createElement('h2');
            name.textContent = item.name;

            const description = document.createElement('p');
            description.textContent = item.description;

            const price = document.createElement('p');
            price.textContent = `${item.price} monedas`;

            const button = document.createElement('button');
            button.textContent = 'Comprar';
            button.className = 'btn';

            button.addEventListener('click', () => {
                buyItem(item, button);
            });

            card.append(name, description, price, button);
            container.appendChild(card);
        });

    } catch (error) {
        container.textContent = 'No se pudieron cargar los productos.';
        showMessage(feedback, error.message, 'error');
    }
}

async function buyItem(item, button) {
    if (button.disabled) return;

    if (!confirmDialog(`¿Comprar ${item.name} por ${item.price} monedas?`)) {
        return;
    }

    setBusy(button, true);

    try {
        const response = await api('/shop/purchases', {
            method: 'POST',
            body: {
                item_id: item.id
            }
        });

        setCoins(response.coins);

        showMessage(
            feedback,
            'Compra realizada correctamente.'
        );

    } catch (error) {
        showMessage(feedback, error.message, 'error');
    } finally {
        setBusy(button, false);
    }
}

loadItems();
loadCoins();