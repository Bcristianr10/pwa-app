@props(['title'])

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - {{ config('app.name') }}</title>
    @PwaHead
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-gray-100 p-4 font-sans text-gray-900">
    <main class="w-full max-w-sm rounded-lg bg-white p-6 shadow">
        {{ $slot }}
    </main>
    @RegisterServiceWorkerScript
    <style>.box-icon { bottom: 80px; }</style>
</body>
</html>
