<x-identity-livewire::signed-in current="account.username.edit">
    <x-studeo::heading level="1" size="xl">{{ __('identity-livewire::account.username_title') }}</x-studeo::heading>

    <x-identity-livewire::account-section :title="__('identity-livewire::account.username_section')" :text="__('identity-livewire::account.username_section_text')">
        <form id="username-form" wire:submit="save" class="flex flex-col gap-4">
            <div data-identity-live="checkUsername" data-identity-debounce="600" class="flex flex-col gap-2">
                <x-studeo::input id="username_username" wire:model="username" :label="__('identity-livewire::account.username_label')" :error="$errors->first('username')" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="30" required />
                <div aria-live="polite" class="grid min-h-5 text-sm">
                    <p data-identity-state="available" aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-success-text)">{{ __('identity-livewire::account.username_available') }}</p>
                    <p data-identity-state="unchanged" aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-text-muted)">{{ __('identity-livewire::account.username_unchanged') }}</p>
                    <p data-identity-state="taken" data-identity-bad aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-danger-text)">{{ __('identity-livewire::account.username_taken') }}</p>
                    <p data-identity-state="reserved" data-identity-bad aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-danger-text)">{{ __('identity-livewire::account.username_reserved') }}</p>
                    <p data-identity-state="invalid_format" data-identity-bad aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-danger-text)">{{ __('identity-livewire::account.username_invalid') }}</p>
                    <p data-identity-state="cooldown" data-identity-bad aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-danger-text)">{{ __('identity-livewire::account.username_cooldown') }}</p>
                    <p data-identity-state="throttled" data-identity-template="{{ __('identity-livewire::account.throttled', ['seconds' => ':seconds']) }}" aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-text-muted)">{{ __('identity-livewire::account.throttled', ['seconds' => '60']) }}</p>
                </div>
            </div>
            <div class="flex justify-end">
                <x-studeo::button id="username-save" type="submit" variant="primary" size="lg">{{ __('identity-livewire::account.username_save') }}</x-studeo::button>
            </div>
        </form>
    </x-identity-livewire::account-section>
</x-identity-livewire::signed-in>
