@props([
    'title' => null,
    'brand' => null,
    'skeletonVariant' => 'guest',
])

@php
    $resolvedBrand = $brand ?? app(\App\Services\BrandConfigService::class)->resolveForBranch();
    $pageTitle = $title ? $title.' - '.$resolvedBrand['name'] : $resolvedBrand['name'];
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="{{ $resolvedBrand['theme_preset'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased selection:bg-[#DCE6DC] selection:text-[#1C1917]">
    <x-ui.page-skeleton :variant="$skeletonVariant" />
    {{ $slot }}
    @stack('scripts')
</body>
</html>
