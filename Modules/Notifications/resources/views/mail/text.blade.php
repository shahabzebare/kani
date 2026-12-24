{!! $written->title !!}
@if ($written->text !== '')

{!! $written->text !!}
@endif
@if ($written->excerpt !== null)

{!! $written->excerpt !!}
@endif
@foreach ($groups as $group)

@if ($group->course !== null)
{!! $group->course !!}
@endif
@foreach ($group->lines as $line)
- {!! $line['title'] !!}
  {!! $line['url'] !!}
@endforeach
@endforeach

{!! $url !!}

{!! $settings !!}: {!! $settingsUrl !!}

{!! $university !!}
