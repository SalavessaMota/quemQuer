<!DOCTYPE html>
<html lang="pt-PT">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Matches the page background in app.css so there is no flash before the styles load --}}
        <style>
            html {
                background-color: #fbfaf6;
            }
        </style>

        <link rel="icon" href="/images/logo-mark.png" type="image/png">

        {{-- Written by the server, because link previews do not run JavaScript --}}
        @php
            $social = [
                'title' => $meta['title'] ?? config('app.name'),
                'description' => $meta['description'] ?? 'O que está parado em tua casa pode fazer falta a alguém perto de ti. Publica em menos de um minuto ou encontra o que precisas, sempre gratuitamente.',
                'image' => $meta['image'] ?? url('/images/logo-mark.png'),
            ];
        @endphp
        <meta name="description" content="{{ $social['description'] }}">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:type" content="website">
        <meta property="og:locale" content="pt_PT">
        <meta property="og:title" content="{{ $social['title'] }}">
        <meta property="og:description" content="{{ $social['description'] }}">
        <meta property="og:image" content="{{ $social['image'] }}">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta name="twitter:card" content="{{ isset($meta['image']) ? 'summary_large_image' : 'summary' }}">
        <link rel="canonical" href="{{ url()->current() }}">
        @if ($meta['noindex'] ?? false)
            <meta name="robots" content="noindex">
        @endif

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Quem Quer?') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
