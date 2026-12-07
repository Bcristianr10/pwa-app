import { Passkeys, UnexpectedResponseError, UserCancelledError } from '@laravel/passkeys';

// The device decides what to ask for: face, fingerprint or PIN.
const login = document.getElementById('passkey-login');
const manage = document.getElementById('passkeys');

function message(error) {
    if (error instanceof UserCancelledError) {
        return 'Se canceló la verificación.';
    }

    return error.cause instanceof TypeError ? 'No hay conexión con el servidor.' : error.message;
}

if (login && Passkeys.isSupported()) {
    const button = login.querySelector('button');
    login.hidden = false;

    button.addEventListener('click', async () => {
        const alert = login.querySelector('[role=alert]');
        alert.textContent = '';
        button.disabled = true;

        try {
            const response = await Passkeys.verify({ remember: () => document.querySelector('[name=remember]').checked });
            location.href = response.redirect ?? '/dashboard';
        } catch (error) {
            if (error instanceof UnexpectedResponseError && error.redirected) {
                location.href = error.url;

                return;
            }

            alert.textContent = message(error);
            button.disabled = false;
        }
    });
}

if (manage && Passkeys.isSupported()) {
    const form = manage.querySelector('form');
    const password = manage.querySelector('input[type=password]');
    const alert = manage.querySelector('[role=alert]');
    manage.hidden = false;

    const send = (url, method, body) => fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': decodeURIComponent(document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1] ?? ''),
        },
        body: body && JSON.stringify(body),
    });

    // The server only allows changing devices right after confirming the password.
    async function withPassword(action) {
        alert.textContent = '';

        if (!password.reportValidity()) {
            return;
        }

        try {
            const confirmation = await send('/user/confirm-password', 'POST', { password: password.value });

            if (!confirmation.ok) {
                alert.textContent = confirmation.status === 422 ? 'Contraseña incorrecta.' : 'No se pudo confirmar. Recarga la página.';

                return;
            }

            await action();
            location.reload();
        } catch (error) {
            alert.textContent = message(error);
        }
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const device = /iPhone|iPad|Android|Windows|Mac/.exec(navigator.userAgent)?.[0] ?? 'Dispositivo';
        withPassword(() => Passkeys.register({ name: device }));
    });

    manage.querySelectorAll('[data-remove]').forEach((button) => button.addEventListener('click', () => withPassword(async () => {
        const response = await send(button.dataset.remove, 'DELETE');

        if (!response.ok) {
            throw new Error('No se pudo quitar el dispositivo.');
        }
    })));
}
