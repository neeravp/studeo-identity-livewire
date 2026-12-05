<x-identity-livewire::signed-in current="account.profile.edit">
    <x-studeo::heading level="1" size="xl">{{ __('identity-livewire::account.profile_title') }}</x-studeo::heading>

    <x-identity-livewire::account-section :title="__('identity-livewire::account.profile_section')" :text="__('identity-livewire::account.profile_section_text')">
        <div id="profile-avatar" data-identity-avatar-remove="removeAvatar" class="mb-4 flex flex-col gap-2">
            <x-studeo::text size="sm" class="font-medium">{{ __('identity-livewire::account.profile_avatar') }}</x-studeo::text>
            <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::account.profile_avatar_hint') }}</x-studeo::text>
            <x-studeo::avatar-upload wire:model="avatar" :name="auth()->user()->name" :src="$avatarSrc" :srcset="$avatarSrcset" :output-width="$avatarWidth" :output-height="$avatarHeight" :max-size="$avatarMaxBytes" :error="$errors->first('avatar')" :removable="filled($avatarSrc)" />
        </div>

        <form id="profile-form" wire:submit="save" class="flex flex-col gap-4">
            <x-studeo::input id="profile_name" wire:model="name" :label="__('identity-livewire::account.profile_name')" :error="$errors->first('name')" autocomplete="name" maxlength="255" required />
            <x-studeo::input id="profile_phone" wire:model="phone" type="tel" :label="__('identity-livewire::account.profile_phone')" :hint="__('identity-livewire::account.profile_phone_hint')" :error="$errors->first('phone')" autocomplete="tel" />
            <x-studeo::select id="profile_timezone" wire:model="timezone" :label="__('identity-livewire::account.profile_timezone')" :options="$timezones" :error="$errors->first('timezone')" />
            <x-studeo::textarea id="profile_bio" wire:model="bio" rows="4" maxlength="1000" :label="__('identity-livewire::account.profile_bio')" :error="$errors->first('bio')" />
            <div class="flex justify-end">
                <x-studeo::button id="profile-save" type="submit" variant="primary" size="lg">{{ __('identity-livewire::account.profile_save') }}</x-studeo::button>
            </div>
        </form>
    </x-identity-livewire::account-section>
</x-identity-livewire::signed-in>
