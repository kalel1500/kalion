{{-- Renders a link for the "GET" method and a form with a submit button (and the CSRF token) for the rest of the HTTP methods --}}
@props(['href' => '#', 'method' => 'GET', 'buttonClass' => ''])

@php($method = strtoupper($method ?? 'GET'))

@if($method === 'GET')
    <a href="{{ $href }}" {{ $attributes }}>{{ $slot }}</a>
@else
    <form method="POST" action="{{ $href }}">
        @csrf
        @if($method !== 'POST')
            @method($method)
        @endif
        <button type="submit" {{ $attributes->twMerge("cursor-pointer text-start $buttonClass") }}>{{ $slot }}</button>
    </form>
@endif
