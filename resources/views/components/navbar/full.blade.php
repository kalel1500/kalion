@php /** @var \Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\NavbarItem $item */ @endphp
@php /** @var \Thehouseofel\Kalion\Features\Components\Domain\Objects\DataObjects\Menu\NavbarDropdownItem $subItem */ @endphp

@props(['navbarTitle' => null])

@php($navbar = kalion()->menu()->navbar())

        <!-- New -->
<x-kal::navbar>
    <x-slot:left-side>

        @if(kalion()->layout()->sidebarEnabled())
            <x-kal::navbar.hamburger-icon/>
        @endif


        <x-kal::navbar.brand/>

        <div class="text-heading hidden md:block {{ kalion()->layout()->navbarTitleSpacingClass() }}">
            {!! $navbarTitle ?? '' !!}
        </div>

        @if($navbar->search)
            <x-kal::navbar.search-form :action="$navbar->searchAction"/>
        @endif
    </x-slot:left-side>

    <x-slot:right-side>
        @if($navbar->search)
            <!-- Toggle sidebar mobile search -->
            <x-kal::navbar.search-toggle-mobile/>
        @endif

        @foreach($navbar->items as $item)
            @if($item->isThemeToggle())
                <!-- Theme toggle -->
                <x-kal::navbar.theme-toggle/>
            @else
                <!-- {{ $item->getCode() }} -->
                <x-kal::navbar.item :id="$item->getCode()" :text="$item->text" :tooltip="$item->tooltip" :href="$item->hasLink() ? $item->href : null" :new-tab="$item->newTab" :user="$item->isUser()">
                    <!-- Item icon -->
                    @if($item->isUser())
                        <x-kal::icon.user-profile class="h-8 w-8 hover:bg-gray-700 dark:hover:bg-gray-300"/>
                    @else
                        <x-kal::render-icon :icon="$item->icon"/>
                    @endif

                    @if($item->hasDropdown())
                        <x-slot:dropdown>
                            <x-kal::navbar.dropdown
                                    :big-list="$item->dropdown->isList()"
                                    :big-square="$item->dropdown->isSquare()"
                                    :header="$item->dropdown->header"
                            >
                                @if($item->isUser())
                                    <x-slot:header href="#">
                                        <x-kal::navbar.dropdown.user-info :id="$item->userInfo?->id" :name="$item->userInfo?->name" :email="$item->userInfo?->email"/>
                                    </x-slot:header>
                                @endif

                                @foreach($item->dropdown->items as $subItem)
                                    @if($subItem->isSeparator())
                                        <x-kal::navbar.dropdown.separator/>
                                    @elseif($item->dropdown->isList())
                                        <x-kal::navbar.dropdown.link :href="$subItem->href" :method="$subItem->method" :new-tab="$subItem->newTab" :time="$subItem->time">
                                            <x-slot:icon>
                                                <x-kal::render-icon :icon="$subItem->icon" class="h-11 w-11"/>
                                            </x-slot:icon>
                                            {{ $subItem->text }}
                                        </x-kal::navbar.dropdown.link>
                                    @elseif($item->dropdown->isSquare())
                                        <x-kal::navbar.dropdown.link :href="$subItem->href" :method="$subItem->method" :new-tab="$subItem->newTab" :text="$subItem->text">
                                            <x-kal::render-icon :icon="$subItem->icon"/>
                                        </x-kal::navbar.dropdown.link>
                                    @else
                                        <x-kal::navbar.dropdown.link :href="$subItem->href" :method="$subItem->method" :new-tab="$subItem->newTab">
                                            @if($subItem->icon)
                                                <x-kal::render-icon :icon="$subItem->icon" class="size-5 mr-2"/>
                                            @endif
                                            {{ $subItem->text }}
                                        </x-kal::navbar.dropdown.link>
                                    @endif
                                @endforeach

                                @if($item->dropdown->footer)
                                    <x-slot:footer :href="$item->dropdown->footer->href" :new-tab="$item->dropdown->footer->newTab">
                                        <x-kal::render-icon :icon="$item->dropdown->footer->icon"/>
                                        {{ $item->dropdown->footer->text }}
                                    </x-slot:footer>
                                @endif
                            </x-kal::navbar.dropdown>

                        </x-slot:dropdown>
                    @endif
                </x-kal::navbar.item>
            @endif
        @endforeach

    </x-slot:right-side>
</x-kal::navbar>
