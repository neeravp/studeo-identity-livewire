@php
    $loginRoute = \Studeo\Identity\Screens::name('login');
@endphp
<x-identity-livewire::guest>
    <form id="reset-form" method="POST" action="{{ route('password.update') }}" data-identity-form class="flex flex-col gap-6">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="flex flex-col gap-2">
            <x-studeo::heading level="1" size="lg">{{ __('identity-livewire::reset.title') }}</x-studeo::heading>
            <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::reset.intro') }}</x-studeo::text>
        </div>

        @if ($errors->any())
            <x-studeo::alert variant="danger" tabindex="-1" data-identity-error-summary>
                <x-slot:title>{{ __('identity-livewire::reset.error_title') }}</x-slot:title>
                <ul class="list-disc pl-4">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </x-studeo::alert>
        @endif

        <div class="flex flex-col gap-4">
            <x-studeo::input id="reset_email" name="email" type="email" :label="__('identity-livewire::reset.email')" :value="old('email', $email)" autocomplete="username" inputmode="email" autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="255" required />
            <x-identity-livewire::password-fields prefix="reset" :requirements="$requirements" />
        </div>

        <x-studeo::button id="reset-submit" type="submit" variant="primary" size="lg" class="data-studeo-loading:opacity-70">{{ __('identity-livewire::reset.submit') }}</x-studeo::button>
    </form>

    @if (Route::has($loginRoute))
        <x-slot:footer>
            <x-studeo::link :href="route($loginRoute)" wire:navigate>{{ __('identity-livewire::reset.back') }}</x-studeo::link>
        </x-slot:footer>
    @endif
</x-identity-livewire::guest>
