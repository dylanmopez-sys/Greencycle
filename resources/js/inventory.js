import { api } from './api.js';
import { showMessage, confirmDialog, setBusy } from './ui.js';

const container = document.getElementById('inventory');
const feedback = document.getElementById('feedback');
const treeSelect = document.getElementById('tree-select');

async function loadTrees() {
    try {
        const response = await api('/trees');
        const trees = response.data ?? response;

        trees.filter(tree => tree.status === 'ACTIVE')
            .forEach(tree => {
                const option = document.createElement('option');

                option.value = tree.id;
                option.textContent = `Árbol #${tree.id} - Nivel ${tree.level}`;

                treeSelect.appendChild(option);
            });

    } catch (error) {
        showMessage(feedback, error.message, 'error');
    }
}

async function loadInventory() {
    try {
        const response = await api('/inventory');
        const items = response.data ?? response;

        container.replaceChildren();

        if (items.length === 0) {
            container.textContent = 'Tu inventario está vacío.';
            return;
        }

        items.forEach(item => {
            const card = document.createElement('li');
            card.className = 'card';

            const name = document.createElement('h2');
            name.textContent = item.name;

            const description = document.createElement('p');
            description.textContent = item.description;

            const quantity = document.createElement('p');
            quantity.textContent = `Cantidad: ${item.quantity}`;

            const button = document.createElement('button');
            button.textContent = 'Usar';
            button.className = 'btn';

            button.addEventListener('click', () => {
                useItem(item, button);
            });

            card.append(name, description, quantity, button);
            container.appendChild(card);
        });

    } catch (error) {
        container.textContent = 'No se pudo cargar el inventario.';
        showMessage(feedback, error.message, 'error');
    }
}

async function useItem(item, button) {
    if (button.disabled) return;

    const treeId = treeSelect.value;

    if (!treeId) {
        showMessage(feedback, 'Seleccioná un árbol primero.', 'error');
        return;
    }

    if (!confirmDialog(`¿Deseás utilizar ${item.name}?`)) {
        return;
    }

    setBusy(button, true);

    try {
        await api(`/inventory/${item.item_id}/use`, {
            method: 'POST',
            body: {
                tree_id: Number(treeId)
            }
        });

        showMessage(feedback, 'Artículo utilizado correctamente.');

        await loadInventory();

    } catch (error) {
        showMessage(feedback, error.message, 'error');
    } finally {
        setBusy(button, false);
    }
}

loadTrees();
loadInventory();