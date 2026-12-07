<x-layout title="Dashboard">
    <div id="app" data-user-id="{{ auth()->id() }}" data-names-url="{{ route('names.index') }}" class="pb-20">
        <div class="mb-4 flex items-center justify-between gap-2 text-sm">
            <span id="status" role="status" class="rounded-full bg-green-100 px-3 py-1 font-medium text-green-800">En línea</span>
            <span id="pending-count" class="text-gray-600"></span>
        </div>

        <p id="notice" class="mb-4 hidden rounded bg-amber-100 p-3 text-sm text-amber-900"></p>

        <section data-tab="home">
            <h1 class="mb-2 text-xl font-semibold">Dashboard</h1>
            <p class="mb-6">Hola, {{ auth()->user()->name }}.</p>

            <div id="passkeys" class="mb-6 border-t border-gray-200 pt-4" hidden>
                <h2 class="mb-2 font-semibold">Face ID / huella</h2>

                <ul class="mb-3 divide-y divide-gray-200 text-sm">
                    @forelse ($passkeys as $passkey)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <span class="min-w-0 break-words">{{ $passkey->name }} · {{ $passkey->created_at->format('d/m/Y') }}</span>
                            <button type="button" data-remove="{{ route('passkey.destroy', $passkey) }}" data-online-only
                                class="cursor-pointer underline disabled:cursor-not-allowed disabled:opacity-40">Quitar</button>
                        </li>
                    @empty
                        <li class="py-2 text-gray-500">Ningún dispositivo registrado.</li>
                    @endforelse
                </ul>

                <form class="space-y-2">
                    <label for="current-password" class="block text-sm">Escribe tu contraseña para agregar o quitar un dispositivo</label>
                    <input id="current-password" type="password" required autocomplete="current-password"
                        class="w-full rounded border border-gray-300 px-3 py-2">
                    <button type="submit" data-online-only
                        class="w-full cursor-pointer rounded border border-gray-900 px-4 py-2 font-medium hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-40">
                        Activar en este dispositivo
                    </button>
                </form>
                <p role="alert" class="mt-2 text-sm text-red-600"></p>
            </div>

            <form id="logout-form" method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full cursor-pointer rounded bg-gray-900 px-4 py-2 font-medium text-white hover:bg-gray-700 disabled:cursor-not-allowed disabled:opacity-40">
                    Cerrar sesión
                </button>
            </form>
        </section>

        <section data-tab="names" hidden>
            <h1 class="mb-4 text-xl font-semibold">Nombres</h1>

            <form id="name-form" class="mb-4 flex gap-2">
                <label for="name" class="sr-only">Nombre</label>
                <input id="name" type="text" required maxlength="255" placeholder="Nombre" autocomplete="off"
                    class="min-w-0 flex-1 rounded border border-gray-300 px-3 py-2">
                <button type="submit" class="cursor-pointer rounded bg-gray-900 px-4 py-2 font-medium text-white hover:bg-gray-700">
                    Agregar
                </button>
            </form>

            <ul id="name-list" class="divide-y divide-gray-200"></ul>
            <p id="empty" class="text-sm text-gray-500">Aún no hay nombres.</p>
        </section>
    </div>

    <nav class="fixed inset-x-0 bottom-0 grid grid-cols-2 border-t border-gray-200 bg-white pb-[env(safe-area-inset-bottom)] text-center text-sm">
        <a href="#home" data-link="home" class="py-4 text-gray-500 aria-[current]:font-semibold aria-[current]:text-gray-900">Inicio</a>
        <a href="#names" data-link="names" class="py-4 text-gray-500 aria-[current]:font-semibold aria-[current]:text-gray-900">Nombres</a>
    </nav>
</x-layout>
