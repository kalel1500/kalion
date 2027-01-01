@php($field = kauth()->loginField())

<x-kal::layout.guest :title="__('k::auth.login.title')" :cardTitle="__('k::auth.login.card_title')">

    @session('status')
        <div class="mb-4 text-sm font-medium text-fg-success">
            {{ $value }}
        </div>
    @endsession

    <x-kal::form method="POST" action="{{ route('login') }}">
        <!-- Email Address -->
        <x-kal::form.input :type="$field->type" :label="__($field->label)" :id="$field->name" class="text-base" :value="old($field->name)" required autofocus autocomplete="username" />

        <!-- Password -->
        <x-kal::form.input type="password" :label="__('k::text.input.password')" id="password" class="text-base" required autocomplete="current-password" />

        <!-- Remember Me -->
        <div class="flex items-center justify-between">
            <x-kal::form.input type="checkbox" id="remember" :label="__('k::text.input.remember_me')" />
            @if(Route::has('password.request'))
                <x-kal::link href="{{ route('password.request') }}" class="text-sm" :text="__('k::auth.login.password_reset')" />
            @endif
        </div>

        <!-- Submit btn -->
        <x-kal::partials.form-btn>{{ __('k::auth.login.btn') }}</x-kal::partials.form-btn>

        <!-- Register link -->
        @if(Route::has('register'))
            <x-kal::form.question-link :value="__('k::auth.login.question')" :link="__('k::auth.login.question_link')" href="{{ route('register') }}" />
        @endif
    </x-kal::form>

</x-kal::layout.guest>
