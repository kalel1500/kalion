@php /** @var \Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\SidebarItem $item */ @endphp

@props(['item', 'level'])

@if($item->isSeparator())
    <x-kal::sidebar.separator/>
@else
    <x-kal::sidebar.item
        :href="$item->hasDropdown() ? null : $item->href"
        :method="$item->method"
        :new-tab="$item->newTab"
        :counter="$item->hasCounter() ? $item->counter : null"
        :level="$level"
        :active="$item->active"
        :open="$item->open"
    >
        @if(!is_null($item->icon))
            <x-slot:icon>
                <x-kal::render-icon :icon="$item->icon"/>
            </x-slot:icon>
        @endif
        <span class="inline sc:hidden">{{ $item->text }}</span>
        <span class="hidden sc:inline">{{ $item->shortText }}</span>
        @if($item->hasDropdown())
            @php($level++)
            <x-slot:dropdown :id="$item->getCode()">
                @foreach($item->dropdownItems as $subItem)
                    <x-kal::sidebar.item-auto :item="$subItem" :level="$level"/>
                @endforeach
            </x-slot:dropdown>
        @endif
    </x-kal::sidebar.item>
@endif
