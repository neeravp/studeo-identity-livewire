@php
    $formId = 'admin-users-search';
    $next = fn (string $column): string => $sort === $column ? '-'.$column : $column;
    $direction = fn (string $column): ?string => match ($sort) {
        $column => 'ascending',
        '-'.$column => 'descending',
        default => null,
    };
    $statuses = [['value' => '', 'label' => __('identity-livewire::admin.filter_status_all')], ['value' => 'active', 'label' => __('identity-livewire::admin.status_active')], ['value' => 'suspended', 'label' => __('identity-livewire::admin.status_suspended')]];
    $invitations = [['value' => '', 'label' => __('identity-livewire::admin.filter_invitation_all')], ['value' => 'pending', 'label' => __('identity-livewire::admin.invitation_pending')], ['value' => 'accepted', 'label' => __('identity-livewire::admin.invitation_accepted')]];
    $roleOptions = [['value' => '', 'label' => __('identity-livewire::admin.filter_role_all')], ...array_map(fn ($role): array => ['value' => $role->slug, 'label' => $role->name], $roles)];
    $current = $users->currentPage();
    $last = max(1, $users->lastPage());
    $badges = ['active' => 'success', 'suspended' => 'danger'];
    $statusLabels = ['active' => __('identity-livewire::admin.status_active'), 'suspended' => __('identity-livewire::admin.status_suspended')];
@endphp
<x-identity-livewire::signed-in current="admin.users.index">
    <div class="flex flex-col gap-2">
        <x-studeo::heading level="1" size="xl">{{ __('identity-livewire::admin.users_title') }}</x-studeo::heading>
        <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::admin.users_text') }}</x-studeo::text>
    </div>

    <x-studeo::data-table id="admin-users" data-identity-users :label="__('identity-livewire::admin.users_label')" :search="$search" :sort="$sort"
        :current-page="$current" :last-page="$last" :per-page="$users->perPage()" :total="$users->total()"
        :first-url="$current > 1 ? $this->addressOf(['page' => 1]) : null" :previous-url="$current > 1 ? $this->addressOf(['page' => $current - 1]) : null"
        :next-url="$current < $last ? $this->addressOf(['page' => $current + 1]) : null" :last-url="$current < $last ? $this->addressOf(['page' => $last]) : null">
        <x-slot:filters>
            <x-studeo::select form="{{ $formId }}" name="status" size="sm" :aria-label="__('identity-livewire::admin.filter_status')" :options="$statuses" :value="$status" />
            <x-studeo::select form="{{ $formId }}" name="invitation" size="sm" :aria-label="__('identity-livewire::admin.filter_invitation')" :options="$invitations" :value="$invitation" />
            <x-studeo::select form="{{ $formId }}" name="role" size="sm" :aria-label="__('identity-livewire::admin.filter_role')" :options="$roleOptions" :value="$role" />
            <x-studeo::button form="{{ $formId }}" type="submit" variant="secondary" size="sm">{{ __('identity-livewire::admin.users_filter') }}</x-studeo::button>
        </x-slot:filters>
        @if ($canCreate)
            <x-slot:actions>
                <x-studeo::link data-identity-users-create variant="button" :href="\Studeo\Identity\Screens::path('admin.users.create')">{{ __('identity-livewire::admin.users_create') }}</x-studeo::link>
            </x-slot:actions>
        @endif
        <x-slot:empty>{{ __('identity-livewire::admin.users_empty') }}</x-slot:empty>

        {{-- On a narrow window the table keeps its columns and scrolls inside the card, so that the actions of a row can always be reached. --}}
        <div data-identity-users-scroll class="relative overflow-x-auto">
        <x-studeo::table variant="striped" class="min-w-max">
            <x-slot:head>
                <x-studeo::table-column :href="$this->addressOf(['sort' => $next('name'), 'page' => 1])" :sorted="$direction('name')">{{ __('identity-livewire::admin.col_name') }}</x-studeo::table-column>
                <x-studeo::table-column>{{ __('identity-livewire::admin.col_status') }}</x-studeo::table-column>
                <x-studeo::table-column class="hidden md:table-cell">{{ __('identity-livewire::admin.col_roles') }}</x-studeo::table-column>
                <x-studeo::table-column class="hidden md:table-cell" :href="$this->addressOf(['sort' => $next('created_at'), 'page' => 1])" :sorted="$direction('created_at')">{{ __('identity-livewire::admin.col_created') }}</x-studeo::table-column>
                <x-studeo::table-column><span class="sr-only">{{ __('identity-livewire::admin.col_actions') }}</span></x-studeo::table-column>
            </x-slot:head>

            @foreach ($users as $row)
                <x-studeo::table-row data-identity-user="{{ $row->id }}">
                    <x-studeo::table-cell>
                        <div class="flex items-center gap-3">
                            <x-studeo::avatar :name="$row->name" size="sm" decorative />
                            <div class="flex min-w-0 flex-col">
                                <span class="truncate font-medium">{{ $row->name }}</span>
                                <span class="truncate text-xs text-(color:--studeo-color-text-muted)">{{ $row->email }}</span>
                            </div>
                        </div>
                    </x-studeo::table-cell>
                    <x-studeo::table-cell>
                        <div class="flex flex-wrap items-center gap-1">
                            <x-studeo::badge data-identity-user-status="{{ $row->status }}" size="sm" :variant="$badges[$row->status] ?? 'neutral'" dot>{{ $statusLabels[$row->status] ?? $row->status }}</x-studeo::badge>
                            @if ($row->invitationStatus === 'pending')
                                <x-studeo::badge data-identity-user-invitation="pending" size="sm" variant="info">{{ __('identity-livewire::admin.invitation_pending') }}</x-studeo::badge>
                            @endif
                        </div>
                    </x-studeo::table-cell>
                    <x-studeo::table-cell class="hidden md:table-cell">{{ $row->roles === [] ? __('identity-livewire::admin.no_roles') : implode(', ', $row->roles) }}</x-studeo::table-cell>
                    <x-studeo::table-cell class="hidden md:table-cell">
                        @if ($row->createdAt)
                            <time datetime="{{ $row->createdAt }}">{{ \Illuminate\Support\Carbon::parse($row->createdAt)->toFormattedDateString() }}</time>
                        @endif
                    </x-studeo::table-cell>
                    <x-studeo::table-cell>
                        <div class="flex items-center justify-end gap-2">
                            @if ($row->invitationStatus === 'pending' && $row->status === 'active')
                                <x-studeo::button data-identity-user-resend="{{ $row->id }}" type="button" variant="secondary" size="sm" :wire:click="'resend('.json_encode((string) $row->id).')'" wire:loading.attr="disabled" :aria-label="__('identity-livewire::admin.user_resend_label', ['name' => $row->name])">{{ __('identity-livewire::admin.user_resend') }}</x-studeo::button>
                            @endif
                            @if ($showRoute)
                                <x-studeo::link data-identity-user-view variant="subtle" :href="route($showRoute, ['user' => $row->id])" :aria-label="__('identity-livewire::admin.user_view_label', ['name' => $row->name])">{{ __('identity-livewire::admin.user_view') }}</x-studeo::link>
                            @endif
                        </div>
                    </x-studeo::table-cell>
                </x-studeo::table-row>
            @endforeach
        </x-studeo::table>
        </div>
    </x-studeo::data-table>
</x-identity-livewire::signed-in>
