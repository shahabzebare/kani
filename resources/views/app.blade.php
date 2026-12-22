@php($locale = \Modules\Core\Enums\Locale::from(app()->getLocale()))
<!DOCTYPE html>
<html lang="{{ $locale->htmlLang() }}" dir="{{ $locale->direction() }}" data-theme="{{ $page['props']['appearance']['theme'] }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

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
