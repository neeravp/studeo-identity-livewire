@props(['mode', 'remember' => null])
@php
    $names = ['login' => ['passkey.login-options', 'passkey.login'], 'confirm' => ['passkey.confirm-options', 'passkey.confirm']][$mode];
@endphp
@if (\Studeo\Identity\Screens::available('account.passkeys.index') && Route::has($names[0]) && Route::has($names[1]))
    <div class="flex flex-col gap-4">
        <x-studeo::alert variant="danger" tabindex="-1" data-identity-passkey-error hidden>{{ __('identity-livewire::passkey.failed') }}</x-studeo::alert>
        <p class="flex items-center gap-3 text-sm text-(color:--studeo-color-text-muted)" aria-hidden="true">
            <span class="h-px flex-1 bg-(color:--studeo-color-border)"></span>{{ __('identity-livewire::passkey.or') }}<span class="h-px flex-1 bg-(color:--studeo-color-border)"></span>
        </p>
        <x-studeo::button id="{{ $mode }}-passkey" type="button" variant="secondary" size="lg" hidden data-identity-passkey="{{ $mode }}" data-identity-passkey-options="{{ route($names[0], absolute: false) }}" data-identity-passkey-submit="{{ route($names[1], absolute: false) }}" :data-identity-passkey-remember="$remember">{{ __('identity-livewire::passkey.use') }}</x-studeo::button>
    </div>
@endif
