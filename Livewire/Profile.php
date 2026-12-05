<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use DateTimeZone;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Studeo\Identity\Actions\RemoveAvatarAction;
use Studeo\Identity\Actions\ShowProfileAction;
use Studeo\Identity\Actions\UpdateAccountDetailsAction;
use Studeo\Identity\Actions\UpdateAvatarAction;
use Studeo\Identity\Actions\UpdateProfileAction;
use Studeo\Identity\Contracts\AvatarStorage;
use Studeo\Identity\Data\UpdateAccountDetailsInput;
use Studeo\Identity\Data\UpdateProfileInput;
use Studeo\Identity\Support\UserProfileAllocator;

/**
 * The screen `account.profile.edit`: the name and the profile fields, saved by the Actions of Identity. The Actions validate and authorize; the screen
 * only maps the fields (an empty field is sent as null, so that the user can clear it). The picture is set the moment the crop has uploaded it, and
 * removed by its own button: neither waits for `save`.
 */
#[ScreenTitle('identity-livewire::account.profile_title')]
final class Profile extends AccountScreen
{
    use WithFileUploads;

    public string $name = '';

    public string $phone = '';

    public string $timezone = '';

    public string $bio = '';

    public ?TemporaryUploadedFile $avatar = null;

    public function mount(UserProfileAllocator $allocator, ShowProfileAction $show): void
    {
        $user = $this->user();

        // A user that was made before the profile existed has no row yet: the screen makes it (a note for Identity is in the known issues).
        $allocator->ensureFor($user);

        $data = $show($user, $user);

        $this->name = $data->name;
        $this->phone = (string) $data->phone;
        $this->timezone = (string) $data->timezone;
        $this->bio = (string) $data->bio;
    }

    #[Throttled('account_update')]
    public function save(UpdateAccountDetailsAction $details, UpdateProfileAction $profile): void
    {
        $user = $this->user();

        $details($user, $user, UpdateAccountDetailsInput::fromValidated(['name' => $this->name]));
        $profile($user, $user, UpdateProfileInput::fromValidated([
            'phone' => $this->orNull($this->phone),
            'timezone' => $this->orNull($this->timezone),
            'bio' => $this->orNull($this->bio),
        ]));

        $this->toast(__('identity-livewire::account.saved_title'), __('identity-livewire::account.profile_saved'));
    }

    /**
     * The crop has uploaded the picture, within the limit of `save`: Identity re-encodes and keeps it. A refusal shows under the crop (the key `avatar`); the upload is dropped either way.
     */
    public function updatedAvatar(UpdateAvatarAction $update): void
    {
        $file = $this->avatar;

        if ($file === null) {
            return;
        }

        // A hook is not read for the attribute `Throttled`, so it takes the attempt itself; the upload is dropped when the limiter refuses.
        if (! Throttled::attempt($this, 'account_update')) {
            $this->reset('avatar');

            return;
        }

        $user = $this->user();

        try {
            $update($user, $user, $file);
        } finally {
            $this->reset('avatar');
        }

        // The menu of the shell reads the profile through the user, which still holds the one it loaded before the change.
        $user->unsetRelation('profile');

        $this->toast(__('identity-livewire::account.saved_title'), __('identity-livewire::account.avatar_saved'));
    }

    #[Throttled('account_update')]
    public function removeAvatar(RemoveAvatarAction $remove): void
    {
        $user = $this->user();

        $remove($user, $user);

        $user->unsetRelation('profile');

        $this->toast(__('identity-livewire::account.saved_title'), __('identity-livewire::account.avatar_removed'));
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.profile';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $zones = array_map(fn (string $zone): array => ['value' => $zone, 'label' => $zone], DateTimeZone::listIdentifiers());

        $user = $this->user();
        $picture = app(ShowProfileAction::class)($user, $user);
        $requirements = app(AvatarStorage::class)->requirements();

        return [
            'timezones' => [['value' => '', 'label' => ''], ...$zones],
            'avatarSrc' => $picture->avatar,
            'avatarSrcset' => $picture->avatarSrcset,
            'avatarWidth' => $requirements->width,
            'avatarHeight' => $requirements->height,
            'avatarMaxBytes' => $requirements->maxBytes,
        ];
    }

    private function orNull(string $value): ?string
    {
        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
