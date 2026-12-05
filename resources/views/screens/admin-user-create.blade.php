<x-identity-livewire::signed-in current="admin.users.index">
    <x-studeo::heading level="1" size="xl">{{ __('identity-livewire::admin.create_title') }}</x-studeo::heading>

    <x-identity-livewire::account-section :title="__('identity-livewire::admin.create_section')" :text="__('identity-livewire::admin.create_section_text')">
        <form id="create-user-form" wire:submit="save" class="flex flex-col gap-4">
            @if ($alert)
                <x-studeo::alert variant="danger" data-identity-form-alert>
                    <x-slot:title>{{ __('identity-livewire::admin.create_failed_title') }}</x-slot:title>
                    {{ $alert }}
                </x-studeo::alert>
            @endif

            <x-studeo::input id="create_name" wire:model="name" :label="__('identity-livewire::admin.create_name')" :error="$errors->first('name')" autocomplete="off" maxlength="255" required />

            <div data-identity-live="checkEmail" data-identity-needs="@" data-identity-debounce="600" class="flex flex-col gap-2">
                <x-studeo::input id="create_email" wire:model="email" type="email" :label="__('identity-livewire::admin.create_email')" :error="$errors->first('email')" autocomplete="off" inputmode="email" autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="255" required />
                <div aria-live="polite" class="grid min-h-5 text-sm">
                    <p data-identity-state="available" aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-success-text)">{{ __('identity-livewire::register.email_available') }}</p>
                    <p data-identity-state="taken" data-identity-bad aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-danger-text)">{{ __('identity-livewire::register.email_taken') }}</p>
                    <p data-identity-state="invalid_format" data-identity-bad aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-danger-text)">{{ __('identity-livewire::register.email_invalid') }}</p>
                    <p data-identity-state="throttled" data-identity-template="{{ __('identity-livewire::account.throttled', ['seconds' => ':seconds']) }}" aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-text-muted)">{{ __('identity-livewire::account.throttled', ['seconds' => '60']) }}</p>
                </div>
            </div>

            <fieldset class="flex flex-col gap-3">
                <legend class="text-sm font-medium text-(color:--studeo-color-text)">{{ __('identity-livewire::admin.create_roles') }}</legend>
                @forelse ($assignable as $role)
                    <x-studeo::checkbox id="create_role_{{ $role->slug }}" wire:model="roles" value="{{ $role->slug }}" :label="$role->name" :hint="$role->description" />
                @empty
                    <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::admin.create_roles_none') }}</x-studeo::text>
                @endforelse
                @if ($errors->first('roles'))
                    <x-studeo::error>{{ $errors->first('roles') }}</x-studeo::error>
                @endif
            </fieldset>

            <div class="flex items-center justify-between gap-3">
                <x-studeo::link variant="subtle" :href="\Studeo\Identity\Screens::path('admin.users.index')" wire:navigate>{{ __('identity-livewire::admin.create_back') }}</x-studeo::link>
                <x-studeo::button id="create-user-save" type="submit" variant="primary" size="lg">{{ __('identity-livewire::admin.create_save') }}</x-studeo::button>
            </div>
        </form>
    </x-identity-livewire::account-section>
</x-identity-livewire::signed-in>
