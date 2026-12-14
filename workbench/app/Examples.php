<?php

namespace Workbench\App;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use Throwable;

/**
 * The blade examples of a component's doc, rendered still for the visual test: without their `wire:` attributes,
 * since there is no Livewire component behind them.
 */
class Examples
{
    /**
     * What an example cannot have without an app or a Livewire component around it.
     */
    protected const NEEDS_APP = '/\$wire\b|\bApp\\\\|[\'"]action[\'"]\s*=>|\bconfirm="|<tk:html\b|<(?:head|body)\b/';

    /**
     * @return array<int, array{title: string, html: ?string, shell: bool, skipped: ?string}>
     */
    public static function of(string $file): array
    {
        $examples = [];

        foreach (preg_split('/^(?=##+ )/m', (string) file_get_contents($file)) ?: [] as $section) {
            $title = preg_match('/^##+ (.+)$/m', $section, $match) ? trim($match[1]) : 'Intro';

            preg_match_all('/^```blade[ \t]*\n(.*?)^```/ms', $section, $blocks);

            foreach ($blocks[1] as $blade) {
                $examples[] = ['title' => $title, ...static::render($blade)];
            }
        }

        return $examples;
    }

    /**
     * @return array{html: ?string, shell: bool, skipped: ?string}
     */
    protected static function render(string $blade): array
    {
        // A page shell is as tall as the viewport, which the visual test grows to the page's height.
        $shell = preg_match('/\bmin-h-(?:screen|dvh)\b|<tk:layout\b/', $blade) === 1;

        if (preg_match(self::NEEDS_APP, $blade, $match)) {
            return ['html' => null, 'shell' => $shell, 'skipped' => 'uses '.$match[0]];
        }

        try {
            $html = Blade::render((string) preg_replace('/\s+wire:(?!key\b)[\w.:-]+(?:="[^"]*")?/', '', $blade));

            return ['html' => $html, 'shell' => $shell, 'skipped' => null];
        } catch (Throwable $exception) {
            return ['html' => null, 'shell' => $shell, 'skipped' => Str::before($exception->getMessage(), ' (View: ') ?: $exception::class];
        }
    }
}
