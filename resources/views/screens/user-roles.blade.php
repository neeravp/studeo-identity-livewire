<x-identity-livewire::signed-in current="admin.users.index">
    <div class="flex flex-col gap-3">
        @if ($backHref)
            <x-studeo::link data-identity-user-back variant="subtle" :href="$backHref" wire:navigate>{{ __('identity-livewire::roles.user_back') }}</x-studeo::link>
        @endif
        <x-studeo::heading level="1" size="xl">{{ __('identity-livewire::roles.user_title') }}</x-studeo::heading>
    </div>

    <x-identity-livewire::account-section :title="__('identity-livewire::roles.user_section', ['name' => $target->name])" :text="__('identity-livewire::roles.user_section_text')">
        <form id="user-roles-form" wire:submit="save" class="flex flex-col gap-4">
            <fieldset data-identity-user-roles-field class="flex flex-col gap-3">
                <legend class="sr-only">{{ __('identity-livewire::roles.user_section', ['name' => $target->name]) }}</legend>
                @forelse ($target->assignable as $role)
                    <x-studeo::checkbox id="user_role_{{ $role->slug }}" wire:model="roles" value="{{ $role->slug }}" :label="$role->name" :hint="$role->description" />
                @empty
                    <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::roles.user_none') }}</x-studeo::text>
                @endforelse
                @if ($errors->first('roles'))
                    <x-studeo::error>{{ $errors->first('roles') }}</x-studeo::error>
                @endif
            </fieldset>

            @if ($fixed !== [])
                <div data-identity-roles-fixed class="flex flex-col gap-1 text-sm">
                    <x-studeo::heading level="3" size="sm">{{ __('identity-livewire::roles.user_fixed') }}</x-studeo::heading>
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($fixed as $slug)
                            <li><code>{{ $slug }}</code></li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex justify-end">
                <x-studeo::button id="user-roles-save" type="submit" variant="primary" size="lg" wire:loading.attr="disabled">{{ __('identity-livewire::roles.user_save') }}</x-studeo::button>
            </div>
        </form>
    </x-identity-livewire::account-section>
</x-identity-livewire::signed-in>
