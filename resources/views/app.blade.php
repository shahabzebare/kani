@php($locale = \Modules\Core\Enums\Locale::from(app()->getLocale()))
<!DOCTYPE html>
<html lang="{{ $locale->htmlLang() }}" dir="{{ $locale->direction() }}" data-theme="{{ $page['props']['appearance']['theme'] }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#26326B">
        <link rel="manifest" href="{{ route('manifest') }}">
        <link rel="icon" href="/icons/kani-192.png">
        <link rel="apple-touch-icon" href="/icons/kani-apple-180.png">

        {{-- The first mention sets the order of the layers, and the built files can arrive in any order. --}}
        <style>@@layer tokens, base, components, shell;</style>
        @viteReactRefresh
        @vite('resources/js/app.tsx')
        <x-inertia::head>
            <title>{{ config('app.name') }}</title>
        </x-inertia::head>
    </head>
    <body>
        <x-inertia::app />
    </body>
</html>
