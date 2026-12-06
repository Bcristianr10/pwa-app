<x-layout title="Dashboard">
    <h1 class="mb-2 text-xl font-semibold">Dashboard</h1>
    <p class="mb-6">Hola, {{ auth()->user()->name }}.</p>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="w-full cursor-pointer rounded bg-gray-900 px-4 py-2 font-medium text-white hover:bg-gray-700">
            Cerrar sesión
        </button>
    </form>
</x-layout>
