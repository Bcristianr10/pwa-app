<x-layout title="Iniciar sesión">
    <h1 class="mb-6 text-xl font-semibold">Iniciar sesión</h1>

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="mb-1 block text-sm font-medium">Correo electrónico</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                class="w-full rounded border border-gray-300 px-3 py-2">
            @error('email')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-medium">Contraseña</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                class="w-full rounded border border-gray-300 px-3 py-2">
            @error('password')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input name="remember" type="checkbox"> Recordarme
        </label>

        <button type="submit" class="w-full cursor-pointer rounded bg-gray-900 px-4 py-2 font-medium text-white hover:bg-gray-700">
            Entrar
        </button>
    </form>

    <div id="passkey-login" class="mt-4" hidden>
        <button type="button" class="w-full cursor-pointer rounded border border-gray-900 px-4 py-2 font-medium hover:bg-gray-100 disabled:cursor-wait disabled:opacity-40">
            Entrar con Face ID / huella
        </button>
        <p role="alert" class="mt-2 text-sm text-red-600"></p>
    </div>
</x-layout>
