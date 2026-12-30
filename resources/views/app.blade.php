<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title data-inertia>{{ config('app.name', 'Proofrun') }}</title>
        <meta name="description" content="{{ config('app.name', 'Proofrun') }} — AI end-to-end testing after every deploy.">
        <meta name="keywords" content="end-to-end testing, browser testing, ai, laravel">
        <meta name="author" content="{{ config('app.name', 'Proofrun') }}">
        <meta name="robots" content="index, follow">
        <link rel="canonical" href="{{ url()->current() }}">

        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:title" content="{{ config('app.name', 'Proofrun') }}">
        <meta property="og:description" content="{{ config('app.name', 'Proofrun') }} — AI end-to-end testing after every deploy.">
        <meta property="og:site_name" content="{{ config('app.name', 'Proofrun') }}">
        <meta property="og:locale" content="{{ str_replace('_', '-', app()->getLocale()) }}">

        <meta name="twitter:card" content="summary">
        <meta name="twitter:url" content="{{ url()->current() }}">
        <meta name="twitter:title" content="{{ config('app.name', 'Proofrun') }}">
        <meta name="twitter:description" content="{{ config('app.name', 'Proofrun') }} — AI end-to-end testing after every deploy.">

        <meta name="theme-color" content="#FAF7F1">
        <meta name="msapplication-TileColor" content="#3446B8">
        <meta name="application-name" content="{{ config('app.name', 'Proofrun') }}">

        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700|instrument-sans:400,500,600|jetbrains-mono:400,500|caveat:600&display=swap" rel="stylesheet" />

        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
        @routes
        @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
