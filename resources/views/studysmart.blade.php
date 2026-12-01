<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ \App\Models\StudySmart\SiteSetting::get('site.name', 'StudySmart') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}" />
    <meta name="description" content="{{ \App\Models\StudySmart\SiteSetting::get('seo.description') }}" />

    @routes
    @vite(['resources/css/app.css', 'resources/ts/studysmart.ts'])
    <style>
        @import url("https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap");
        body { font-family: "Poppins", sans-serif; background: #f5f7fb; }
        html.v-theme--dark body { background: #0f172a; color: #e2e8f0; }
    </style>
</head>

<body>
    @inertia
</body>

</html>
