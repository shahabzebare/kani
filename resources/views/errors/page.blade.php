@extends('plain')

@php($kind = match ($exception->getStatusCode()) {
    403 => 'forbidden',
    404 => 'not_found',
    419 => 'expired',
    429 => 'too_many',
    503 => 'unavailable',
    default => 'server',
})

@section('content')
    <h1>{{ __("error.{$kind}_title") }}</h1>
    <p>{{ __("error.{$kind}_text") }}</p>
    <a class="button" href="/">{{ __('error.home') }}</a>
@endsection
