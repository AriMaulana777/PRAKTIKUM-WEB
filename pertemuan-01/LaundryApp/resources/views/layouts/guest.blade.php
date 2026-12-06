<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body class="bg-body-tertiary">
<div class="container min-vh-100 d-flex flex-column justify-content-center align-items-center py-4">
    <div class="text-center mb-4">
        <div class="display-6 fw-bold">{{ config('app.name') }}</div>
        <div class="text-secondary">Manajemen laundry multi-cabang</div>
    </div>
    <div class="card shadow-sm w-100" style="max-width: 420px;">
        <div class="card-body p-4">{{ $slot }}</div>
    </div>
</div>
</body>
</html>
