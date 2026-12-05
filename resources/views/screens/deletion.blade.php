<x-identity-livewire::signed-in current="account.deletion.show">
    <x-studeo::heading level="1" size="xl">{{ __('identity-livewire::account.deletion_title') }}</x-studeo::heading>

    <x-identity-livewire::account-section :title="__('identity-livewire::account.deletion_section')" :text="__('identity-livewire::account.deletion_section_text')">
        <form id="deletion-form" wire:submit="delete" class="flex flex-col gap-4">
            @if ($refusal)
                <x-studeo::alert variant="danger" data-identity-deletion-refusal>
                    <x-slot:title>{{ __('identity-livewire::account.deletion_refused_title') }}</x-slot:title>
                    {{ $refusal }}
                </x-studeo::alert>
            @endif

            <x-studeo::checkbox id="deletion_understood" wire:model="understood" :label="__('identity-livewire::account.deletion_understood')" :error="$errors->first('understood')" />

            <div class="flex justify-end">
                <x-studeo::button id="deletion-submit" type="submit" variant="danger" size="lg">{{ __('identity-livewire::account.deletion_submit') }}</x-studeo::button>
            </div>
        </form>
    </x-identity-livewire::account-section>
</x-identity-livewire::signed-in>
