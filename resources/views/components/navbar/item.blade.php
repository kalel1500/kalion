@props(['dropdown', 'tooltip', 'text', 'href' => null, 'newTab' => false, 'user' => false])

@php
    $hasDropdown = isset($dropdown);
    $hasTooltip = isset($tooltip);
    $isLink = ! $hasDropdown && isset($href);
    $tag = $isLink ? 'a' : 'button';
    $itemClasses = $user
        ? 'mx-3 flex rounded-full text-sm focus:ring-4 focus:ring-gray md:mr-0'
        : 'mr-1 rounded-lg p-2 text-body-subtle hover:bg-neutral-tertiary-medium hover:text-heading focus:ring-4 focus:ring-gray';
@endphp

<{{ $tag }} @if($isLink) href="{{ $href }}" @if($newTab) target="_blank" rel="noopener noreferrer" @endif @else type="button" @endif
        @if($hasDropdown)
            data-dropdown-toggle="dropdown-{{ $attributes->get('id') }}" class="{{ $itemClasses }}"
        @else
            {{ $attributes->merge(['class' => $itemClasses ]) }}
        @endif
        @if($hasTooltip) data-tooltip-target="tooltip-{{ $attributes->get('id') }}" @endif
        >
    <span class="sr-only">{{ $text ?? $tooltip }}</span>
    {{ $slot }}
</{{ $tag }}>

@if($hasTooltip)
    <x-kal::tooltip id="tooltip-{{ $attributes->get('id') }}" :content="$tooltip"/>
@endif

@if($hasDropdown)
    {{ $dropdown }}
@endif
