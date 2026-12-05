@php
    $username = config('fortify.username', 'email');
    $registerRoute = \Studeo\Identity\Screens::name('register');
    $forgotRoute = \Studeo\Identity\Screens::name('password.request');
@endphp
<x-identity-livewire::guest>
    <form id="login-form" method="POST" action="{{ route('login.store') }}" data-identity-form class="flex flex-col gap-6">
        @csrf
        <div class="flex flex-col gap-2">
            <x-studeo::heading level="1" size="lg">{{ __('identity-livewire::login.title') }}</x-studeo::heading>
            <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::login.intro') }}</x-studeo::text>
        </div>

        @if (session('status'))
            <x-studeo::alert variant="success" data-identity-status>{{ session('status') }}</x-studeo::alert>
        @endif

        @if ($errors->any())
            <x-studeo::alert variant="danger" tabindex="-1" data-identity-error-summary>
                <x-slot:title>{{ __('identity-livewire::login.error_title') }}</x-slot:title>
                {{ $errors->first() }}
            </x-studeo::alert>
        @endif

        <div class="flex flex-col gap-4">
            <x-studeo::input id="login_identifier" :name="$username" type="text" :label="__('identity-livewire::login.identifier')" :value="old($username)" autocomplete="{{ \Studeo\Identity\Screens::available('account.passkeys.index') ? 'username webauthn' : 'username' }}" autocapitalize="none" autocorrect="off" spellcheck="false" required :autofocus="! $errors->any()" />
            <x-studeo::input id="password" name="password" type="password" :label="__('identity-livewire::login.password')" viewable autocomplete="current-password" required />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-studeo::checkbox id="remember" name="remember" value="1" :label="__('identity-livewire::login.remember')" />
            @if (Route::has($forgotRoute))
                <x-studeo::link :href="route($forgotRoute)" wire:navigate class="text-sm">{{ __('identity-livewire::login.forgot') }}</x-studeo::link>
            @endif
        </div>

        <x-studeo::button id="login-submit" type="submit" variant="primary" size="lg" class="data-studeo-loading:opacity-70">{{ __('identity-livewire::login.submit') }}</x-studeo::button>

        <x-identity-livewire::passkey-button mode="login" remember="remember" />
    </form>

    @if (Route::has($registerRoute))
        <x-slot:footer>
            <span>{{ __('identity-livewire::login.no_account') }}</span>
            <x-studeo::link :href="route($registerRoute)" wire:navigate>{{ __('identity-livewire::login.create_account') }}</x-studeo::link>
        </x-slot:footer>
    @endif
</x-identity-livewire::guest>
