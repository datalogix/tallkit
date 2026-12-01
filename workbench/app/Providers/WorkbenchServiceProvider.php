<?php

namespace Workbench\App\Providers;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class WorkbenchServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $views = dirname(__DIR__, 2).'/resources/views';

        $this->loadViewsFrom($views, 'workbench');

        config(['livewire.component_layout' => 'workbench::layouts.app']);

        Livewire::addNamespace('pages', viewPath: $views.'/pages');
    }
}
