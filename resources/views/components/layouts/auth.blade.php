@props(['title' => 'Admin'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    <x-head-fonts />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="player-surface antialiased">
    <x-fireworks />
    <div class="flex min-h-screen items-center justify-center px-5">
        {{ $slot }}
    </div>
    <x-lucide-scripts />
</body>
</html>
