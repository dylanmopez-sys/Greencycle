export function getToken() {
    return localStorage.getItem('token');
}

export async function api(path, { method = 'GET', body } = {}) {
    const token = getToken();

    const headers = {
        'Accept': 'application/json'
    };

    if (token) {
        headers['Authorization'] = `Bearer ${token}`;
    }

    if (body !== undefined) {
        headers['Content-Type'] = 'application/json';
    }

    const response = await fetch(`/api${path}`, {
        method,
        headers,
        body: body !== undefined ? JSON.stringify(body) : undefined
    });

    const data = await response.json();

    if (!response.ok) {
        const error = new Error(
            data.error || data.message || 'Error en la solicitud'
        );

        error.status = response.status;
        throw error;
    }

    return data;
}