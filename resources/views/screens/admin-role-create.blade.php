@php
    $tierOptions = array_map(fn (string $tierName): array => ['value' => $tierName, 'label' => \Studeo\IdentityLivewire\Livewire\RoleTiers::label($tierName)], $tiers);
    $domainOptions = array_map(fn (string $domainName): array => ['value' => $domainName, 'label' => $domainName], $domains);
@endphp
<x-identity-livewire::signed-in current="admin.roles.index">
    <x-studeo::heading level="1" size="xl">{{ __('identity-livewire::roles.create_title') }}</x-studeo::heading>

    <x-identity-livewire::account-section :title="__('identity-livewire::roles.create_section')" :text="__('identity-livewire::roles.create_section_text')">
        <form id="create-role-form" wire:submit="save" class="flex flex-col gap-4">
            <x-studeo::input id="role_name" wire:model="name" :label="__('identity-livewire::roles.field_name')" :error="$errors->first('name')" autocomplete="off" maxlength="255" required />

            <div data-identity-live="checkSlug" data-identity-debounce="600" class="flex flex-col gap-2">
                <x-studeo::input id="role_slug" wire:model="slug" :label="__('identity-livewire::roles.field_slug')" :hint="__('identity-livewire::roles.field_slug_hint')" :error="$errors->first('slug')" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="255" required />
                <div aria-live="polite" class="grid min-h-5 text-sm">
                    <p data-identity-state="available" aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-success-text)">{{ __('identity-livewire::roles.slug_available') }}</p>
                    <p data-identity-state="taken" data-identity-bad aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-danger-text)">{{ __('identity-livewire::roles.slug_taken') }}</p>
                    <p data-identity-state="reserved" data-identity-bad aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-danger-text)">{{ __('identity-livewire::roles.slug_reserved') }}</p>
                    <p data-identity-state="invalid_format" data-identity-bad aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-danger-text)">{{ __('identity-livewire::roles.slug_invalid') }}</p>
                    <p data-identity-state="throttled" data-identity-template="{{ __('identity-livewire::account.throttled', ['seconds' => ':seconds']) }}" aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-text-muted)">{{ __('identity-livewire::account.throttled', ['seconds' => '60']) }}</p>
                </div>
            </div>

            <x-studeo::textarea id="role_description" wire:model="description" :label="__('identity-livewire::roles.field_description')" maxlength="500" counter :error="$errors->first('description')" />

            <x-studeo::select id="role_tier" wire:model.live="tier" :label="__('identity-livewire::roles.field_tier')" :value="$tier" :options="$tierOptions" :error="$errors->first('tier')" />

            @if ($takesDomain)
                <div data-identity-role-domain-field>
                    <x-studeo::select id="role_domain" wire:model="domain" :label="__('identity-livewire::roles.field_domain')" :hint="$tier === 'domain_admin' ? __('identity-livewire::roles.field_domain_required') : __('identity-livewire::roles.field_domain_optional')"
                        :placeholder="$tier === 'domain_admin' ? __('identity-livewire::roles.field_domain_choose') : __('identity-livewire::roles.field_domain_none')" :value="$domain" :options="$domainOptions" :error="$errors->first('domain')" />
                </div>
            @endif

            <div class="flex items-center justify-between gap-3">
                <x-studeo::link variant="subtle" :href="\Studeo\Identity\Screens::path('admin.roles.index')" wire:navigate>{{ __('identity-livewire::roles.create_back') }}</x-studeo::link>
                <x-studeo::button id="create-role-save" type="submit" variant="primary" size="lg">{{ __('identity-livewire::roles.create_save') }}</x-studeo::button>
            </div>
        </form>
    </x-identity-livewire::account-section>
</x-identity-livewire::signed-in>
