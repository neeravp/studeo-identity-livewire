<div data-identity-guest class="flex min-h-dvh items-center justify-center bg-(color:--studeo-color-background) p-4">
    <div class="flex w-full max-w-md flex-col gap-6">
        <p data-identity-brand class="text-center text-lg font-semibold text-(color:--studeo-color-text)">{{ config('app.name') }}</p>
        <x-studeo::card variant="raised">
            {{ $slot }}
        </x-studeo::card>
        @if (isset($footer) && $footer->isNotEmpty())
            <div data-identity-footer class="flex flex-wrap items-center justify-center gap-2 text-center text-sm text-(color:--studeo-color-text-muted)">
                {{ $footer }}
            </div>
        @endif
    </div>
</div>
