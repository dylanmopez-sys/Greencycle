import { api } from './api.js';

export function setCoins(coins) {
    const element = document.getElementById('coin-balance');

    if (element) {
        element.textContent = coins;
    }
}

export async function loadCoins() {
    try {
        const response = await api('/user');

        setCoins(response.data?.coins ?? response.coins);
    } catch (error) {
        console.error('Error al cargar monedas:', error);
    }
}