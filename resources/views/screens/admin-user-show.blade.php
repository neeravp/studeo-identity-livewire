@php
    $badges = ['active' => 'success', 'suspended' => 'danger'];
    $statusLabels = ['active' => __('identity-livewire::admin.status_active'), 'suspended' => __('identity-livewire::admin.status_suspended')];
    $suspended = $person->status === 'suspended';
@endphp
<x-identity-livewire::signed-in current="admin.users.index">
    <div class="flex flex-col gap-3">
        <x-studeo::link data-identity-user-back variant="subtle" :href="\Studeo\Identity\Screens::path('admin.users.index')" wire:navigate>{{ __('identity-livewire::admin.show_back') }}</x-studeo::link>
        <div class="flex items-center gap-4">
            <x-studeo::avatar :name="$person->name" size="lg" decorative />
            <div class="flex min-w-0 flex-col gap-1">
                <x-studeo::heading level="1" size="xl">{{ $person->name }}</x-studeo::heading>
                <div class="flex flex-wrap items-center gap-2">
                    <x-studeo::badge data-identity-user-status="{{ $person->status }}" :variant="$badges[$person->status] ?? 'neutral'" dot>{{ $statusLabels[$person->status] ?? $person->status }}</x-studeo::badge>
                    @if ($person->invitationStatus === 'pending')
                        <x-studeo::badge data-identity-user-invitation="pending" variant="info">{{ __('identity-livewire::admin.invitation_pending') }}</x-studeo::badge>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <x-identity-livewire::account-section :title="__('identity-livewire::admin.show_details')">
        <dl data-identity-user-details class="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-[max-content_1fr]">
            <dt class="text-(color:--studeo-color-text-muted)">{{ __('identity-livewire::admin.show_email') }}</dt>
            <dd class="break-all">{{ $person->email }}@if (! $person->emailVerified) <span class="text-(color:--studeo-color-text-muted)">({{ __('identity-livewire::admin.show_unverified') }})</span>@endif</dd>
            @if ($person->username)
                <dt class="text-(color:--studeo-color-text-muted)">{{ __('identity-livewire::admin.show_username') }}</dt>
                <dd>{{ $person->username }}</dd>
            @endif
            <dt class="text-(color:--studeo-color-text-muted)">{{ __('identity-livewire::admin.col_roles') }}</dt>
            <dd>{{ $person->roles === [] ? __('identity-livewire::admin.no_roles') : implode(', ', $person->roles) }}</dd>
            @if ($person->createdAt)
                <dt class="text-(color:--studeo-color-text-muted)">{{ __('identity-livewire::admin.col_created') }}</dt>
                <dd><time datetime="{{ $person->createdAt }}">{{ \Illuminate\Support\Carbon::parse($person->createdAt)->toFormattedDateString() }}</time></dd>
            @endif
        </dl>
    </x-identity-livewire::account-section>

    @if ($rolesHref)
        <x-identity-livewire::account-section :title="__('identity-livewire::roles.user_roles_section')" :text="__('identity-livewire::roles.user_roles_text')">
            <div class="flex justify-end">
                <x-studeo::link data-identity-user-roles variant="button" :href="$rolesHref">{{ __('identity-livewire::roles.user_roles_change') }}</x-studeo::link>
            </div>
        </x-identity-livewire::account-section>
    @endif

    @if ($person->can->suspend || $person->can->reinstate)
        <x-identity-livewire::account-section :title="__('identity-livewire::admin.show_status_section')" :text="$suspended ? __('identity-livewire::admin.show_reinstate_text') : __('identity-livewire::admin.show_suspend_text')">
            <div class="flex flex-col gap-4">
                <x-studeo::textarea id="user_reason" wire:model="reason" :label="__('identity-livewire::admin.show_reason')" :hint="__('identity-livewire::admin.show_reason_hint')" maxlength="500" counter :error="$errors->first('reason')" />
                <div class="flex justify-end">
                    @if ($suspended && $person->can->reinstate)
                        <x-studeo::button data-identity-user-reinstate type="button" variant="primary" size="lg" wire:click="reinstate" wire:loading.attr="disabled">{{ __('identity-livewire::admin.show_reinstate') }}</x-studeo::button>
                    @elseif (! $suspended && $person->can->suspend)
                        <x-studeo::button data-identity-user-suspend type="button" variant="secondary" size="lg" wire:click="suspend" wire:loading.attr="disabled">{{ __('identity-livewire::admin.show_suspend') }}</x-studeo::button>
                    @endif
                </div>
            </div>
        </x-identity-livewire::account-section>
    @endif

    @if ($person->can->changeEmail)
        <x-identity-livewire::account-section :title="__('identity-livewire::admin.show_email_section')" :text="__('identity-livewire::admin.show_email_section_text')">
            <form data-identity-user-email-form wire:submit="changeEmail" class="flex flex-col gap-4">
                <x-studeo::input id="user_email" type="email" wire:model="email" :label="__('identity-livewire::admin.show_new_email')" autocomplete="off" :error="$errors->first('email')" />
                <div class="flex justify-end">
                    <x-studeo::button id="user-email-submit" type="submit" variant="primary" size="lg" wire:loading.attr="disabled">{{ __('identity-livewire::admin.show_email_submit') }}</x-studeo::button>
                </div>
            </form>

            <div class="mt-6 flex flex-col gap-2 border-t border-(color:--studeo-color-border) pt-4">
                <x-studeo::heading level="3" size="sm">{{ __('identity-livewire::admin.show_history') }}</x-studeo::heading>
                @if ($changes === [])
                    <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::admin.show_history_empty') }}</x-studeo::text>
                @else
                    <ul class="flex flex-col gap-2 text-sm">
                        @foreach ($changes as $change)
                            <li data-identity-email-change class="flex flex-col gap-1">
                                <span class="break-all">{{ $change->oldEmail }} → {{ $change->newEmail }}</span>
                                <time class="text-xs text-(color:--studeo-color-text-muted)" datetime="{{ $change->changedAt }}">{{ \Illuminate\Support\Carbon::parse($change->changedAt)->toDayDateTimeString() }}</time>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </x-identity-livewire::account-section>
    @endif

    @if ($handOverRoute)
        <x-identity-livewire::account-section :title="__('identity-livewire::admin.show_handover_section')" :text="__('identity-livewire::admin.show_handover_text')">
            <div class="flex justify-end">
                <x-studeo::link data-identity-user-handover variant="button" :href="$handOverRoute">{{ __('identity-livewire::admin.show_handover') }}</x-studeo::link>
            </div>
        </x-identity-livewire::account-section>
    @endif

    @if ($person->can->delete)
        <x-identity-livewire::account-section :title="__('identity-livewire::admin.show_delete_section')" :text="__('identity-livewire::admin.show_delete_text')">
            <div class="flex justify-end">
                <x-studeo::button data-identity-user-delete type="button" data-identity-open="#admin-user-delete-dialog" variant="danger" size="lg">{{ __('identity-livewire::admin.show_delete') }}</x-studeo::button>
            </div>

            <x-studeo::dialog id="admin-user-delete-dialog" size="sm" blur="md">
                <x-slot:title>{{ __('identity-livewire::admin.show_delete_title', ['name' => $person->name]) }}</x-slot:title>
                <div class="flex flex-col gap-4">
                    <x-studeo::text>{{ __('identity-livewire::admin.show_delete_warning') }}</x-studeo::text>
                    <x-studeo::textarea id="user_delete_reason" wire:model="deleteReason" :label="__('identity-livewire::admin.show_reason')" :hint="__('identity-livewire::admin.show_reason_hint')" maxlength="500" counter :error="$errors->first('deleteReason')" />
                </div>
                <x-slot:footer>
                    {{-- Both buttons close the dialog natively (a form with the method dialog); the red one also calls the action. --}}
                    <form method="dialog" class="flex items-center gap-4">
                        <x-studeo::button type="submit" data-identity-user-delete-cancel variant="ghost" size="lg">{{ __('identity-livewire::admin.show_cancel') }}</x-studeo::button>
                        <x-studeo::button type="submit" data-identity-user-delete-confirm wire:click="destroy" variant="danger" size="lg">{{ __('identity-livewire::admin.show_delete_confirm') }}</x-studeo::button>
                    </form>
                </x-slot:footer>
            </x-studeo::dialog>
        </x-identity-livewire::account-section>
    @endif
</x-identity-livewire::signed-in>
