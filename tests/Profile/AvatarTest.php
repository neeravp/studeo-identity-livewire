<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Livewire;
use Studeo\Identity\Contracts\AvatarStorage;
use Studeo\Identity\Data\AvatarImageData;
use Studeo\Identity\Data\AvatarRequirementsData;
use Studeo\Identity\Events\UserProfileUpdated;
use Studeo\Identity\Models\UserProfile;
use Studeo\IdentityLivewire\Livewire\Profile;
use Studeo\IdentityLivewire\Livewire\Throttled;
use Studeo\IdentityLivewire\Tests\Fixtures\ProfileUser;

/**
 * The picture of the profile, through the Actions of Identity and its store, on a fake disk.
 */
function personWithProfile(): ProfileUser
{
    return ProfileUser::create(['name' => 'Sam van Example', 'email' => 'sam@example.test', 'password' => 'correct-horse-battery-9']);
}

function storedAvatar(ProfileUser $user): ?string
{
    return UserProfile::query()->forUser($user)->first()?->avatar;
}

beforeEach(function () {
    Storage::fake(config('images.disk'));
});

it('sets the picture at once when the crop has uploaded it, empties the property, says so and refreshes the picture', function () {
    $user = personWithProfile();
    Event::fake([UserProfileUpdated::class]);

    $component = Livewire::actingAs($user)->test(Profile::class)
        ->set('avatar', UploadedFile::fake()->image('me.png', 256, 256))
        ->assertHasNoErrors()
        ->assertDispatched('studeo:toast', fn (string $event, array $params): bool => $params['variant'] === 'success' && $params['message'] === __('identity-livewire::account.avatar_saved'));

    expect($component->get('avatar'))->toBeNull()
        ->and(storedAvatar($user))->not->toBeNull()
        ->and(Storage::disk(config('images.disk'))->allFiles())->not->toBeEmpty();

    Event::assertDispatched(UserProfileUpdated::class);

    $html = $component->html();
    $from = (int) strpos($html, 'id="account-menu-button"');
    $menu = substr($html, $from, (int) strpos($html, 'id="account-menu"', $from) - $from);

    expect($menu)->toMatch('~data-studeo-avatar-image[^>]*srcset="[^"]+"~')
        ->and($menu)->toMatch('~data-studeo-avatar-image[^>]*src="[^"]+"~')
        ->and(substr_count($component->html(), 'data-studeo-avatar-image'))->toBe(2)
        ->and($component->html())->toContain('data-studeo-avatar-upload-remove');
});

it('removes the old files when a new picture replaces the first', function () {
    $user = personWithProfile();
    $component = Livewire::actingAs($user)->test(Profile::class)->set('avatar', UploadedFile::fake()->image('one.png', 256, 256));
    $first = Storage::disk(config('images.disk'))->allFiles();

    $component->set('avatar', UploadedFile::fake()->image('two.png', 256, 256));
    $second = Storage::disk(config('images.disk'))->allFiles();

    expect($first)->not->toBeEmpty()
        ->and(array_intersect($first, $second))->toBe([]);
});

it('removes the picture and its files', function () {
    $user = personWithProfile();
    $component = Livewire::actingAs($user)->test(Profile::class)->set('avatar', UploadedFile::fake()->image('me.png', 256, 256));

    $component->call('removeAvatar')->assertHasNoErrors()
        ->assertDispatched('studeo:toast', fn (string $event, array $params): bool => $params['message'] === __('identity-livewire::account.avatar_removed'));

    expect(storedAvatar($user))->toBeNull()
        ->and(Storage::disk(config('images.disk'))->allFiles())->toBe([])
        ->and($component->html())->not->toContain('data-studeo-avatar-image')
        ->and($component->html())->not->toContain('data-studeo-avatar-upload-remove');
});

it('shows the refusal of a file that is no picture under the crop and keeps what the profile has', function () {
    $user = personWithProfile();

    $component = Livewire::actingAs($user)->test(Profile::class)
        ->set('avatar', UploadedFile::fake()->create('notes.txt', 3, 'text/plain'))
        ->assertHasErrors('avatar');

    expect($component->get('avatar'))->toBeNull()
        ->and(storedAvatar($user))->toBeNull()
        ->and(Storage::disk(config('images.disk'))->allFiles())->toBe([])
        ->and($component->html())->toContain('data-studeo-invalid');
});

it('asks the store for the size and the limit of the crop and shows no field for an address', function () {
    app()->bind(AvatarStorage::class, fn () => new class implements AvatarStorage
    {
        public function store(SplFileInfo $file): string
        {
            return 'x';
        }

        public function delete(string $avatar): void {}

        public function isStored(string $avatar): bool
        {
            return false;
        }

        public function present(?string $avatar): AvatarImageData
        {
            return new AvatarImageData(null, null);
        }

        public function requirements(): AvatarRequirementsData
        {
            return new AvatarRequirementsData(width: 123, height: 45, maxBytes: 7000);
        }
    });

    $html = Livewire::actingAs(personWithProfile())->test(Profile::class)->html();

    expect($html)->toContain('data-output-width="123"')
        ->and($html)->toContain('data-output-height="45"')
        ->and($html)->not->toContain('id="profile_avatar"')
        ->and($html)->not->toContain('wire:model="avatarUrl"');
});

it('has no property for an address any more, and holds the file in a property of Livewire', function () {
    $property = (new ReflectionClass(Profile::class))->getProperty('avatar');

    expect(property_exists(Profile::class, 'avatarUrl'))->toBeFalse()
        ->and((string) $property->getType())->toBe('?'.TemporaryUploadedFile::class);
});

it('takes the attempt of the limiter of the account before it sets or removes the picture', function () {
    config()->set('identity.rate_limits.account_update', ['attempts' => 1, 'decay_seconds' => 60]);

    $user = personWithProfile();

    $component = Livewire::actingAs($user)->test(Profile::class)
        ->set('avatar', UploadedFile::fake()->image('one.png', 256, 256))
        ->set('avatar', UploadedFile::fake()->image('two.png', 256, 256))
        ->assertDispatched('studeo:toast', fn (string $event, array $params): bool => $params['variant'] === 'danger');

    $stored = storedAvatar($user);
    $component->call('removeAvatar');

    expect(storedAvatar($user))->toBe($stored);
});

it('has the limit on the method of the remove button, as the hook of the upload takes it itself', function () {
    $attributes = (new ReflectionMethod(Profile::class, 'removeAvatar'))->getAttributes(Throttled::class);

    expect($attributes)->toHaveCount(1)
        ->and($attributes[0]->getArguments())->toBe(['account_update']);
});
