<x-identity-livewire::signed-in current="account.sessions.index">
    <x-studeo::heading level="1" size="xl">{{ __('identity-livewire::account.sessions_title') }}</x-studeo::heading>

    <x-identity-livewire::account-section :title="__('identity-livewire::account.sessions_section')" :text="__('identity-livewire::account.sessions_section_text')">
        @if (! $supported)
            <x-studeo::alert variant="info" data-identity-sessions-unsupported>{{ __('identity-livewire::account.sessions_unsupported') }}</x-studeo::alert>
        @else
            <ul data-identity-sessions class="flex flex-col divide-y divide-(color:--studeo-color-border)">
                @foreach ($sessions as $session)
                    <li data-identity-session @if ($session->isCurrentDevice) data-identity-current @endif class="flex flex-col gap-1 py-3">
                        <p class="text-base text-(color:--studeo-color-text)">
                            <span data-identity-session-label title="{{ $session->userAgent }}">{{ $session->label }}</span>
                            @if ($session->isCurrentDevice)
                                <span data-identity-session-this class="text-sm text-(color:--studeo-color-success-text)">{{ __('identity-livewire::account.sessions_this_device') }}</span>
                            @endif
                        </p>
                        <p class="text-sm text-(color:--studeo-color-text-muted)">
                            {{ $session->ipAddress ?? __('identity-livewire::account.sessions_no_address') }}
                            ·
                            <time datetime="{{ \Illuminate\Support\Carbon::createFromTimestamp($session->lastActivity)->toIso8601String() }}">{{ \Illuminate\Support\Carbon::createFromTimestamp($session->lastActivity)->diffForHumans() }}</time>
                        </p>
                    </li>
                @endforeach
            </ul>

            <div class="mt-4 flex justify-end">
                <x-studeo::button id="sessions-sign-out-others" type="button" variant="secondary" size="lg" wire:click="signOutOthers" wire:loading.attr="disabled">{{ __('identity-livewire::account.sessions_sign_out_others') }}</x-studeo::button>
            </div>
        @endif
    </x-identity-livewire::account-section>
</x-identity-livewire::signed-in>
