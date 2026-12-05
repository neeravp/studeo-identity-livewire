<x-identity-livewire::signed-in current="account.email.edit">
    <x-studeo::heading level="1" size="xl">{{ __('identity-livewire::account.email_title') }}</x-studeo::heading>

    <x-identity-livewire::account-section :title="__('identity-livewire::account.email_section')" :text="__('identity-livewire::account.email_section_text')">
        <div class="flex flex-col gap-4">
            <p data-identity-current-email class="text-base text-(color:--studeo-color-text)">
                {{ $current }}
                <span class="text-sm text-(color:--studeo-color-text-muted)">{{ $verified ? __('identity-livewire::account.email_verified') : __('identity-livewire::account.email_unverified') }}</span>
            </p>

            @if ($pending)
                <x-studeo::alert variant="info" data-identity-pending-email>
                    <x-slot:title>{{ __('identity-livewire::account.email_pending_title') }}</x-slot:title>
                    {{ __('identity-livewire::account.email_pending', ['address' => $pending]) }}
                </x-studeo::alert>
            @endif

            <form id="email-form" wire:submit="save" class="flex flex-col gap-4">
                <div data-identity-live="checkEmail" data-identity-needs="@" data-identity-debounce="600" class="flex flex-col gap-2">
                    <x-studeo::input id="email_email" wire:model="email" type="email" :label="__('identity-livewire::account.email_label')" :error="$errors->first('email')" autocomplete="email" inputmode="email" autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="255" required />
                    <div aria-live="polite" class="grid min-h-5 text-sm">
                        <p data-identity-state="available" aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-success-text)">{{ __('identity-livewire::register.email_available') }}</p>
                        <p data-identity-state="unchanged" aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-text-muted)">{{ __('identity-livewire::account.email_unchanged') }}</p>
                        <p data-identity-state="taken" data-identity-bad aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-danger-text)">{{ __('identity-livewire::register.email_taken') }}</p>
                        <p data-identity-state="invalid_format" data-identity-bad aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-danger-text)">{{ __('identity-livewire::register.email_invalid') }}</p>
                        <p data-identity-state="throttled" data-identity-template="{{ __('identity-livewire::account.throttled', ['seconds' => ':seconds']) }}" aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-text-muted)">{{ __('identity-livewire::account.throttled', ['seconds' => '60']) }}</p>
                    </div>
                </div>
                <div class="flex justify-end">
                    <x-studeo::button id="email-save" type="submit" variant="primary" size="lg">{{ __('identity-livewire::account.email_save') }}</x-studeo::button>
                </div>
            </form>
        </div>
    </x-identity-livewire::account-section>
</x-identity-livewire::signed-in>
