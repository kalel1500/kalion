{{-- Renders a link for the "GET" method and a form with a submit button (and the CSRF token) for the rest of the HTTP methods --}}
@props(['href' => '#', 'method' => 'GET', 'newTab' => false, 'buttonClass' => ''])

@php($method = strtoupper($method ?? 'GET'))

@if($method === 'GET')
    <a href="{{ $href }}" @if($newTab) target="_blank" rel="noopener noreferrer" @endif {{ $attributes }}>{{ $slot }}</a>
@else
    <form method="POST" action="{{ $href }}" @if($newTab) target="_blank" @endif>
        @csrf
        @if($method !== 'POST')
            @method($method)
        @endif
        <button type="submit" {{ $attributes->twMerge("cursor-pointer text-start $buttonClass") }}>{{ $slot }}</button>
    </form>
@endif
