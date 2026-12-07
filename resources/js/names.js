const PAGE_CACHE = 'pages-v2';
const ASSET_CACHE = 'assets-v2';

const app = document.getElementById('app');

// The login page means there is no session: forget the saved dashboard.
if (!app) {
    window.caches?.delete(PAGE_CACHE);
} else {
    start();
}

function start() {
    const userId = Number(app.dataset.userId);
    const namesUrl = app.dataset.namesUrl;
    const list = document.getElementById('name-list');
    const input = document.getElementById('name');
    const status = document.getElementById('status');
    const notice = document.getElementById('notice');
    const logoutForm = document.getElementById('logout-form');

    // Queue and last known list live in IndexedDB so they survive without signal.
    const database = new Promise((resolve, reject) => {
        const request = indexedDB.open('names-app', 1);
        request.onupgradeneeded = () => {
            request.result.createObjectStore('queue', { keyPath: 'uuid' });
            request.result.createObjectStore('snapshot');
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });

    async function db(store, mode, action) {
        const transaction = (await database).transaction(store, mode);
        const request = action(transaction.objectStore(store));

        return new Promise((resolve, reject) => {
            transaction.oncomplete = () => resolve(request.result);
            transaction.onerror = () => reject(transaction.error);
        });
    }

    const queued = async () => (await db('queue', 'readonly', (s) => s.getAll()))
        .filter((item) => item.userId === userId)
        .sort((a, b) => a.createdAt - b.createdAt);

    let online = navigator.onLine;
    let syncing = null;

    async function request(url, method = 'GET', body = undefined) {
        const token = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1] ?? '';

        try {
            const response = await fetch(url, {
                method,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': decodeURIComponent(token),
                },
                body: body && JSON.stringify(body),
                signal: AbortSignal.timeout(10000),
            });
            online = true;

            if (response.status === 401 || response.status === 419) {
                showNotice('Tu sesión expiró. Inicia sesión de nuevo para enviar los pendientes.', true);
            }

            return response;
        } catch {
            online = false;

            return null;
        }
    }

    function showNotice(message, withLogin = false) {
        notice.textContent = message;
        notice.classList.remove('hidden');

        if (withLogin) {
            const link = Object.assign(document.createElement('a'), { href: '/login', textContent: ' Iniciar sesión' });
            link.className = 'font-semibold underline';
            notice.append(link);
        }
    }

    function button(label, enabled, onClick) {
        const element = Object.assign(document.createElement('button'), { type: 'button', textContent: label, disabled: !enabled });
        element.className = 'cursor-pointer text-sm underline disabled:cursor-not-allowed disabled:opacity-40';
        element.addEventListener('click', onClick);

        return element;
    }

    function row(text, badge, actions) {
        const item = document.createElement('li');
        item.className = 'flex items-center gap-3 py-3';
        const label = Object.assign(document.createElement('span'), { textContent: text });
        label.className = 'min-w-0 flex-1 break-words';
        item.append(label);

        if (badge) {
            const tag = Object.assign(document.createElement('span'), { textContent: badge });
            tag.className = 'rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800';
            item.append(tag);
        }

        item.append(...actions);

        return item;
    }

    async function render() {
        const pending = await queued();
        const saved = (await db('snapshot', 'readonly', (s) => s.get('names'))) ?? [];

        status.textContent = online ? 'En línea' : 'Sin conexión';
        status.className = `rounded-full px-3 py-1 font-medium ${online ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`;
        document.getElementById('pending-count').textContent = pending.length ? `Pendientes: ${pending.length}` : '';
        logoutForm.querySelector('button').disabled = !online;
        document.querySelectorAll('[data-online-only]').forEach((element) => (element.disabled = !online));

        list.replaceChildren(
            ...pending.toReversed().map((item) => row(
                item.name,
                item.error ? 'Rechazado' : 'Pendiente',
                item.error ? [button('Descartar', true, () => discard(item.uuid))] : [],
            )),
            ...saved.map((item) => row(item.name, null, [
                button('Editar', online, () => edit(item)),
                button('Eliminar', online, () => remove(item)),
            ])),
        );
        document.getElementById('empty').hidden = list.children.length > 0;
    }

    async function discard(uuid) {
        await db('queue', 'readwrite', (s) => s.delete(uuid));
        await render();
    }

    async function edit(item) {
        const name = prompt('Editar nombre', item.name)?.trim();

        if (name) {
            await change(item, 'PUT', { name });
        }
    }

    async function remove(item) {
        if (confirm(`¿Eliminar "${item.name}"?`)) {
            await change(item, 'DELETE');
        }
    }

    async function change(item, method, body) {
        const response = await request(`${namesUrl}/${item.id}`, method, body);

        if (!response?.ok) {
            showNotice('No se pudo guardar el cambio. Revisa tu conexión e inténtalo de nuevo.');
        }

        await sync();
    }

    // Sends the queue in order, then refreshes the list. Only one run at a time.
    function sync() {
        syncing ??= (async () => {
            for (const item of await queued()) {
                if (item.error) {
                    continue;
                }

                const response = await request(namesUrl, 'POST', { uuid: item.uuid, name: item.name, user_id: item.userId });

                if (response?.ok) {
                    await db('queue', 'readwrite', (s) => s.delete(item.uuid));
                } else if (response?.status === 422) {
                    await db('queue', 'readwrite', (s) => s.put({ ...item, error: true }));
                } else {
                    break;
                }
            }

            const response = await request(namesUrl);

            if (response?.ok) {
                const names = await response.json();
                await db('snapshot', 'readwrite', (s) => s.put(names, 'names'));
            }
        })().finally(() => {
            syncing = null;

            return render();
        });

        return syncing;
    }

    // crypto.randomUUID only exists on HTTPS and localhost.
    const uuid = () => crypto.randomUUID?.() ?? '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, (c) =>
        (c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (c / 4)))).toString(16));

    document.getElementById('name-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        const name = input.value.trim();

        if (!name) {
            return;
        }

        input.value = '';
        await db('queue', 'readwrite', (s) => s.put({ uuid: uuid(), userId, name, createdAt: Date.now() }));
        await render();
        // A run already in progress may have read the queue before this insert.
        await syncing;
        await sync();
    });

    logoutForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        if ((await queued()).length && !confirm('Hay nombres sin enviar. Se enviarán cuando vuelvas a entrar con esta cuenta. ¿Cerrar sesión?')) {
            return;
        }

        await db('snapshot', 'readwrite', (s) => s.clear());
        await window.caches?.delete(PAGE_CACHE);
        logoutForm.submit();
    });

    function showTab() {
        const tab = location.hash === '#names' ? 'names' : 'home';
        document.querySelectorAll('[data-tab]').forEach((section) => (section.hidden = section.dataset.tab !== tab));
        document.querySelectorAll('[data-link]').forEach((link) => link.toggleAttribute('aria-current', link.dataset.link === tab));
    }

    // The first visit is not yet controlled by the service worker, so save the app here.
    async function saveForOffline() {
        if (!navigator.serviceWorker || !window.caches) {
            return;
        }

        await navigator.serviceWorker.ready;
        const assets = performance.getEntriesByType('resource')
            .map((entry) => entry.name)
            .filter((url) => url.startsWith(`${location.origin}/build/`));
        await (await caches.open(ASSET_CACHE)).addAll(assets);

        const page = await fetch('/dashboard');

        if (page.ok && !page.redirected) {
            await (await caches.open(PAGE_CACHE)).put('/dashboard', page);
        }
    }

    window.addEventListener('hashchange', showTab);
    window.addEventListener('online', sync);
    window.addEventListener('offline', () => {
        online = false;
        render();
    });
    document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' && sync());
    // Covers a server that comes back without the browser firing "online".
    setInterval(sync, 15000);

    showTab();
    render().then(sync);
    window.addEventListener('load', () => saveForOffline().catch(() => {}));
}
