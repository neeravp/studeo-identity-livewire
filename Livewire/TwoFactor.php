<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Livewire;

use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Validation\ValidationException;
use Studeo\Identity\Actions\ConfirmTwoFactorAction;
use Studeo\Identity\Actions\DisableTwoFactorAction;
use Studeo\Identity\Actions\EnableTwoFactorAction;
use Studeo\Identity\Actions\RegenerateRecoveryCodesAction;
use Studeo\Identity\Actions\ShowTwoFactorAction;
use Studeo\Identity\Data\TwoFactorData;
use Studeo\Identity\Support\ActionLimit;
use Studeo\IdentityLivewire\Livewire\Concerns\RequiresPasswordConfirmation;

/**
 * The screen `account.two-factor.show`: turn two-factor authentication on, confirm it with a code from the authenticator application, see and renew
 * the recovery codes, and turn it off (after a question that the browser asks in a dialog: it takes the protection away). The set-up has two steps (the secret is made, then confirmed);
 * the key and the QR code are given only until the confirmation. What the user sees is read at every render and kept in no property, so a secret never
 * travels in the state of the page; opening the screen takes one attempt of the `sensitive` limiter, every action takes its own (`Throttled`).
 */
#[ScreenTitle('identity-livewire::account.two_factor_title')]
final class TwoFactor extends AccountScreen
{
    use RequiresPasswordConfirmation;

    public string $code = '';

    public bool $refused = false;

    public function mount(ActionLimit $limit): void
    {
        try {
            $limit->consume('sensitive');
        } catch (ThrottleRequestsException) {
            $this->refused = true;
        }
    }

    #[Throttled('sensitive')]
    public function enable(EnableTwoFactorAction $enable): void
    {
        $user = $this->user();

        $enable($user, $user);
    }

    #[Throttled('two_factor', clears: ['code'])]
    public function confirm(ConfirmTwoFactorAction $confirm): void
    {
        $user = $this->user();

        try {
            $confirm($user, $user, $this->code);
        } catch (ValidationException) {
            $this->reset('code');
            $this->addError('code', __('identity-livewire::account.two_factor_code_invalid'));

            return;
        }

        $this->reset('code');
        $this->toast(__('identity-livewire::account.saved_title'), __('identity-livewire::account.two_factor_confirmed'));
    }

    #[Throttled('sensitive')]
    public function regenerate(RegenerateRecoveryCodesAction $regenerate): void
    {
        $user = $this->user();

        $regenerate($user, $user);
        $this->toast(__('identity-livewire::account.saved_title'), __('identity-livewire::account.two_factor_regenerated'));
    }

    #[Throttled('sensitive', clears: ['code'])]
    public function disable(DisableTwoFactorAction $disable): void
    {
        $user = $this->user();

        $disable($user, $user);
        $this->reset('code');
        $this->toast(__('identity-livewire::account.saved_title'), __('identity-livewire::account.two_factor_disabled'));
    }

    protected function screenView(): string
    {
        return 'identity-livewire::screens.two-factor';
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        if ($this->refused) {
            return ['state' => 'refused', 'data' => null];
        }

        $user = $this->user();

        /** @var TwoFactorData $data */
        $data = app(ShowTwoFactorAction::class)($user, $user);

        return ['state' => $this->stateOf($data), 'data' => $data, 'qr' => $this->withQuietZone((string) $data->qrCodeSvg)];
    }

    /**
     * A QR code is read as dark squares on a LIGHT field with an empty border around it, whatever the colour scheme of the page: the empty border (the
     * quiet zone) is made part of the picture itself, as a white rectangle that is larger than the code, so that a dark page does not eat into it.
     */
    private function withQuietZone(string $svg): string
    {
        $margin = 16;
        $size = 0;
        $framed = (string) preg_replace_callback('/viewBox="0 0 (\d+) (\d+)"/', function (array $match) use ($margin, &$size): string {
            $size = (int) $match[1] + 2 * $margin;

            return "viewBox=\"-{$margin} -{$margin} {$size} {$size}\"";
        }, $svg, 1);

        return (string) preg_replace('/(<svg[^>]*>)/', "\$1<rect x=\"-{$margin}\" y=\"-{$margin}\" width=\"{$size}\" height=\"{$size}\" fill=\"#ffffff\"/>", $framed, 1);
    }

    private function stateOf(TwoFactorData $data): string
    {
        if (! $data->enabled) {
            return 'off';
        }

        return $data->confirmed ? 'on' : 'setup';
    }
}
