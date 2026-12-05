@php
    $tierVariants = ['global_admin' => 'warning', 'domain_admin' => 'info', 'ordinary' => 'neutral'];
@endphp
<x-identity-livewire::signed-in current="admin.roles.index">
    <div class="flex flex-col gap-3">
        <x-studeo::link data-identity-role-back variant="subtle" :href="\Studeo\Identity\Screens::path('admin.roles.index')" wire:navigate>{{ __('identity-livewire::roles.show_back') }}</x-studeo::link>
        <div class="flex flex-col gap-2">
            <x-studeo::heading level="1" size="xl">{{ $role->name }}</x-studeo::heading>
            <div class="flex flex-wrap items-center gap-2">
                @if ($role->owner)
                    <x-studeo::badge data-identity-role-owner variant="success">{{ __('identity-livewire::roles.owner_badge') }}</x-studeo::badge>
                @endif
                <x-studeo::badge data-identity-role-tier="{{ $role->tier }}" :variant="$tierVariants[$role->tier] ?? 'neutral'">{{ \Studeo\IdentityLivewire\Livewire\RoleTiers::label($role->tier) }}</x-studeo::badge>
                @if ($role->domain)
                    <x-studeo::badge data-identity-role-domain="{{ $role->domain }}" variant="neutral">{{ $role->domain }}</x-studeo::badge>
                @endif
            </div>
        </div>
    </div>

    <x-identity-livewire::account-section :title="__('identity-livewire::roles.show_details')">
        <dl data-identity-role-details class="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-[max-content_1fr]">
            <dt class="text-(color:--studeo-color-text-muted)">{{ __('identity-livewire::roles.col_slug') }}</dt>
            <dd><code>{{ $role->slug }}</code></dd>
            <dt class="text-(color:--studeo-color-text-muted)">{{ __('identity-livewire::roles.show_description') }}</dt>
            <dd>{{ $role->description ?? __('identity-livewire::roles.show_no_description') }}</dd>
            <dt class="text-(color:--studeo-color-text-muted)">{{ __('identity-livewire::roles.col_holders') }}</dt>
            <dd data-identity-role-holders="{{ $role->holders }}">{{ $role->holders }}</dd>
        </dl>
    </x-identity-livewire::account-section>

    <x-identity-livewire::account-section :title="__('identity-livewire::roles.show_abilities')" :text="$role->owner ? __('identity-livewire::roles.show_abilities_owner') : null">
        @if ($role->abilities === [])
            <x-studeo::text variant="muted" size="sm" data-identity-role-no-abilities>{{ __('identity-livewire::roles.show_no_abilities') }}</x-studeo::text>
        @else
            <ul data-identity-role-abilities class="flex flex-col gap-1 text-sm">
                @foreach ($role->abilities as $ability)
                    <li><code>{{ $ability }}</code></li>
                @endforeach
            </ul>
        @endif
    </x-identity-livewire::account-section>

    @if ($mayDefine)
        <x-identity-livewire::account-section :title="__('identity-livewire::roles.show_manage')">
            <div class="flex flex-wrap items-center justify-end gap-3">
                @if ($editHref)
                    <x-studeo::link data-identity-role-edit variant="button" :href="$editHref">{{ __('identity-livewire::roles.show_edit') }}</x-studeo::link>
                @endif
                <x-studeo::button data-identity-role-delete type="button" data-identity-open="#admin-role-delete-dialog" variant="danger" size="lg">{{ __('identity-livewire::roles.show_delete') }}</x-studeo::button>
            </div>

            <x-studeo::dialog id="admin-role-delete-dialog" size="sm" blur="md">
                <x-slot:title>{{ __('identity-livewire::roles.show_delete_title', ['name' => $role->name]) }}</x-slot:title>
                <x-studeo::text>{{ __('identity-livewire::roles.show_delete_warning') }}</x-studeo::text>
                <x-slot:footer>
                    {{-- Both buttons close the dialog natively (a form with the method dialog); the red one also calls the action. --}}
                    <form method="dialog" class="flex items-center gap-4">
                        <x-studeo::button type="submit" data-identity-role-delete-cancel variant="ghost" size="lg">{{ __('identity-livewire::roles.show_cancel') }}</x-studeo::button>
                        <x-studeo::button type="submit" data-identity-role-delete-confirm wire:click="destroy" variant="danger" size="lg">{{ __('identity-livewire::roles.show_delete_confirm') }}</x-studeo::button>
                    </form>
                </x-slot:footer>
            </x-studeo::dialog>
        </x-identity-livewire::account-section>
    @endif
</x-identity-livewire::signed-in>
