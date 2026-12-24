@extends('plain')

@section('content')
    @foreach ($locales as $locale)
        <section lang="{{ $locale->htmlLang() }}" dir="{{ $locale->direction() }}" @if ($locale->value !== app()->getLocale()) hidden @endif>
            <h1>{{ __('ui.offline_title', locale: $locale->value) }}</h1>
            <p>{{ __('error.offline_text', locale: $locale->value) }}</p>
            <p>{{ __('error.offline_quiz', locale: $locale->value) }}</p>
            <button class="button" type="button">{{ __('error.again', locale: $locale->value) }}</button>
        </section>
    @endforeach
    <script>
        const sections = [...document.querySelectorAll('section')];
        const open = () => location.reload();
        let wanted;

        try {
            wanted = localStorage.getItem('kani.lang');
        } catch {}

        const chosen = sections.find((section) => section.lang === wanted);

        if (chosen) {
            sections.forEach((section) => (section.hidden = section !== chosen));
            document.documentElement.lang = chosen.lang;
            document.documentElement.dir = chosen.dir;
        }

        sections.forEach((section) => section.querySelector('button').addEventListener('click', open));
        addEventListener('online', open);

        // A phone can be on a network that has no internet, and then hears nothing when it comes back.
        // The waits differ, so that a whole hall doesn't come back in the same second.
        const wait = () =>
            setTimeout(
                async () => {
                    try {
                        const answer = document.hidden ? null : await fetch('{{ route('offline', absolute: false) }}', { cache: 'no-store', credentials: 'omit' });

                        if (answer?.ok) {
                            return open();
                        }
                    } catch {}

                    wait();
                },
                10_000 + Math.random() * 10_000,
            );

        wait();
    </script>
@endsection
