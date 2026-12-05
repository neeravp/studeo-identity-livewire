<x-identity-livewire::signed-in current="admin.users.index">
    <div class="flex flex-col gap-2">
        <x-studeo::heading level="1" size="xl">{{ __('identity-livewire::admin.handover_title') }}</x-studeo::heading>
        <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::admin.handover_text') }}</x-studeo::text>
    </div>

    <x-identity-livewire::account-section :title="__('identity-livewire::admin.handover_section')" :text="__('identity-livewire::admin.handover_section_text')">
        <form id="handover-form" wire:submit="handOver" class="flex flex-col gap-4">
            @if ($errors->has('user'))
                <x-studeo::alert variant="danger" data-identity-handover-refusal>
                    <x-slot:title>{{ __('identity-livewire::admin.handover_refused_title') }}</x-slot:title>
                    {{ $errors->first('user') }}
                </x-studeo::alert>
            @endif

            <x-studeo::input id="handover_search" type="search" wire:model.live.debounce.400ms="search" :label="__('identity-livewire::admin.handover_search')" autocomplete="off" />

            @if ($candidates === [])
                <x-studeo::text variant="muted" size="sm" data-identity-handover-none>{{ __('identity-livewire::admin.handover_none') }}</x-studeo::text>
            @else
                <x-studeo::select id="handover_target" wire:model="target" :label="__('identity-livewire::admin.handover_target')" :placeholder="__('identity-livewire::admin.handover_choose')"
                    :value="$target" :options="array_map(fn ($row): array => ['value' => (string) $row->id, 'label' => $row->name.' ('.$row->email.')'], $candidates)" :error="$errors->first('target')" />
            @endif
            @if ($truncated)
                <x-studeo::text variant="muted" size="sm" data-identity-handover-truncated>{{ __('identity-livewire::admin.handover_truncated') }}</x-studeo::text>
            @endif

            <x-studeo::checkbox id="handover_understood" wire:model="understood" :label="__('identity-livewire::admin.handover_understood')" :error="$errors->first('understood')" />

            <div class="flex justify-end">
                <x-studeo::button id="handover-submit" type="submit" variant="danger" size="lg" wire:loading.attr="disabled">{{ __('identity-livewire::admin.handover_submit') }}</x-studeo::button>
            </div>
        </form>
    </x-identity-livewire::account-section>
</x-identity-livewire::signed-in>
