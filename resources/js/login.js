const form = document.getElementById('login-form');

if (form) {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const email = document.getElementById('email').value;
        const password = document.getElementById('password').value;
        const message = document.getElementById('login-message');
        const button = document.getElementById('login-button');

        button.disabled = true;
        message.textContent = 'Iniciando sesión...';

        try {
            const response = await fetch('/api/login', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    email,
                    password
                })
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(
                    data.error || data.message || 'Error al iniciar sesión'
                );
            }

            if (!data.token) {
                throw new Error('No se recibió el token');
            }

            localStorage.setItem('token', data.token);

            window.location.href = '/tienda';

        } catch (error) {
            message.textContent = error.message;
        } finally {
            button.disabled = false;
        }
    });
}