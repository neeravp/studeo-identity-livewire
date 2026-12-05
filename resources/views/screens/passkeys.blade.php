<x-identity-livewire::signed-in current="account.passkeys.index">
    <x-studeo::heading level="1" size="xl">{{ __('identity-livewire::account.passkeys_title') }}</x-studeo::heading>

    <x-identity-livewire::account-section :title="__('identity-livewire::account.passkeys_list_title')" :text="__('identity-livewire::account.passkeys_list_text')">
        @if ($passkeys === [])
            <x-studeo::text id="passkeys-empty" variant="muted">{{ __('identity-livewire::account.passkeys_empty') }}</x-studeo::text>
        @else
            <ul id="passkeys-list" class="flex flex-col divide-y divide-(color:--studeo-color-border)">
                @foreach ($passkeys as $passkey)
                    <li data-identity-passkey-item wire:key="passkey-{{ $passkey->id }}" class="flex items-center justify-between gap-4 py-3">
                        <div class="flex min-w-0 flex-col gap-1">
                            <span data-identity-passkey-name class="font-medium">{{ $passkey->name }}</span>
                            <x-studeo::text variant="muted" size="sm">
                                {{ __('identity-livewire::account.passkeys_added_on', ['date' => $passkey->createdAt === null ? '' : \Illuminate\Support\Carbon::parse($passkey->createdAt)->translatedFormat('j M Y')]) }}
                                ·
                                {{ $passkey->lastUsedAt === null ? __('identity-livewire::account.passkeys_never_used') : __('identity-livewire::account.passkeys_last_used', ['when' => \Illuminate\Support\Carbon::parse($passkey->lastUsedAt)->diffForHumans()]) }}
                            </x-studeo::text>
                        </div>
                        <x-studeo::button type="button" data-identity-open="#passkey-remove-{{ $passkey->id }}" variant="secondary" size="md">{{ __('identity-livewire::account.passkeys_remove') }}</x-studeo::button>

                        <x-studeo::dialog id="passkey-remove-{{ $passkey->id }}" size="sm" blur="md">
                            <x-slot:title>{{ __('identity-livewire::account.passkeys_remove_title', ['name' => $passkey->name]) }}</x-slot:title>
                            <x-studeo::text>{{ __('identity-livewire::account.passkeys_remove_text') }}</x-studeo::text>
                            @if (count($passkeys) === 1)
                                <x-studeo::text variant="muted" class="mt-3">{{ __('identity-livewire::account.passkeys_remove_last') }}</x-studeo::text>
                            @endif
                            <x-slot:footer>
                                {{-- Both buttons close the dialog natively (a form with the method dialog); the red one also calls the action. --}}
                                <form method="dialog" class="flex items-center gap-4">
                                    <x-studeo::button type="submit" data-identity-passkey-remove-cancel variant="ghost" size="lg">{{ __('identity-livewire::account.passkeys_cancel') }}</x-studeo::button>
                                    <x-studeo::button type="submit" data-identity-passkey-remove-confirm wire:click="remove('{{ $passkey->id }}')" variant="danger" size="lg">{{ __('identity-livewire::account.passkeys_remove_confirm') }}</x-studeo::button>
                                </form>
                            </x-slot:footer>
                        </x-studeo::dialog>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-identity-livewire::account-section>

    <x-identity-livewire::account-section :title="__('identity-livewire::account.passkeys_add_title')" :text="__('identity-livewire::account.passkeys_add_text')">
        <div data-identity-passkey-scope class="flex flex-col gap-4">
            <x-studeo::alert variant="info" data-identity-passkey-unsupported hidden>{{ __('identity-livewire::account.passkeys_unsupported') }}</x-studeo::alert>
            <x-studeo::alert variant="danger" tabindex="-1" data-identity-passkey-error hidden>{{ __('identity-livewire::account.passkeys_failed') }}</x-studeo::alert>
            <x-studeo::input id="passkey_name" wire:model="name" :label="__('identity-livewire::account.passkeys_name')" :hint="__('identity-livewire::account.passkeys_name_hint')" maxlength="100" autocomplete="off" />
            <div class="flex justify-end">
                <x-studeo::button id="passkey-add" type="button" variant="primary" size="lg" data-identity-passkey="register" data-identity-passkey-name-field="#passkey_name" data-identity-passkey-options="{{ route('passkey.registration-options', absolute: false) }}" data-identity-passkey-submit="{{ route('passkey.store', absolute: false) }}">{{ __('identity-livewire::account.passkeys_add') }}</x-studeo::button>
            </div>
        </div>
    </x-identity-livewire::account-section>
</x-identity-livewire::signed-in>
