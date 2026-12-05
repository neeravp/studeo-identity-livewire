@props(['current' => null])
@php
    $labels = [
        'account.profile.edit' => __('identity-livewire::account.nav_profile'),
        'account.username.edit' => __('identity-livewire::account.nav_username'),
        'account.email.edit' => __('identity-livewire::account.nav_email'),
        'account.password.edit' => __('identity-livewire::account.nav_password'),
        'account.two-factor.show' => __('identity-livewire::account.nav_two_factor'),
        'account.passkeys.index' => __('identity-livewire::account.nav_passkeys'),
        'account.sessions.index' => __('identity-livewire::account.nav_sessions'),
        'account.deletion.show' => __('identity-livewire::account.nav_deletion'),
    ];
    $items = collect($labels)->filter(fn (string $label, string $key): bool => \Studeo\Identity\Screens::available($key));
    // The administration: the screens of `admin.*` that this application has, for a user who may manage users (the Gate of Identity). The same shell holds them.
    $adminLabels = ['admin.users.index' => __('identity-livewire::admin.nav_users'), 'admin.roles.index' => __('identity-livewire::roles.nav_roles')];
    $admin = \Illuminate\Support\Facades\Gate::allows('identity.manage-roles')
        ? collect($adminLabels)->filter(fn (string $label, string $key): bool => \Illuminate\Support\Facades\Route::has(\Studeo\Identity\Screens::name($key)))
        : collect();
    $user = auth()->user();
    $name = (string) $user?->name;
    $stored = $user?->profile?->avatar;
    $picture = app(\Studeo\Identity\Contracts\AvatarStorage::class)->present(is_string($stored) ? $stored : null);
    $linkClass = 'block rounded-(--studeo-radius-control) px-3 py-3 md:py-2 text-sm text-(color:--studeo-color-text) hover:bg-(color:--studeo-color-accent-subtle) focus-visible:outline-2 focus-visible:outline-(color:--studeo-color-focus-ring)';
    $activeClass = 'bg-(color:--studeo-color-accent-subtle) font-semibold';
