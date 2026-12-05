@php
    $tierOptions = array_map(fn (string $tierName): array => ['value' => $tierName, 'label' => \Studeo\IdentityLivewire\Livewire\RoleTiers::label($tierName)], $tiers);
    $domainOptions = array_map(fn (string $domainName): array => ['value' => $domainName, 'label' => $domainName], $domains);
@endphp
<x-identity-livewire::signed-in current="admin.roles.index">
    <div class="flex flex-col gap-3">
        <x-studeo::link data-identity-role-back variant="subtle" :href="route(\Studeo\Identity\Screens::name('admin.roles.show'), ['role' => $role->slug])" wire:navigate>{{ __('identity-livewire::roles.edit_back') }}</x-studeo::link>
        <x-studeo::heading level="1" size="xl">{{ __('identity-livewire::roles.edit_title') }}: {{ $role->name }}</x-studeo::heading>
    </div>

    <x-identity-livewire::account-section :title="__('identity-livewire::roles.edit_details')" :text="__('identity-livewire::roles.edit_details_text')">
        <form id="edit-role-details-form" wire:submit="saveDetails" class="flex flex-col gap-4">
            <x-studeo::input id="role_name" wire:model="name" :label="__('identity-livewire::roles.field_name')" :error="$errors->first('name')" autocomplete="off" maxlength="255" required />

            <x-studeo::textarea id="role_description" wire:model="description" :label="__('identity-livewire::roles.field_description')" maxlength="500" counter :error="$errors->first('description')" />

            <x-studeo::select id="role_tier" wire:model.live="tier" :label="__('identity-livewire::roles.field_tier')" :value="$tier" :options="$tierOptions" :error="$errors->first('tier')" />

            @if ($takesDomain)
                <div data-identity-role-domain-field>
                    <x-studeo::select id="role_domain" wire:model="domain" :label="__('identity-livewire::roles.field_domain')" :hint="$tier === 'domain_admin' ? __('identity-livewire::roles.field_domain_required') : __('identity-livewire::roles.field_domain_optional')"
                        :placeholder="$tier === 'domain_admin' ? __('identity-livewire::roles.field_domain_choose') : __('identity-livewire::roles.field_domain_none')" :value="$domain" :options="$domainOptions" :error="$errors->first('domain')" />
                </div>
            @endif

            <div class="flex justify-end">
                <x-studeo::button id="edit-role-details-save" type="submit" variant="primary" size="lg" wire:loading.attr="disabled">{{ __('identity-livewire::roles.edit_details_save') }}</x-studeo::button>
            </div>
        </form>
    </x-identity-livewire::account-section>

    <x-identity-livewire::account-section :title="__('identity-livewire::roles.edit_abilities')" :text="$role->domain ? __('identity-livewire::roles.edit_abilities_domain', ['domain' => $role->domain]) : __('identity-livewire::roles.edit_abilities_text')">
        <form id="edit-role-abilities-form" wire:submit="saveAbilities" class="flex flex-col gap-4">
            <fieldset data-identity-role-abilities-field class="flex flex-col gap-3">
                <legend class="sr-only">{{ __('identity-livewire::roles.edit_abilities') }}</legend>
                @forelse ($offered as $ability)
                    <x-studeo::checkbox id="role_ability_{{ $loop->index }}" wire:model="abilities" value="{{ $ability }}" :label="$ability" />
                @empty
                    <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::roles.edit_abilities_none') }}</x-studeo::text>
                @endforelse
                @if ($errors->first('abilities'))
                    <x-studeo::error>{{ $errors->first('abilities') }}</x-studeo::error>
                @endif
            </fieldset>

            <div class="flex justify-end">
                <x-studeo::button id="edit-role-abilities-save" type="submit" variant="primary" size="lg" wire:loading.attr="disabled">{{ __('identity-livewire::roles.edit_abilities_save') }}</x-studeo::button>
            </div>
        </form>
    </x-identity-livewire::account-section>
</x-identity-livewire::signed-in>
