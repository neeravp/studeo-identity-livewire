<x-identity-livewire::signed-in current="account.two-factor.show">
    <x-studeo::heading level="1" size="xl">{{ __('identity-livewire::account.two_factor_title') }}</x-studeo::heading>

    @if ($state === 'refused')
        <x-studeo::alert variant="warning">{{ __('identity-livewire::account.two_factor_refused') }}</x-studeo::alert>
    @elseif ($state === 'off')
        <x-identity-livewire::account-section :title="__('identity-livewire::account.two_factor_off_title')" :text="__('identity-livewire::account.two_factor_off_text')">
            <div class="flex items-center justify-between gap-4">
                <x-studeo::text variant="muted">{{ __('identity-livewire::account.two_factor_off_status') }}</x-studeo::text>
                <x-studeo::button id="two-factor-enable" wire:click="enable" variant="primary" size="lg">{{ __('identity-livewire::account.two_factor_enable') }}</x-studeo::button>
            </div>
        </x-identity-livewire::account-section>
    @elseif ($state === 'setup')
        <x-identity-livewire::account-section :title="__('identity-livewire::account.two_factor_setup_title')" :text="__('identity-livewire::account.two_factor_setup_text')">
            <div class="flex flex-col gap-4">
                <div data-identity-qr role="img" aria-label="{{ __('identity-livewire::account.two_factor_qr_label') }}" class="self-start">{!! $qr !!}</div>
                <div class="flex flex-col gap-1">
                    <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::account.two_factor_key_label') }}</x-studeo::text>
                    <div class="flex flex-wrap items-center gap-3">
                        <code id="two-factor-key" class="break-all font-(family-name:--studeo-font-family-mono)">{{ $data->secretKey }}</code>
                        <x-studeo::button id="two-factor-copy-key" type="button" data-identity-copy="#two-factor-key" data-identity-copied-label="{{ __('identity-livewire::account.two_factor_copied') }}" variant="ghost" size="sm">
                            <span data-identity-copy-label aria-live="polite">{{ __('identity-livewire::account.two_factor_copy') }}</span>
                        </x-studeo::button>
                    </div>
                </div>
                <form id="two-factor-form" wire:submit="confirm" class="flex flex-col gap-4">
                    <x-studeo::code-input id="two-factor-code" wire:model="code" :label="__('identity-livewire::account.two_factor_code')" :hint="__('identity-livewire::account.two_factor_code_hint')" :error="$errors->first('code')" />
                    <div class="flex justify-end gap-3">
                        <x-studeo::button id="two-factor-cancel" type="button" wire:click="disable" variant="ghost" size="lg">{{ __('identity-livewire::account.two_factor_cancel') }}</x-studeo::button>
                        <x-studeo::button id="two-factor-confirm" type="submit" variant="primary" size="lg">{{ __('identity-livewire::account.two_factor_confirm') }}</x-studeo::button>
                    </div>
                </form>
            </div>
        </x-identity-livewire::account-section>
    @else
        <x-identity-livewire::account-section :title="__('identity-livewire::account.two_factor_on_title')" :text="__('identity-livewire::account.two_factor_on_text')">
            <div class="flex items-center justify-between gap-4">
                <x-studeo::alert variant="success">{{ __('identity-livewire::account.two_factor_on_status') }}</x-studeo::alert>
                <x-studeo::button id="two-factor-disable" type="button" data-identity-open="#two-factor-disable-dialog" variant="danger" size="lg">{{ __('identity-livewire::account.two_factor_disable') }}</x-studeo::button>
            </div>
        </x-identity-livewire::account-section>

        <x-identity-livewire::account-section :title="__('identity-livewire::account.two_factor_codes_title')" :text="__('identity-livewire::account.two_factor_codes_text')">
            <div class="flex flex-col gap-4">
                <ul id="two-factor-codes" class="grid grid-cols-1 gap-2 sm:grid-cols-2 font-(family-name:--studeo-font-family-mono)">
                    @foreach ($data->recoveryCodes as $recoveryCode)
                        <li>{{ $recoveryCode }}</li>
                    @endforeach
                </ul>
                <div class="flex justify-end gap-3">
                    <x-studeo::button id="two-factor-copy-codes" type="button" data-identity-copy="#two-factor-codes" data-identity-copied-label="{{ __('identity-livewire::account.two_factor_copied') }}" variant="ghost" size="lg">
                        <span data-identity-copy-label aria-live="polite">{{ __('identity-livewire::account.two_factor_copy_codes') }}</span>
                    </x-studeo::button>
                    <x-studeo::button id="two-factor-regenerate" wire:click="regenerate" variant="secondary" size="lg">{{ __('identity-livewire::account.two_factor_regenerate') }}</x-studeo::button>
                </div>
            </div>
        </x-identity-livewire::account-section>

        <x-studeo::dialog id="two-factor-disable-dialog" size="sm">
            <x-slot:title>{{ __('identity-livewire::account.two_factor_disable_title') }}</x-slot:title>
            <x-studeo::text>{{ __('identity-livewire::account.two_factor_disable_text') }}</x-studeo::text>
            <x-slot:footer>
                {{-- Both buttons close the dialog natively (a form with the method dialog); the red one also calls the action. --}}
                <form method="dialog" class="flex items-center gap-4">
                    <x-studeo::button id="two-factor-disable-cancel" type="submit" variant="ghost" size="lg">{{ __('identity-livewire::account.two_factor_cancel') }}</x-studeo::button>
                    <x-studeo::button id="two-factor-disable-confirm" type="submit" wire:click="disable" variant="danger" size="lg">{{ __('identity-livewire::account.two_factor_disable_confirm') }}</x-studeo::button>
                </form>
            </x-slot:footer>
        </x-studeo::dialog>
    @endif
</x-identity-livewire::signed-in>
