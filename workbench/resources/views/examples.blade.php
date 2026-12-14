<tk:html
    :styles="['/workbench.css']"
    :title="$name"
>
    <main class="space-y-8 p-8">
        @foreach ($examples as $example)
            <section data-example="{{ $example['skipped'] === null ? 'rendered' : 'skipped' }}">
                <h2 class="mb-2 text-xs text-zinc-500">{{ $example['title'] }}</h2>

                @if ($example['skipped'] !== null)
                    <p class="text-xs text-zinc-400">Skipped: {{ $example['skipped'] }}</p>
                @elseif ($example['shell'])
                    <div class="[&_.min-h-dvh]:min-h-full h-80 [transform:translateZ(0)] overflow-y-auto border border-zinc-200 dark:border-white/10">
                        {!! $example['html'] !!}
                    </div>
                @else
                    {!! $example['html'] !!}
                @endif
            </section>
        @endforeach
    </main>
</tk:html>
