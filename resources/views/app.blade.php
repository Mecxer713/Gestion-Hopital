{{-- @author Mecxer Inc. | © 2026 Mecxer Inc. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="author" content="Mecxer Inc.">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="48x48">
        <link rel="icon" href="/images/marque/symbole.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/images/marque/icone-180.png">
        <link rel="manifest" href="/site.webmanifest">
        <meta name="theme-color" content="#101827">

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', \App\Support\PageVue::fichier($page['component'])])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
