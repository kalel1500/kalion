@props([
    'package'       => false,
    'headTitle'     => null,
    'navbarTitle'   => null,
    'mainGap'       => null,
    'pageData'      => null,
])

@php($layout = kalion()->layout())

<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    @class(['dark' => $layout->theme()->isDark(), 'sc' => $layout->sidebarCollapsed()])
    data-theme="{{ $layout->theme()->getDataTheme() }}"
    color-theme="{{ $layout->theme()->value }}"
    style="--kal-navbar-height: {{ $layout->navbarHeight() }}; --kal-main-gap: {{ $layout->mainGap($mainGap) }};"
>
    <head>
        <!-- Meta tags -->
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
        <meta http-equiv="X-UA-Compatible" content="ie=edge">
        {{--@env('local')<meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">@endenv--}}
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <!-- Title -->
        <title>{{ $layout->headTitle($headTitle) }}</title>

        <!-- Icon -->
        <link rel="icon" type="image/x-icon" href="@viteAsset($layout->faviconPath())">

        {{-- Js para cargar la clase "dark" cuando el "color-theme" es "system" (por si la carga es lenta y el "js" compilado tarda en cargar) --}}
        <x-kal::js.dark-mode/>

        <!-- JS con las rutas de laravel (ziggy) para tener acceso desde el js -->
        @routes

        <!-- CSS con las variables de la vista actual (si tiene) -->
        @stack('css-variables')
        <!--/Fin CSS -->

        @if($package)
            <!-- JavaScript y CSS del paquete -->
            {!! kalion()->renderCss() !!}
            {!! kalion()->renderJs() !!}
        @else
            <!-- JavaScript y CSS compilados -->
            @if(file_exists(resource_path('js/app.ts')))
                @vite(['resources/css/app.css', 'resources/js/app.ts'])
            @else
                @vite(['resources/css/app.css', 'resources/js/app.js'])
            @endif
        @endif

        <!-- CSS con los estilos de la vista actual (si tiene) -->
        @stack('styles')
        <!--/Fin CSS -->
    </head>

    <body class="bg-neutral-secondary antialiased">

        <!-- Navbar -->
        <x-kal::navbar.full :navbar-title="$navbarTitle" />
{{--        <x-kal::navbar.full-old/>--}}

        <!-- Sidebar -->
        @if($layout->sidebarEnabled())
            <x-kal::sidebar.full/>
        @endif

        <!-- Wrapper -->
        @php($sidebarClasses = $layout->sidebarEnabled() ? 'md:ml-64 md:sc:ml-20 md:transition-[margin] md:duration-300' : '')
        <div class="h-auto p-4 pt-[calc(var(--kal-navbar-height)+var(--kal-main-gap))]  {{ $sidebarClasses }}">

            <!-- Main -->
            @php($mainClass = $layout->showDebugMainBorder() ? 'border-2 border-dashed border-gray-300 p-2 dark:border-gray-600' : null)
            <main class="{{ $mainClass }}">

                <!-- Page breadcrumb -->
                {{ $breadcrumb ?? '' }}

                <!-- Page mensajes -->
                <x-kal::messages/>

                <!-- Page content -->
                {{ $slot }}

            </main>

            <!-- Footer -->
            @if($layout->showFooter())
                <x-kal::footer/>
            @endif
        </div>

        @if($pageData)
            <!-- Page data -->
            <div id="page-data" data-page-data="{!! $pageData !!}"></div>
        @endif

    </body>
</html>
