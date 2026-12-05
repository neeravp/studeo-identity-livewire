<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Studeo\Identity\Actions\ShowProfileAction;
use Studeo\Identity\Data\RoleData;
use Studeo\Identity\Support\OwnerRole;

/**
 * What the actor of a role screen may define, read from what Identity returns: the roles that the actor holds (their own profile) and the tier of each
 * role (the list of roles). It only decides what is SHOWN: a button, a link, a tier in a select that the actor may not use is not drawn at all, and
 * the Actions of Identity decide again when something is done. The Owner defines every tier but never the owner role; a Global Admin defines the
 * tiers `domain_admin` and `ordinary`; nobody else defines a role.
 */
final class ActorTier
{
    /**
     * @param  list<string>  $tiers
     */
    private function __construct(
        private readonly bool $owner,
        private readonly array $tiers,
    ) {}

    /**
     * @param  Authenticatable&Model  $actor
     * @param  list<RoleData>  $roles  every role that Identity lists for the actor
     */
    public static function of(Authenticatable $actor, array $roles): self
    {
        $held = app(ShowProfileAction::class)($actor, $actor)->roles;
        $owner = in_array(app(OwnerRole::class)->slug(), $held, true);

        return new self($owner, match (true) {
            $owner => RoleTiers::ALL,
            self::holdsGlobalAdminRole($roles, $held) => ['domain_admin', 'ordinary'],
            default => [],
        });
    }

    /**
     * @param  list<RoleData>  $roles
     * @param  list<string>  $held
     */
    private static function holdsGlobalAdminRole(array $roles, array $held): bool
    {
        $globals = array_filter($roles, fn (RoleData $role): bool => $role->tier === 'global_admin');

        return array_intersect(array_map(fn (RoleData $role): string => $role->slug, $globals), $held) !== [];
    }

    public function isOwner(): bool
    {
        return $this->owner;
    }

    /**
     * The tiers that the actor may give a role.
     *
     * @return list<string>
     */
    public function tiers(): array
    {
        return $this->tiers;
    }

    public function mayDefineTier(string $tier): bool
    {
        return in_array($tier, $this->tiers, true);
    }

    /**
     * Whether Edit and Delete are drawn for this role: never for the owner role, else when the actor may define the tier that the role has.
     */
    public function mayDefine(RoleData $role): bool
    {
        return ! $role->owner && $this->mayDefineTier($role->tier);
    }
}
