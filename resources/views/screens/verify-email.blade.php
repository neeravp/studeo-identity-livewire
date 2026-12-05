<x-identity-livewire::guest>
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-2">
            <x-studeo::heading level="1" size="lg">{{ __('identity-livewire::verify.title') }}</x-studeo::heading>
            <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::verify.intro', ['email' => data_get(auth()->user(), 'email')]) }}</x-studeo::text>
        </div>

        <form id="verify-form" method="POST" action="{{ route('verification.send') }}" data-identity-form data-identity-enhance class="flex flex-col gap-4">
            @csrf
            <x-studeo::alert variant="success" tabindex="-1" data-identity-outcome="sent" :hidden="! session('status')">
                <x-slot:title>{{ __('identity-livewire::verify.sent_title') }}</x-slot:title>
                {{ __('identity-livewire::verify.sent') }}
            </x-studeo::alert>
            <x-studeo::alert variant="warning" tabindex="-1" data-identity-outcome="throttled" data-identity-template="{{ __('identity-livewire::verify.throttled', ['seconds' => ':seconds']) }}" hidden>
                <span data-identity-outcome-text>{{ __('identity-livewire::verify.throttled', ['seconds' => ':seconds']) }}</span>
            </x-studeo::alert>

            <x-studeo::button id="verify-submit" type="submit" variant="primary" size="lg" class="data-studeo-loading:opacity-70">{{ __('identity-livewire::verify.resend') }}</x-studeo::button>
        </form>

        <form id="sign-out-form" method="POST" action="{{ route('logout') }}" class="flex justify-center">
            @csrf
            <x-studeo::button id="sign-out" type="submit" variant="ghost">{{ __('identity-livewire::verify.sign_out') }}</x-studeo::button>
        </form>
    </div>
</x-identity-livewire::guest>
