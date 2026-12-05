<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' · '.config('app.name') : config('app.name') }}</title>
    <link rel="stylesheet" href="/harness.css">
    <script type="module" src="/studeo.js"></script>
    <script type="module" src="/identity.js"></script>
    @livewireStyles
</head>
<body>
    @persist('toasts')
        <x-studeo::toast-region />
    @endpersist
    <main>{{ $slot }}</main>
    @livewireScripts
</body>
</html>
