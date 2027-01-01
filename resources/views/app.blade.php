<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <meta name="description" content="{{ $seo->description }}">
        <meta name="robots" content="{{ $seo->indexable ? 'index, follow, max-image-preview:large' : 'noindex, nofollow' }}">
        <link rel="canonical" href="{{ $seo->canonical }}">

        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ $seo->siteName }}">
        <meta property="og:locale" content="{{ app()->getLocale() }}">
        <meta property="og:url" content="{{ $seo->canonical }}">
        <meta property="og:title" content="{{ $seo->title }}">
        <meta property="og:description" content="{{ $seo->description }}">
        <meta property="og:image" content="{{ $seo->image }}">
        <meta property="og:image:type" content="image/png">
        <meta property="og:image:width" content="{{ $seo->imageWidth }}">
        <meta property="og:image:height" content="{{ $seo->imageHeight }}">
        <meta property="og:image:alt" content="{{ $seo->imageAlt }}">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $seo->title }}">
        <meta name="twitter:description" content="{{ $seo->description }}">
        <meta name="twitter:image" content="{{ $seo->image }}">
        <meta name="twitter:image:alt" content="{{ $seo->imageAlt }}">

        @if ($seo->structuredData)
            <script type="application/ld+json">{!! json_encode($seo->structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        @endif

        <meta name="theme-color" content="#FAF7F1">
        <meta name="msapplication-TileColor" content="#3446B8">
        <meta name="application-name" content="{{ config('app.name', 'Proofrun') }}">

        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="manifest" href="/site.webmanifest">

        <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
        <link href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700|instrument-sans:400,500,600|jetbrains-mono:400,500|caveat:600&display=swap" rel="stylesheet" />

        @routes
        @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title data-inertia>{{ $seo->title }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
