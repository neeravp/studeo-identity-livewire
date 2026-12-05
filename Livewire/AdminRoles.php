<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Livewire\Attributes\Url;
use Studeo\Identity\Actions\ListRolesAction;
use Studeo\Identity\Data\RoleData;
use Studeo\Identity\Screens;

/**
 * The screen `admin.roles.index`: the roles, for the Owner and the Global Admin. The table grows with the number of roles that `ListRolesAction`
 * returns: up to the key `roles_search_above` a plain table, over it a search, the order and a filter by tier, over the key `roles_paginate_above` the pages too. The settings live in
 * the address (`#[Url]`), are never trusted (an order or a tier that is not one is dropped), and a setting that does not apply to the size of the list is
 * ignored. The list is read at every render and kept in no property.
 */
#[ScreenTitle('identity-livewire::roles.index_title')]
final class AdminRoles extends AccountScreen
{
    private const string DEFAULT_SORT = 'slug';

    private const array SORTS = ['name', '-name', 'slug', '-slug', 'tier', '-tier'];

    #[Url(except: 1)]
    public int $page = 1;

    #[Url(except: self::DEFAULT_SORT)]
    public string $sort = self::DEFAULT_SORT;

    #[Url(except: '')]
    public string $tier = '';

    #[Url(except: '')]
    public string $search = '';

    /**
     * The address of a view of the list: the settings that differ from the defaults, for the links of the table.
     *
     * @param  array<string, mixed>  $changes
     */
    public function addressOf(array $changes = []): string
    {
        $query = [
            'search' => $this->search,
            'tier' => $this->tier,
            'sort' => $this->sort === self::DEFAULT_SORT ? '' : $this->sort,
            'page' => $this->page,
            ...$changes,
        ];

        if (($query['page'] ?? 1) === 1) {
            $query['page'] = '';
        }

        $query = array_filter($query, filled(...));

        return Screens::path('admin.roles.index').($query === [] ? '' : '?'.http_build_query($query));
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.admin-roles';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $all = app(ListRolesAction::class)($this->user());
        $pageSize = $this->limit('roles_paginate_above', 25);
        $searchable = count($all) > $this->limit('roles_search_above', 10);
        $paginated = count($all) > $pageSize;
        $rows = $searchable ? $this->arranged($all) : $all;

        return [
            'searchable' => $searchable,
            'paginated' => $paginated,
            'total' => count($rows),
            'perPage' => $pageSize,
            ...$this->window($rows, $paginated, $pageSize),
        ];
    }

    /**
     * The roles of the page that is shown, the number of that page (the last one when the address names one beyond it) and the last page.
     *
     * @param  list<RoleData>  $rows
     * @return array{roles: list<RoleData>, current: int, last: int}
     */
    private function window(array $rows, bool $paginated, int $pageSize): array
    {
        $last = $paginated ? max(1, (int) ceil(count($rows) / $pageSize)) : 1;
        $current = $paginated ? min(max(1, $this->page), $last) : 1;

        return ['roles' => $paginated ? array_slice($rows, ($current - 1) * $pageSize, $pageSize) : $rows, 'current' => $current, 'last' => $last];
    }

    /**
     * A limit of the configuration: a whole number of at least one, else the default.
     */
    private function limit(string $key, int $default): int
    {
        $value = config('identity-livewire.'.$key);

        return $this->isLimit($value) ? $value : $default;
    }

    private function isLimit(mixed $value): bool
    {
        return is_int($value) && $value >= 1;
    }

    private function isShown(RoleData $role, string $tier, string $needle): bool
    {
        return $this->hasTier($role, $tier) && $this->mentions($role, $needle);
    }

    private function hasTier(RoleData $role, string $tier): bool
    {
        return $tier === '' || $role->tier === $tier;
    }

    private function mentions(RoleData $role, string $needle): bool
    {
        return $needle === '' || str_contains(mb_strtolower($role->name.' '.$role->slug.' '.($role->description ?? '')), $needle);
    }

    /**
     * The roles after the search, the filter and the order.
     *
     * @param  list<RoleData>  $roles
     * @return list<RoleData>
     */
    private function arranged(array $roles): array
    {
        $needle = mb_strtolower(trim($this->search));
        $tier = in_array($this->tier, RoleTiers::ALL, true) ? $this->tier : '';

        $rows = array_values(array_filter($roles, fn (RoleData $role): bool => $this->isShown($role, $tier, $needle)));

        $sort = in_array($this->sort, self::SORTS, true) ? $this->sort : self::DEFAULT_SORT;
        $column = ltrim($sort, '-');

        usort($rows, function (RoleData $a, RoleData $b) use ($column, $sort): int {
            $compare = match ($column) {
                'name' => strcmp(mb_strtolower($a->name), mb_strtolower($b->name)),
                'tier' => array_search($a->tier, RoleTiers::ALL, true) <=> array_search($b->tier, RoleTiers::ALL, true),
                default => strcmp($a->slug, $b->slug),
            };

            return str_starts_with($sort, '-') ? -$compare : $compare;
        });

        return $rows;
    }
}
