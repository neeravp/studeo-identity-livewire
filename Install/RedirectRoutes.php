<?php

declare(strict_types=1);

namespace Studeo\IdentityLivewire\Install;

use RuntimeException;

/**
 * The three redirects of Identity for a restricted account (SPEC 4.10 of Identity) and the writing of their route names into a published
 * configuration file of Identity.
 */
final class RedirectRoutes
{
    private const array SCREENS = [
        'for_password_change' => 'account.password.edit',
        'for_second_factor' => 'account.two-factor.show',
        'for_email_verification' => 'verification.notice',
    ];

    /**
     * @return list<Redirect>
     */
    public function all(): array
    {
        $redirects = [];

        foreach (self::SCREENS as $configKey => $screenKey) {
            $redirects[] = new Redirect($configKey, $screenKey);
        }

        return $redirects;
    }

    /**
     * @param  list<Redirect>  $redirects
     * @return list<string>
     */
    public function lines(array $redirects): array
    {
        return array_map(fn (Redirect $redirect): string => $redirect->line(), $redirects);
    }

    /**
     * Writes the names into a file that was just published from Identity, where each value is still `null`.
     *
     * @param  list<Redirect>  $redirects
     */
    public function write(string $path, array $redirects): void
    {
        $contents = (string) file_get_contents($path);

        foreach ($redirects as $redirect) {
            $contents = str_replace("'{$redirect->configKey}' => null,", $redirect->line(), $contents, $count);

            if ($count !== 1) {
                throw new RuntimeException("The published configuration of Identity has no line for [{$redirect->configKey}].");
            }
        }

        file_put_contents($path, $contents);
    }
}
