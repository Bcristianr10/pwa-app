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
