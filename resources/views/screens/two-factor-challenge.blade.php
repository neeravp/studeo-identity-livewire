<x-identity-livewire::guest>
    <form id="two-factor-form" method="POST" action="{{ route('two-factor.login.store') }}" data-identity-form class="flex flex-col gap-6">
        @csrf
        <div class="flex flex-col gap-2">
            <x-studeo::heading level="1" size="lg">{{ __('identity-livewire::two-factor.title') }}</x-studeo::heading>
            <x-studeo::text variant="muted" size="sm">{{ $recovery ? __('identity-livewire::two-factor.intro_recovery') : __('identity-livewire::two-factor.intro_code') }}</x-studeo::text>
        </div>

        @if ($errors->any())
            <x-studeo::alert variant="danger" tabindex="-1" data-identity-error-summary>
                <x-slot:title>{{ __('identity-livewire::two-factor.error_title') }}</x-slot:title>
                {{ $errors->first() }}
            </x-studeo::alert>
        @endif

        @if ($recovery)
            <x-studeo::input id="two_factor_recovery_code" name="recovery_code" type="text" :label="__('identity-livewire::two-factor.recovery')" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" required :autofocus="! $errors->any()" />
        @else
            <x-studeo::input id="two_factor_code" name="code" type="text" :label="__('identity-livewire::two-factor.code')" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required :autofocus="! $errors->any()" />
        @endif

        <x-studeo::button id="two-factor-submit" type="submit" variant="primary" size="lg" class="data-studeo-loading:opacity-70">{{ __('identity-livewire::two-factor.submit') }}</x-studeo::button>
    </form>

    <x-slot:footer>
        @if ($recovery)
            <x-studeo::link :href="route('two-factor.login')">{{ __('identity-livewire::two-factor.use_code') }}</x-studeo::link>
        @else
            <x-studeo::link :href="route('two-factor.login', ['recovery' => 1])">{{ __('identity-livewire::two-factor.use_recovery') }}</x-studeo::link>
        @endif
    </x-slot:footer>
</x-identity-livewire::guest>
