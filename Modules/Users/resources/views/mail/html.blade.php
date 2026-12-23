<!DOCTYPE html>
<html lang="{{ $lang }}" dir="{{ $dir }}">
    <body style="margin: 0; padding: 24px; background: #faf7f0; color: #1a1d2b; font: 16px/1.7 'IBM Plex Sans Arabic', 'IBM Plex Sans', Tahoma, sans-serif">
        <div dir="{{ $dir }}" style="max-width: 520px; margin: 0 auto; padding: 24px; background: #ffffff; border-radius: 8px">
            <p style="margin: 0 0 16px; color: #26326b; font-weight: 600">{{ $university }}</p>
            <p>{{ $greeting }}</p>
            <p>{{ $text }}</p>
            @if ($url !== null)
                <p style="margin: 24px 0">
                    <a href="{{ $url }}" style="display: inline-block; padding: 12px 20px; background: #26326b; color: #ffffff; border-radius: 6px; text-decoration: none">{{ $button }}</a>
                </p>
                <p dir="ltr" style="font-size: 13px; word-break: break-all">{{ $url }}</p>
            @endif
            <p style="font-size: 13px">{{ $footer }}</p>
        </div>
    </body>
</html>
