<?php

declare(strict_types=1);

use Studeo\Identity\Screens;
use Studeo\IdentityLivewire\Livewire\Concerns\RequiresPasswordConfirmation;
use Studeo\IdentityLivewire\Livewire\Throttled;
use Studeo\IdentityLivewire\Livewire\TwoFactor;
use Studeo\IdentityLivewire\ScreenComponents;
use Studeo\IdentityLivewire\Tests\TestCase;

it('provides the two-factor screen behind the sign-in', function () {
    /** @var TestCase $this */
    expect(ScreenComponents::all())->toHaveKey('account.two-factor.show');

    $this->get(Screens::path('account.two-factor.show'))->assertRedirect(route('login'));
});

it('puts the two-factor screen behind the confirmation, on the route and on every update', function () {
    expect(Screens::all()['account.two-factor.show']['requires'])->toContain('confirm')
        ->and(class_uses_recursive(TwoFactor::class))->toContain(RequiresPasswordConfirmation::class);
});

it('keeps no secret in a property of the component: only the typed code and one flag travel in the state of the page', function () {
    $properties = array_map(fn (ReflectionProperty $property): string => $property->getName(), (new ReflectionClass(TwoFactor::class))->getProperties(ReflectionProperty::IS_PUBLIC));

    expect($properties)->toBe(['code', 'refused']);
});

it('takes an attempt of the limiter of the route that does the same in every action, and the code is emptied when it is refused', function (string $method, array $arguments) {
    $attributes = (new ReflectionMethod(TwoFactor::class, $method))->getAttributes(Throttled::class);

    expect($attributes)->toHaveCount(1)
        ->and($attributes[0]->getArguments())->toBe($arguments);
})->with([
    'enable' => ['enable', ['sensitive']],
    'confirm' => ['confirm', ['two_factor', 'clears' => ['code']]],
    'regenerate' => ['regenerate', ['sensitive']],
    'disable' => ['disable', ['sensitive', 'clears' => ['code']]],
]);

it('takes one attempt of the sensitive limiter when the screen opens, and not at every render', function () {
    $reflection = new ReflectionMethod(TwoFactor::class, 'mount');
    $lines = array_slice(file((string) $reflection->getFileName()) ?: [], $reflection->getStartLine() - 1, $reflection->getEndLine() - $reflection->getStartLine() + 1);
    $screenData = new ReflectionMethod(TwoFactor::class, 'screenData');
    $dataLines = array_slice(file((string) $screenData->getFileName()) ?: [], $screenData->getStartLine() - 1, $screenData->getEndLine() - $screenData->getStartLine() + 1);

    expect(implode('', $lines))->toContain("\$limit->consume('sensitive');")
        ->and(implode('', $dataLines))->not->toContain('consume(');
});

it('puts a white border inside the picture of the QR code, so that a dark page cannot eat into the quiet zone', function () {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" version="1.1" width="192" height="192" viewBox="0 0 192 192"><rect x="0" y="0" width="192" height="192" fill="#ffffff"/><path d="M0 0"/></svg>';
    $screen = (new ReflectionClass(TwoFactor::class))->newInstanceWithoutConstructor();
    $framed = (new ReflectionMethod(TwoFactor::class, 'withQuietZone'))->invoke($screen, $svg);

    expect($framed)->toContain('viewBox="-16 -16 224 224"')
        ->and($framed)->toContain('<svg xmlns="http://www.w3.org/2000/svg" version="1.1" width="192" height="192" viewBox="-16 -16 224 224"><rect x="-16" y="-16" width="224" height="224" fill="#ffffff"/>')
        ->and($framed)->toContain('<path d="M0 0"/></svg>');
});
