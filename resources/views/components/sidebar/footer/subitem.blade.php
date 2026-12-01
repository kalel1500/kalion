@props(['href' => '#', 'method' => 'GET', 'newTab' => false])

<li>
    <x-kal::_internal.menu-link :href="$href" :method="$method" :new-tab="$newTab" button-class="w-full" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-600 dark:hover:text-white" role="menuitem">
        <div class="inline-flex items-center">
            {{ $slot }}
        </div>
    </x-kal::_internal.menu-link>
</li>