@endphp
<div data-identity-signed-in class="group/signed-in min-h-dvh bg-(color:--studeo-color-background) text-(color:--studeo-color-text)">
    <header class="border-b border-(color:--studeo-color-border) bg-(color:--studeo-color-surface)">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3">
            <a data-identity-brand href="{{ url((string) config('fortify.home', '/')) }}" class="text-lg font-semibold text-(color:--studeo-color-text) hover:underline focus-visible:outline-2 focus-visible:outline-(color:--studeo-color-focus-ring)">{{ config('app.name') }}</a>

            {{-- The menu of the avatar: on a phone a sheet the full width under the header with the page below the header blurred (the header stays sharp), from the medium width a small dropdown that ends where the avatar ends. The sheet hangs from the bottom of the button: the gap is the padding of the header. --}}
            <x-studeo::menu trigger-id="account-menu-button" panel-id="account-menu" sheet="phone" :trigger-label="__('identity-livewire::account.menu_button', ['name' => $name])"
                trigger-class="flex size-9 items-center justify-center rounded-(--studeo-radius-pill) border border-(color:--studeo-color-border-strong)"
                panel-class="max-md:mt-3">
                <x-slot:trigger>
                    <x-studeo::avatar :name="$name" :src="$picture->url" :srcset="$picture->srcset" size="sm" decorative />
                </x-slot:trigger>
                <x-slot:heading>{{ $name }}</x-slot:heading>

                @foreach ($items as $key => $label)
                    <x-studeo::menu-item class="md:hidden" :href="\Studeo\Identity\Screens::path($key)" wire:navigate :current="$key === $current">{{ $label }}</x-studeo::menu-item>
                @endforeach
                @foreach ($admin as $key => $label)
                    <x-studeo::menu-item data-identity-admin-link class="md:hidden" :href="\Studeo\Identity\Screens::path($key)" wire:navigate :current="$key === $current">{{ $label }}</x-studeo::menu-item>
                @endforeach
                <x-studeo::menu-separator class="md:hidden" />
                <form method="POST" action="{{ route('logout') }}" class="mt-auto md:mt-0">
                    @csrf
                    <x-studeo::menu-item id="account-signout" type="submit">{{ __('identity-livewire::account.sign_out') }}</x-studeo::menu-item>
                </form>
            </x-studeo::menu>
        </div>
    </header>

    <div data-identity-body class="group-has-[:popover-open]/signed-in:blur-md md:group-has-[:popover-open]/signed-in:blur-none mx-auto flex max-w-7xl flex-col gap-6 px-4 py-6 md:flex-row md:gap-8">
        <nav data-identity-signed-in-nav aria-label="{{ __('identity-livewire::account.menu') }}" class="hidden shrink-0 md:block md:basis-1/4">
            <ul class="flex flex-col gap-1">
                @foreach ($items as $key => $label)
                    <li>
                        <a href="{{ \Studeo\Identity\Screens::path($key) }}" wire:navigate @if ($key === $current) aria-current="page" @endif class="{{ $linkClass }} {{ $key === $current ? $activeClass : '' }}">{{ $label }}</a>
                    </li>
                @endforeach
            </ul>
            @if ($admin->isNotEmpty())
                <p class="mt-4 px-3 py-2 text-xs font-medium uppercase text-(color:--studeo-color-text-muted)">{{ __('identity-livewire::admin.nav_heading') }}</p>
                <ul class="flex flex-col gap-1">
                    @foreach ($admin as $key => $label)
                        <li>
                            <a data-identity-admin-link href="{{ \Studeo\Identity\Screens::path($key) }}" wire:navigate @if ($key === $current) aria-current="page" @endif class="{{ $linkClass }} {{ $key === $current ? $activeClass : '' }}">{{ $label }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </nav>

        <div class="flex min-w-0 flex-1 flex-col gap-6">
            {{ $slot }}
        </div>
    </div>

    {{-- The dialog that asks for the password in place when a sensitive action finds that the confirmation has run out (the script of this package opens it and runs the stopped actions again). It is kept when the user navigates. --}}
    @persist('confirm-dialog')
        <x-studeo::dialog id="identity-confirm-dialog" data-identity-confirm-dialog size="sm" blur="md">
            <x-slot:title>{{ __('identity-livewire::confirm.title') }}</x-slot:title>
            <form id="confirm-dialog-form" method="POST" action="{{ route('password.confirm.store') }}" data-identity-form data-identity-enhance class="flex flex-col gap-4">
                @csrf
                <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::confirm.intro') }}</x-studeo::text>
                <x-studeo::alert variant="danger" tabindex="-1" data-identity-error-summary hidden>
                    <x-slot:title>{{ __('identity-livewire::confirm.error_title') }}</x-slot:title>
                    <ul data-identity-error-list class="list-disc pl-4"></ul>
                </x-studeo::alert>
                <x-studeo::input id="confirm_dialog_password" name="password" type="password" :label="__('identity-livewire::confirm.password')" viewable autocomplete="current-password" required />
                <x-studeo::button id="confirm-dialog-submit" type="submit" variant="primary" class="data-studeo-loading:opacity-70">{{ __('identity-livewire::confirm.submit') }}</x-studeo::button>
            </form>
        </x-studeo::dialog>
    @endpersist

    {{-- The session keeper: the component that renews the session and the dialog that warns an idle user (the script of this package watches the user, see its comment). It is kept when the user navigates, so that there is one of it. --}}
    @persist('session-keeper')
        @php($timing = \Studeo\IdentityLivewire\Livewire\SessionKeeper::timing())
        <div id="identity-session-keeper" data-identity-keeper data-lifetime="{{ $timing['lifetime'] }}" data-warn-before="{{ $timing['warnBefore'] }}" data-interval="{{ $timing['interval'] }}">
            @livewire(\Studeo\IdentityLivewire\Livewire\SessionKeeper::class)
            <x-studeo::dialog id="identity-session-warning" data-identity-session-warning size="sm">
                <x-slot:title>{{ __('identity-livewire::account.keeper_title') }}</x-slot:title>
                <form method="dialog" class="flex flex-col gap-4">
                    <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::account.keeper_text') }}</x-studeo::text>
                    <x-studeo::button id="identity-session-stay" type="submit" variant="primary">{{ __('identity-livewire::account.keeper_stay') }}</x-studeo::button>
                </form>
            </x-studeo::dialog>
        </div>
    @endpersist
</div>
