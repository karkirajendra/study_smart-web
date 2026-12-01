<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $seo = \App\Models\StudySmart\SiteSetting::values();
        $siteName = $seo['site.name'] ?? 'StudySmart';
        $suffix = trim((string) ($seo['seo.title'] ?? ''));
        $pageTitle = ($title ?? '') !== '' ? trim(($title ?? '').($suffix !== '' ? ' · '.$suffix : '')) : ($suffix !== '' ? $suffix : $siteName);
        $icon = $seo['brand.favicon'] ?? '';
        $og = $seo['seo.og_image'] ?? '';
    @endphp
    <title>{{ $pageTitle }}</title>
    <link rel="icon" href="{{ $icon !== '' ? $icon : asset('favicon.svg') }}" />
    <meta name="description" content="{{ $seo['seo.description'] ?? '' }}" />
    <meta name="keywords" content="{{ $seo['seo.keywords'] ?? '' }}" />
    <meta name="robots" content="{{ ($seo['seo.allow_indexing'] ?? '1') === '1' ? 'index,follow' : 'noindex,nofollow' }}" />
    <meta property="og:site_name" content="{{ $siteName }}" />
    <meta property="og:title" content="{{ $pageTitle }}" />
    <meta property="og:description" content="{{ $seo['seo.description'] ?? '' }}" />
    <meta property="og:type" content="website" />
    @if ($og !== '')<meta property="og:image" content="{{ $og }}" />@endif
    <meta name="twitter:card" content="{{ $og !== '' ? 'summary_large_image' : 'summary' }}" />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap">

    @routes
    @vite(['resources/css/app.css', 'resources/ts/studysmart.ts'])
    <style>
        body { background: #f5f7fb; }
        html.v-theme--dark body { background: #0f172a; color: #e2e8f0; }
    </style>
</head>

<body>
    @inertia
</body>

</html>
