{{-- A page that needs nothing else: no session, no database, no other file. For errors and lost connections. --}}
@php($locale = \Modules\Core\Enums\Locale::from(app()->getLocale()))
<!DOCTYPE html>
<html lang="{{ $locale->htmlLang() }}" dir="{{ $locale->direction() }}" data-theme="system">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#26326B">
        <meta name="robots" content="noindex">
        <title>Kani</title>
        <style>
            {!! file_get_contents(resource_path('css/tokens.css')) !!}

            body { display: grid; place-items: center; min-block-size: 100dvh; margin: 0; padding: var(--space-5); box-sizing: border-box; background: var(--paper); color: var(--ink); font: 400 var(--type-body) var(--font-sans); }
            main { max-inline-size: 480px; text-align: center; }
            main > svg { inline-size: 64px; block-size: 64px; margin-block-end: var(--space-4); }
            h1 { margin: 0; font: 600 var(--type-heading-2) var(--font-sans); }
            p { margin: var(--space-3) 0 0; color: var(--ink-muted); }
            .button { display: inline-flex; align-items: center; justify-content: center; min-block-size: var(--hit-target); margin-block-start: var(--space-5); padding: 0 var(--space-5); border: 0; border-radius: var(--radius-md); background: var(--primary); color: var(--on-primary); font: 500 var(--type-control) var(--font-sans); text-decoration: none; cursor: pointer; }
            .button:focus-visible { outline: var(--stroke-focus) solid var(--focus); outline-offset: 2px; }
            [hidden] { display: none; }
        </style>
        <script>
            // Written by the app (resources/js/shell/Providers.tsx). A browser may refuse the store.
            try {
                document.documentElement.dataset.theme = localStorage.getItem('kani.theme') || 'system';
            } catch {}
        </script>
    </head>
    <body>
        <main>
            <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="var(--primary)" d="M6.8 6a3.7 3.7 0 1 0 7.4 0a3.7 3.7 0 1 0-7.4 0M6.8 15a3.7 3.7 0 1 0 7.4 0a3.7 3.7 0 1 0-7.4 0M6.8 24a3.7 3.7 0 1 0 7.4 0a3.7 3.7 0 1 0-7.4 0M6.8 33a3.7 3.7 0 1 0 7.4 0a3.7 3.7 0 1 0-7.4 0M6.8 42a3.7 3.7 0 1 0 7.4 0a3.7 3.7 0 1 0-7.4 0M24.8 15a3.7 3.7 0 1 0 7.4 0a3.7 3.7 0 1 0-7.4 0M33.8 6a3.7 3.7 0 1 0 7.4 0a3.7 3.7 0 1 0-7.4 0M24.8 33a3.7 3.7 0 1 0 7.4 0a3.7 3.7 0 1 0-7.4 0M33.8 42a3.7 3.7 0 1 0 7.4 0a3.7 3.7 0 1 0-7.4 0"/><circle fill="var(--accent)" cx="19.5" cy="24" r="3.7"/></svg>
            @yield('content')
        </main>
    </body>
</html>
