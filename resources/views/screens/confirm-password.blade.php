<x-identity-livewire::guest>
    <form id="confirm-form" method="POST" action="{{ route('password.confirm.store') }}" data-identity-form data-identity-enhance data-identity-go="{{ $go }}" class="flex flex-col gap-6">
        @csrf
        <div class="flex flex-col gap-2">
            <x-studeo::heading level="1" size="lg">{{ __('identity-livewire::confirm.title') }}</x-studeo::heading>
            <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::confirm.intro') }}</x-studeo::text>
        </div>

        <x-studeo::alert variant="danger" tabindex="-1" data-identity-error-summary :hidden="! $errors->any()">
            <x-slot:title>{{ __('identity-livewire::confirm.error_title') }}</x-slot:title>
            <ul data-identity-error-list class="list-disc pl-4">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </x-studeo::alert>

        <x-studeo::input id="confirm_password" name="password" type="password" :label="__('identity-livewire::confirm.password')" viewable autocomplete="current-password" required :autofocus="! $errors->any()" />

        <x-studeo::button id="confirm-submit" type="submit" variant="primary" size="lg" class="data-studeo-loading:opacity-70">{{ __('identity-livewire::confirm.submit') }}</x-studeo::button>

        <x-identity-livewire::passkey-button mode="confirm" />
    </form>
</x-identity-livewire::guest>
