@props(['title', 'text' => null])
<section data-identity-section class="flex max-w-2xl flex-col gap-4">
    <div class="flex flex-col gap-2">
        <x-studeo::heading level="2" size="md">{{ $title }}</x-studeo::heading>
        @if ($text)
            <x-studeo::text variant="muted" size="sm">{{ $text }}</x-studeo::text>
        @endif
    </div>
    <x-studeo::card variant="raised">
        {{ $slot }}
    </x-studeo::card>
</section>
