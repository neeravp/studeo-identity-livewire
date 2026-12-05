<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Illuminate\Contracts\Auth\Authenticatable;
use Studeo\Identity\Actions\ListAbilitiesAction;
use Studeo\Identity\Support\AbilityDomain;

/**
 * The tiers of a role as the screens write them, and the domains that a role form offers. The domains come from the abilities that Identity lists, never
 * typed: the first segment after an optional `app.` (`AbilityDomain` of Identity).
 */
final class RoleTiers
{
    /**
     * Highest first.
     */
    public const array ALL = ['global_admin', 'domain_admin', 'ordinary'];

    public static function label(string $tier): string
    {
        return match ($tier) {
            'global_admin' => __('identity-livewire::roles.tier_global_admin'),
            'domain_admin' => __('identity-livewire::roles.tier_domain_admin'),
            default => __('identity-livewire::roles.tier_ordinary'),
        };
    }

    /**
     * Whether a role of this tier has a domain: a Domain Admin needs one, an ordinary role may have one, a Global Admin has none.
     */
    public static function takesDomain(string $tier): bool
    {
        return $tier === 'domain_admin' || $tier === 'ordinary';
    }

    /**
     * @return list<string>
     */
    public static function domains(Authenticatable $actor): array
    {
        $names = array_unique(array_filter(array_map(AbilityDomain::of(...), app(ListAbilitiesAction::class)($actor))));
        sort($names);

        return $names;
    }
}
