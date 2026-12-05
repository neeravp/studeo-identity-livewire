@props(['roles', 'sortUrls' => [], 'sorted' => []])
@php
    $tierVariants = ['global_admin' => 'warning', 'domain_admin' => 'info', 'ordinary' => 'neutral'];
    $showRoute = \Illuminate\Support\Facades\Route::has(\Studeo\Identity\Screens::name('admin.roles.show')) ? \Studeo\Identity\Screens::name('admin.roles.show') : null;
@endphp
{{-- On a narrow window the table keeps its columns and scrolls inside its box, so that the actions of a row can always be reached. --}}
<div data-identity-roles-scroll class="relative overflow-x-auto">
    <x-studeo::table variant="striped" class="min-w-max">
        <x-slot:head>
            <x-studeo::table-column :href="$sortUrls['name'] ?? null" :sorted="$sorted['name'] ?? null" :data-identity-roles-sort="isset($sortUrls['name']) ? 'name' : null">{{ __('identity-livewire::roles.col_name') }}</x-studeo::table-column>
            <x-studeo::table-column class="hidden md:table-cell" :href="$sortUrls['slug'] ?? null" :sorted="$sorted['slug'] ?? null" :data-identity-roles-sort="isset($sortUrls['slug']) ? 'slug' : null">{{ __('identity-livewire::roles.col_slug') }}</x-studeo::table-column>
            <x-studeo::table-column :href="$sortUrls['tier'] ?? null" :sorted="$sorted['tier'] ?? null" :data-identity-roles-sort="isset($sortUrls['tier']) ? 'tier' : null">{{ __('identity-livewire::roles.col_tier') }}</x-studeo::table-column>
            <x-studeo::table-column class="hidden md:table-cell">{{ __('identity-livewire::roles.col_domain') }}</x-studeo::table-column>
            <x-studeo::table-column class="hidden md:table-cell">{{ __('identity-livewire::roles.col_holders') }}</x-studeo::table-column>
            <x-studeo::table-column><span class="sr-only">{{ __('identity-livewire::roles.col_actions') }}</span></x-studeo::table-column>
        </x-slot:head>

        @foreach ($roles as $role)
            <x-studeo::table-row data-identity-role="{{ $role->slug }}">
                <x-studeo::table-cell>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-medium">{{ $role->name }}</span>
                        @if ($role->owner)
                            <x-studeo::badge data-identity-role-owner size="sm" variant="success">{{ __('identity-livewire::roles.owner_badge') }}</x-studeo::badge>
                        @endif
                    </div>
                </x-studeo::table-cell>
                <x-studeo::table-cell class="hidden md:table-cell"><code class="text-xs">{{ $role->slug }}</code></x-studeo::table-cell>
                <x-studeo::table-cell>
                    <x-studeo::badge data-identity-role-tier="{{ $role->tier }}" size="sm" :variant="$tierVariants[$role->tier] ?? 'neutral'">{{ \Studeo\IdentityLivewire\Livewire\RoleTiers::label($role->tier) }}</x-studeo::badge>
                </x-studeo::table-cell>
                <x-studeo::table-cell class="hidden md:table-cell">
                    @if ($role->domain)
                        <span data-identity-role-domain="{{ $role->domain }}">{{ $role->domain }}</span>
                    @else
                        <span class="text-(color:--studeo-color-text-muted)">{{ __('identity-livewire::roles.no_domain') }}</span>
                    @endif
                </x-studeo::table-cell>
                <x-studeo::table-cell class="hidden md:table-cell">{{ $role->holders }}</x-studeo::table-cell>
                <x-studeo::table-cell>
                    <div class="flex items-center justify-end gap-2">
                        @if ($showRoute)
                            <x-studeo::link data-identity-role-view variant="subtle" :href="route($showRoute, ['role' => $role->slug])" :aria-label="__('identity-livewire::roles.role_view_label', ['name' => $role->name])">{{ __('identity-livewire::roles.role_view') }}</x-studeo::link>
                        @endif
                    </div>
                </x-studeo::table-cell>
            </x-studeo::table-row>
        @endforeach
    </x-studeo::table>
</div>
