<?php

declare(strict_types=1);

use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Studeo\Identity\Support\Availability;
use Studeo\IdentityLivewire\Livewire\Concerns\AnswersChecks;

/**
 * @return object{answer: Closure(Closure(): Availability): array<string, mixed>}
 */
function answering(): object
{
    $screen = new class
    {
        use AnswersChecks;

        /**
         * @param  Closure(): Availability  $check
         * @return array{state: string, retry?: int}
         */
        public function answer(Closure $check): array
        {
            return $this->stateOf($check);
        }
    };

    return (object) ['answer' => $screen->answer(...)];
}

it('answers the state that the Action gave', function (Availability $state) {
    expect((answering()->answer)(fn () => $state))->toBe(['state' => $state->value]);
})->with([Availability::Available, Availability::Taken, Availability::InvalidFormat, Availability::Unchanged, Availability::Cooldown, Availability::Reserved]);

it('answers throttled with the seconds that the limiter names', function () {
    $refused = fn () => throw new ThrottleRequestsException('Too many attempts.', null, ['Retry-After' => 42]);

    expect((answering()->answer)($refused))->toBe(['state' => 'throttled', 'retry' => 42]);
});

it('answers a minute when the limiter names no time', function () {
    $refused = fn () => throw new ThrottleRequestsException('Too many attempts.');

    expect((answering()->answer)($refused))->toBe(['state' => 'throttled', 'retry' => 60]);
});

it('does not hide any other failure', function () {
    expect(fn () => (answering()->answer)(fn () => throw new RuntimeException('broken')))->toThrow(RuntimeException::class, 'broken');
});
