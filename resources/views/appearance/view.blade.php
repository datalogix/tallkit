@props([
    'livewire' => null,
])
<tk:html :appearance="false">
    <div class="grid h-dvh grid-cols-2">
        <div class="dark space-y-4 bg-zinc-900 p-6 text-white/70">
            <tk:heading
                as="h2"
                label="Dark"
            />
            <div>
                {{ $slot }}

                @if ($livewire)
                    @livewire($livewire)
                @endif
            </div>
        </div>
        <div class="space-y-4 bg-white p-6 text-zinc-700">
            <tk:heading
                as="h2"
                label="Light"
            />
            <div>
                {{ $slot }}

                @if ($livewire)
                    @livewire($livewire)
                @endif
            </div>
        </div>
    </div>
</tk:html>
