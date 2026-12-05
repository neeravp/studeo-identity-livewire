@props(['prefix', 'requirements', 'model' => false])
@php
    $ruleText = [
        'length' => __('identity-livewire::password.rule_length', ['min' => $requirements[0]['min']]),
        'letters' => __('identity-livewire::password.rule_letters'),
        'numbers' => __('identity-livewire::password.rule_numbers'),
        'symbols' => __('identity-livewire::password.rule_symbols'),
    ];
@endphp
<div data-identity-live="checkPassword" data-identity-debounce="300" class="flex flex-col gap-2">
    @if ($model)
        <x-studeo::input id="{{ $prefix }}_password" wire:model="password" type="password" :label="__('identity-livewire::password.password')" :error="$errors->first('password')" viewable autocomplete="new-password" required />
    @else
        <x-studeo::input id="{{ $prefix }}_password" name="password" type="password" :label="__('identity-livewire::password.password')" viewable autocomplete="new-password" required />
    @endif
    <div class="flex flex-col gap-2 text-sm text-(color:--studeo-color-text-muted)">
        <p>{{ __('identity-livewire::password.password_requirements') }}</p>
        <ul data-identity-requirements class="flex flex-col gap-2">
            @foreach ($requirements as $requirement)
                <li data-identity-rule="{{ $requirement['rule'] }}" data-identity-met-text="{{ __('identity-livewire::password.rule_met') }}" data-identity-unmet-text="{{ __('identity-livewire::password.rule_unmet') }}" class="flex items-center gap-2 data-identity-met:text-(color:--studeo-color-success-text)">
                    <span data-identity-mark aria-hidden="true">○</span>
                    <span>{{ $ruleText[$requirement['rule']] }}</span>
                    <span data-identity-status class="sr-only">{{ __('identity-livewire::password.rule_unmet') }}</span>
                </li>
            @endforeach
        </ul>
    </div>
    <div aria-live="polite" class="grid min-h-5 text-sm">
        <p data-identity-state="ok" aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-success-text)">{{ __('identity-livewire::password.password_ok') }}</p>
    </div>
</div>

<div data-identity-live="match" data-identity-same-as="{{ $prefix }}_password" data-identity-debounce="300" class="flex flex-col gap-2">
    @if ($model)
        <x-studeo::input id="{{ $prefix }}_password_confirmation" wire:model="password_confirmation" type="password" :label="__('identity-livewire::password.password_confirmation')" viewable autocomplete="new-password" required />
    @else
        <x-studeo::input id="{{ $prefix }}_password_confirmation" name="password_confirmation" type="password" :label="__('identity-livewire::password.password_confirmation')" viewable autocomplete="new-password" required />
    @endif
    <div aria-live="polite" class="grid min-h-5 text-sm">
        <p data-identity-state="match" aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-success-text)">{{ __('identity-livewire::password.password_match') }}</p>
        <p data-identity-state="mismatch" data-identity-bad aria-hidden="true" class="col-start-1 row-start-1 aria-hidden:invisible text-(color:--studeo-color-danger-text)">{{ __('identity-livewire::password.password_mismatch') }}</p>
    </div>
</div>
