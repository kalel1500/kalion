@php /** @var \Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\SidebarItem $item */ @endphp
@php /** @var \Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\SidebarItem $subItem */ @endphp

@php($sidebar = kalion()->menu()->sidebar())

<x-kal::sidebar>
    @if($sidebar->search)
        <x-slot:header>
            <x-kal::sidebar.search-form :action="$sidebar->searchAction"/>
        </x-slot:header>
    @endif

    @foreach($sidebar->items as $item)
        <x-kal::sidebar.item-auto :item="$item" level="0"/>
    @endforeach

    @if($sidebar->hasFooter())
        <x-slot:footer>
            <x-kal::sidebar.footer>
                @foreach($sidebar->footer as $item)
                    <x-kal::sidebar.footer.item
                            :href="$item->hasDropdown() ? null : $item->href"
                            :method="$item->method"
                            :new-tab="$item->newTab"
                            :id="$item->code ?? null"
                            :tooltip="$item->tooltip ?? null"
                    >
                        <x-kal::render-icon :icon="$item->icon"/>
                        @if($item->hasDropdown())
                            <x-slot:dropdown>
                                @foreach($item->dropdownItems as $subItem)
                                    <x-kal::sidebar.footer.subitem :href="$subItem->href" :method="$subItem->method" :new-tab="$subItem->newTab">
                                        <x-kal::render-icon :icon="$subItem->icon"/>
                                        {{ $subItem->text }}
                                    </x-kal::sidebar.footer.subitem>
                                @endforeach
                            </x-slot:dropdown>
                        @endif
                    </x-kal::sidebar.footer.item>
                @endforeach
            </x-kal::sidebar.footer>
        </x-slot:footer>
    @endif
</x-kal::sidebar>
