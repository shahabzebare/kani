<!DOCTYPE html>
<html lang="{{ $lang }}" dir="{{ $dir }}">
    <body style="margin: 0; padding: 24px; background: #faf7f0; color: #1a1d2b; font: 16px/1.7 'IBM Plex Sans Arabic', 'IBM Plex Sans', Tahoma, sans-serif">
        <div dir="{{ $dir }}" style="max-width: 520px; margin: 0 auto; padding: 24px; background: #ffffff; border-radius: 8px">
            <p style="margin: 0 0 16px; color: #26326b; font-weight: 600">{{ $university }}</p>
            <p style="font-weight: 600">{{ $written->title }}</p>
            @if ($written->text !== '')
                <p>{{ $written->text }}</p>
            @endif
            @if ($written->excerpt !== null)
                <p style="white-space: pre-line" dir="auto">{{ $written->excerpt }}</p>
            @endif
            @foreach ($groups as $group)
                @if ($group->course !== null)
                    <p style="margin: 16px 0 4px; font-weight: 600"><bdi>{{ $group->course }}</bdi></p>
                @endif
                <ul style="margin: 0; padding-inline-start: 20px">
                    @foreach ($group->lines as $line)
                        <li><a href="{{ $line['url'] }}" style="color: #26326b">{{ $line['title'] }}</a></li>
                    @endforeach
                </ul>
            @endforeach
            <p style="margin: 24px 0">
                <a href="{{ $url }}" style="display: inline-block; padding: 12px 20px; background: #26326b; color: #ffffff; border-radius: 6px; text-decoration: none">{{ $button }}</a>
            </p>
            <p style="font-size: 13px"><a href="{{ $settingsUrl }}" style="color: #26326b">{{ $settings }}</a></p>
        </div>
    </body>
</html>
