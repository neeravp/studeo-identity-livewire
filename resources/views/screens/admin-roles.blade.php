@php
    $formId = 'admin-roles-search';
    $next = fn (string $column): string => $sort === $column ? '-'.$column : $column;
    $direction = fn (string $column): ?string => match ($sort) {
        $column => 'ascending',
        '-'.$column => 'descending',
        default => null,
    };
    $sortUrls = $searchable ? ['name' => $this->addressOf(['sort' => $next('name'), 'page' => 1]), 'slug' => $this->addressOf(['sort' => $next('slug'), 'page' => 1]), 'tier' => $this->addressOf(['sort' => $next('tier'), 'page' => 1])] : [];
    $sorted = $searchable ? ['name' => $direction('name'), 'slug' => $direction('slug'), 'tier' => $direction('tier')] : [];
    $tierOptions = [['value' => '', 'label' => __('identity-livewire::roles.filter_tier_all')], ...array_map(fn (string $tierName): array => ['value' => $tierName, 'label' => \Studeo\IdentityLivewire\Livewire\RoleTiers::label($tierName)], \Studeo\IdentityLivewire\Livewire\RoleTiers::ALL)];
@endphp
<x-identity-livewire::signed-in current="admin.roles.index">
    <div class="flex flex-col gap-2">
        <x-studeo::heading level="1" size="xl">{{ __('identity-livewire::roles.index_title') }}</x-studeo::heading>
        <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::roles.index_text') }}</x-studeo::text>
    </div>

    @if ($paginated)
        <x-studeo::data-table id="admin-roles" data-identity-roles data-identity-roles-toolbar :label="__('identity-livewire::roles.index_label')" :search="$search" :sort="$sort"
            :current-page="$current" :last-page="$last" :per-page="$perPage" :per-page-options="[]" :total="$total"
            :first-url="$current > 1 ? $this->addressOf(['page' => 1]) : null" :previous-url="$current > 1 ? $this->addressOf(['page' => $current - 1]) : null"
            :next-url="$current < $last ? $this->addressOf(['page' => $current + 1]) : null" :last-url="$current < $last ? $this->addressOf(['page' => $last]) : null">
            <x-slot:filters>
                <x-studeo::select data-identity-roles-tier-filter form="{{ $formId }}" name="tier" size="sm" :aria-label="__('identity-livewire::roles.filter_tier')" :options="$tierOptions" :value="$tier" />
                <x-studeo::button form="{{ $formId }}" type="submit" variant="secondary" size="sm">{{ __('identity-livewire::roles.index_filter') }}</x-studeo::button>
            </x-slot:filters>
            <x-slot:actions>
                <x-studeo::link data-identity-roles-create variant="button" :href="\Studeo\Identity\Screens::path('admin.roles.create')">{{ __('identity-livewire::roles.index_create') }}</x-studeo::link>
            </x-slot:actions>
            <x-slot:empty>{{ __('identity-livewire::roles.index_empty') }}</x-slot:empty>
            <x-identity-livewire::roles-table :roles="$roles" :sort-urls="$sortUrls" :sorted="$sorted" />
        </x-studeo::data-table>
    @else
        <div data-identity-roles class="flex flex-col gap-4">
            @if ($searchable)
                <div data-identity-roles-toolbar class="flex flex-wrap items-center gap-3">
                    <form id="{{ $formId }}" method="get" role="search" class="flex items-center gap-2">
                        <input type="hidden" name="sort" value="{{ $sort }}">
                        <x-studeo::input data-identity-roles-search type="search" name="search" :value="$search" :aria-label="__('studeo::data-table.search')" size="sm" icon="search" />
                    </form>
                    <x-studeo::select data-identity-roles-tier-filter form="{{ $formId }}" name="tier" size="sm" :aria-label="__('identity-livewire::roles.filter_tier')" :options="$tierOptions" :value="$tier" />
                    <x-studeo::button form="{{ $formId }}" type="submit" variant="secondary" size="sm">{{ __('identity-livewire::roles.index_filter') }}</x-studeo::button>
                    <x-studeo::link data-identity-roles-create class="ml-auto" variant="button" :href="\Studeo\Identity\Screens::path('admin.roles.create')">{{ __('identity-livewire::roles.index_create') }}</x-studeo::link>
                </div>
            @else
                <div class="flex justify-end">
                    <x-studeo::link data-identity-roles-create variant="button" :href="\Studeo\Identity\Screens::path('admin.roles.create')">{{ __('identity-livewire::roles.index_create') }}</x-studeo::link>
                </div>
            @endif

            @if ($roles === [])
                <x-studeo::text variant="muted" size="sm" data-identity-roles-empty>{{ __('identity-livewire::roles.index_empty') }}</x-studeo::text>
            @else
                <div class="overflow-hidden rounded-(--studeo-radius-container) border border-(color:--studeo-color-border) bg-(color:--studeo-color-surface)">
                    <x-identity-livewire::roles-table :roles="$roles" :sort-urls="$sortUrls" :sorted="$sorted" />
                </div>
            @endif
        </div>
    @endif
</x-identity-livewire::signed-in>
