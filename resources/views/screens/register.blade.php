@php
    $loginRoute = \Studeo\Identity\Screens::name('login');
@endphp
<x-identity-livewire::guest>
    <form id="register-form" method="POST" action="{{ route('register.store') }}" data-identity-form class="flex flex-col gap-6">
        @csrf
        <div class="flex flex-col gap-2">
            <x-studeo::heading level="1" size="lg">{{ __('identity-livewire::register.title') }}</x-studeo::heading>
            <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::register.intro') }}</x-studeo::text>
        </div>

        @if ($errors->any())
            <x-studeo::alert variant="danger" tabindex="-1" data-identity-error-summary>
                <x-slot:title>{{ __('identity-livewire::register.error_title') }}</x-slot:title>
                <ul class="list-disc pl-4">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </x-studeo::alert>
        @endif

        <div class="flex flex-col gap-4">
            <x-studeo::input id="register_name" name="name" type="text" :label="__('identity-livewire::register.name')" :value="old('name')" :error="$errors->first('name')" autocomplete="name" maxlength="255" required :autofocus="! $errors->any()" />

            <div data-identity-live="checkEmail" data-identity-needs="@" data-identity-debounce="600" class="flex flex-col gap-2">
                <x-studeo::input id="register_email" name="email" type="email" :label="__('identity-livewire::register.email')" :value="old('email')" :error="$errors->first('email')" autocomplete="email" inputmode="email" autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="255" required />
                <div aria-live="polite" class="grid min-h-5 text-sm">
                    <p data-identity-state="available" aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-success-text)">{{ __('identity-livewire::register.email_available') }}</p>
                    <p data-identity-state="taken" data-identity-bad aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-danger-text)">{{ __('identity-livewire::register.email_taken') }}</p>
                    <p data-identity-state="invalid_format" data-identity-bad aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-danger-text)">{{ __('identity-livewire::register.email_invalid') }}</p>
                    <p data-identity-state="throttled" data-identity-template="{{ __('identity-livewire::register.email_throttled', ['seconds' => ':seconds']) }}" aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-text-muted)">{{ __('identity-livewire::register.email_throttled', ['seconds' => '60']) }}</p>
                </div>
            </div>

            <x-identity-livewire::password-fields prefix="register" :requirements="$requirements" />
        </div>

        <x-studeo::button id="register-submit" type="submit" variant="primary" size="lg" class="data-studeo-loading:opacity-70">{{ __('identity-livewire::register.submit') }}</x-studeo::button>
    </form>

    @if (Route::has($loginRoute))
        <x-slot:footer>
            <span>{{ __('identity-livewire::register.have_account') }}</span>
            <x-studeo::link :href="route($loginRoute)" wire:navigate>{{ __('identity-livewire::register.sign_in') }}</x-studeo::link>
        </x-slot:footer>
    @endif
</x-identity-livewire::guest>
