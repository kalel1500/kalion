<x-kal::layout.guest :title="__('k::auth.confirm_password.title')" :cardTitle="__('k::auth.confirm_password.card_title')">

    <x-slot:cardText>{{ __('k::auth.confirm_password.card_text') }}</x-slot:cardText>

    <x-kal::form method="POST" action="{{ route('password.confirm.store') }}" class="mt-4 lg:mt-5">
        <!-- Password -->
        <x-kal::form.input type="password" :label="__('k::text.input.password')" id="password" required autofocus autocomplete="current-password" />

        <x-kal::partials.form-btn>{{ __('k::auth.confirm_password.btn') }}</x-kal::partials.form-btn>
    </x-kal::form>

</x-kal::layout.guest>
