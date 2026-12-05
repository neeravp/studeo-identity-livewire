<x-identity-livewire::guest>
    <div data-identity-suspended class="flex flex-col gap-2">
        <x-studeo::heading level="1" size="lg">{{ $message }}</x-studeo::heading>
        <x-studeo::text variant="muted" size="sm">{{ __('identity-livewire::suspended.text') }}</x-studeo::text>
    </div>

    @if ($loginUrl)
        <x-slot:footer>
            <x-studeo::link href="{{ $loginUrl }}">{{ __('identity-livewire::suspended.sign_in') }}</x-studeo::link>
        </x-slot:footer>
    @endif
</x-identity-livewire::guest>
