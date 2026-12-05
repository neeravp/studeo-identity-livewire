@php
    $loginRoute = \Studeo\Identity\Screens::name('login');
@endphp
<x-identity-livewire::guest>
    <form id="forgot-form" method="POST" action="{{ route('password.email') }}" data-identity-form data-identity-enhance class="flex flex-col gap-6">
        @csrf
        <div class="flex flex-col gap-2">
            <x-studeo::heading level="1" size="lg">{{ __('identity-livewire::forgot.title') }}</x-studeo::heading>
            <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::forgot.intro') }}</x-studeo::text>
        </div>

        <x-studeo::alert variant="success" tabindex="-1" data-identity-outcome="sent" :hidden="! session('status')">
            <x-slot:title>{{ __('identity-livewire::forgot.sent_title') }}</x-slot:title>
            {{ __('identity-livewire::forgot.sent') }}
        </x-studeo::alert>
        <x-studeo::alert variant="warning" tabindex="-1" data-identity-outcome="throttled" data-identity-template="{{ __('identity-livewire::forgot.throttled', ['seconds' => ':seconds']) }}" hidden>
            <span data-identity-outcome-text>{{ __('identity-livewire::forgot.throttled', ['seconds' => ':seconds']) }}</span>
        </x-studeo::alert>
        <x-studeo::alert variant="danger" tabindex="-1" data-identity-error-summary :hidden="! $errors->any()">
            <x-slot:title>{{ __('identity-livewire::forgot.error_title') }}</x-slot:title>
            <ul data-identity-error-list class="list-disc pl-4">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </x-studeo::alert>

        <x-studeo::input id="forgot_email" name="email" type="email" :label="__('identity-livewire::forgot.email')" :value="old('email')" autocomplete="email" inputmode="email" autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="255" required :autofocus="! $errors->any() && ! session('status')" />

        <x-studeo::button id="forgot-submit" type="submit" variant="primary" size="lg" class="data-studeo-loading:opacity-70">{{ __('identity-livewire::forgot.submit') }}</x-studeo::button>
    </form>

    @if (Route::has($loginRoute))
        <x-slot:footer>
            <x-studeo::link :href="route($loginRoute)" wire:navigate>{{ __('identity-livewire::forgot.back') }}</x-studeo::link>
        </x-slot:footer>
    @endif
</x-identity-livewire::guest>
