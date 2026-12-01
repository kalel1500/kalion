<a href="{{ safe_route('index', '/') }}" class="mr-4 hidden xs:flex items-center justify-between">
    <img src="@viteAsset(kalion()->layout()->logoPath())" width="32" height="33" class="mr-3 h-8" alt="{{ config('app.name') }} Logo"/>
    <span class="self-center whitespace-nowrap text-2xl font-semibold dark:text-white">{{ config('app.name') }}</span>
</a>
