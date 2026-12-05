<x-identity-livewire::signed-in current="account.password.edit">
    <x-studeo::heading level="1" size="xl">{{ __('identity-livewire::account.password_title') }}</x-studeo::heading>

    <x-identity-livewire::account-section :title="__('identity-livewire::account.password_section')" :text="__('identity-livewire::account.password_section_text')">
        <form id="password-form" wire:submit="save" class="flex flex-col gap-4">
            <x-studeo::input id="password_current_password" wire:model="current_password" type="password" :label="__('identity-livewire::account.password_current')" :error="$errors->first('current_password')" viewable autocomplete="current-password" required />

            <x-identity-livewire::password-fields prefix="password" :requirements="$requirements" model />

            <div class="flex justify-end">
                <x-studeo::button id="password-save" type="submit" variant="primary" size="lg">{{ __('identity-livewire::account.password_save') }}</x-studeo::button>
            </div>
        </form>
    </x-identity-livewire::account-section>
</x-identity-livewire::signed-in>
