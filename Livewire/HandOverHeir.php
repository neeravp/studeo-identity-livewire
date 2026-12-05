<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Studeo\Identity\Data\AdminUserListItemData;

/**
 * Who the hand-over screens offer as the one who receives the owner role: an active user with a verified address who is not the Owner and
 * not the one who hands over. It only decides what is shown; `HandOverAdministratorAction` decides again when the role is handed over.
 */
final class HandOverHeir
{
    public static function accepts(AdminUserListItemData $row, string $ownerRole, string $actorKey): bool
    {
        return $row->emailVerified && $row->status === 'active' && ! in_array($ownerRole, $row->roles, true) && $row->id !== $actorKey;
    }
}
