<?php

namespace TALLKit;

use Composer\InstalledVersions;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\ComponentAttributeBag;
use Livewire\Livewire;
use TALLKit\Assets\AssetManager;
use TALLKit\Http\Controllers\AssetController;
use TALLKit\Http\Controllers\UploadController;
use TALLKit\Livewire\ComponentMixins;
use TALLKit\Livewire\DateRangeSynth;
use TALLKit\Livewire\NotificationActions;
use TALLKit\Livewire\TagPaths;
use TALLKit\Livewire\ToastRedirects;
use TALLKit\View\BladeDirectives;
use TALLKit\View\Compilers\ComponentTagCompiler;
use TALLKit\View\Compilers\PreviewSourceCompiler;
use TALLKit\View\Compilers\PropsCompiler;
use TALLKit\View\Compilers\ScopeCompiler;
use TALLKit\View\ComponentAttributeBagMixin;

class TALLKitServiceProvider extends ServiceProvider
{
    public function register()
    {
        // In register, not boot: tk: tags must compile before Livewire's wire:key precompiler (added in its boot)
        // reads them, or it puts PHP inside the tag and a literal wire:key breaks it.
        $this->callAfterResolving('blade.compiler', fn (BladeCompiler $blade) => $this->registerTagCompiler($blade));

        $this->app->alias(TALLKit::class, 'tallkit');
        $this->app->singleton(TALLKit::class);

        $this->app->scoped('tallkit.state', fn () => new \ArrayObject);

        AliasLoader::getInstance()->alias('TALLKit', Facades\TALLKit::class);

        $this->mergeConfigFrom(__DIR__.'/../config/tallkit.php', 'tallkit');
    }

    public function boot()
    {
        if ($this->app->make(TALLKit::class)->isLivewireInstalled()) {
            ComponentMixins::register();

            Livewire::propertySynthesizer(DateRangeSynth::class);

            NotificationActions::register();
            ToastRedirects::register();
            TagPaths::register();

            $this->bootLivewireUploads();
        }

        BladeDirectives::register();

        $this->bootBlaze();

        $this->loadJsonTranslationsFrom(__DIR__.'/../lang');

        $this->bootComponentPath();
        $this->bootCompiledViews();
        $this->bootMacros();
        $this->bootRoutes();

        AssetManager::register();

        if ($this->app->runningInConsole()) {
            $this->commands([Console\IconsCommand::class, Console\PruneUploadsCommand::class]);

            $this->optimizes(optimize: 'tallkit:icons', key: 'tallkit-icons');
        }

        $this->publishes([
            __DIR__.'/../config/tallkit.php' => config_path('tallkit.php'),
        ], 'tallkit-config');
    }

    protected function bootComponentPath()
    {
        if (file_exists(resource_path('views/tallkit'))) {
            Blade::anonymousComponentPath(resource_path('views/tallkit'), TALLKit::PREFIX);
        }

        Blade::anonymousComponentPath(__DIR__.'/../resources/views', TALLKit::PREFIX);
    }

    protected function bootBlaze()
    {
        if (! $this->app->bound('blaze') || ! config('tallkit.blaze', true)) {
            return;
        }

        $blaze = $this->app->make('blaze')->optimize()->in(__DIR__.'/../resources/views');

        // The app's overrides too: a view on Blade and its children on Blaze would not see each other's @aware data.
        if (file_exists(resource_path('views/tallkit'))) {
            $blaze->in(resource_path('views/tallkit'));
        }
    }

    protected function registerTagCompiler(BladeCompiler $bladeCompiler)
    {
        // Before Blade stores the @php blocks and compiles the tags, and before Blaze's own hook (added once booted):
        // the source shown by <tk:preview>, then the tags, then @props.
        $bladeCompiler->prepareStringsForCompilationUsing(fn ($value) => PreviewSourceCompiler::compile($value));
        $bladeCompiler->prepareStringsForCompilationUsing(fn ($value) => ComponentTagCompiler::compile($value, $bladeCompiler->getPath()));

        // Once the component tags are compiled, by Blaze or Blade.
        $bladeCompiler->precompiler(fn ($value) => ScopeCompiler::compile($value));

        $packageViews = array_filter([realpath(__DIR__.'/../resources/views'), realpath(resource_path('views/tallkit'))]);

        $bladeCompiler->prepareStringsForCompilationUsing(function ($value) use ($bladeCompiler, $packageViews) {
            $path = realpath((string) $bladeCompiler->getPath());

            foreach ($path ? $packageViews : [] as $directory) {
                if (str_starts_with($path, $directory.DIRECTORY_SEPARATOR)) {
                    // tallkit.defaults keys: button for button/button.blade.php, table.column for table/column/column.blade.php.
                    $parts = explode(DIRECTORY_SEPARATOR, substr($path, strlen($directory) + 1, -strlen('.blade.php')));

                    if (count($parts) > 1 && end($parts) === $parts[count($parts) - 2]) {
                        array_pop($parts);
                    }

                    return PropsCompiler::compile($value, implode('.', $parts));
                }
            }

            return $value;
        });
    }

    protected function bootCompiledViews()
    {
        $path = config('view.compiled');

        if (! is_string($path) || ! is_dir($path) || ! InstalledVersions::isInstalled('datalogix/tallkit')) {
            return;
        }

        // Turning Blaze on or off changes how the package views compile.
        $version = InstalledVersions::getPrettyVersion('datalogix/tallkit').'@'.InstalledVersions::getReference('datalogix/tallkit')
            .($this->app->bound('blaze') && config('tallkit.blaze', true) ? '+blaze' : '');
        // In the compiled path, not storage/: a storage/ shared by containers with their own views would skip a clear.
        // A dotfile, so the glob below and view:clear keep it; without the dot, every boot would clear the views again.
        $stamp = $path.'/.tallkit-version';

        if (@file_get_contents($stamp) === $version || @file_put_contents($stamp, $version) === false) {
            return;
        }

        $files = new Filesystem;

        foreach ($files->glob($path.'/*') as $item) {
            $files->isDirectory($item) ? $files->deleteDirectory($item) : $files->delete($item);
        }
    }

    protected function bootMacros()
    {
        ComponentAttributeBag::mixin(new ComponentAttributeBagMixin);

        $this->app->terminating(fn () => View\ClassCache::persist());
        // A stopping Octane worker writes what the ten-second limit kept back.
        $this->app['events']->listen('Laravel\Octane\Events\WorkerStopping', fn () => View\ClassCache::persist(force: true));
        $this->app['events']->listen(JobProcessing::class, fn ($event) => TALLKit::saveRenderState($event->job));
        $this->app['events']->listen([JobProcessed::class, JobFailed::class, JobExceptionOccurred::class], fn ($event) => TALLKit::restoreRenderState($event->job));
    }

    protected function bootLivewireUploads()
    {
        if (! config('tallkit.upload.livewire_max_size', true) || config('livewire.temporary_file_upload.rules') !== null) {
            return;
        }

        $sizes = config('tallkit.upload.max_size', 20480);
        $largest = max(array_map(intval(...), (array) $sizes) ?: [20480]);

        config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:'.max($largest, 12288)]]);
    }

    protected function bootRoutes()
    {
        $uploads = config('tallkit.upload.enabled', true);

        // Before the cached-routes return: cached routes keep throttle:tallkit.uploads, which throws without it.
        if ($uploads) {
            RateLimiter::for('tallkit.uploads', fn ($request) => Limit::perMinute(60)->by(
                ($id = $request->user(config('tallkit.upload.guard'))?->getAuthIdentifier()) !== null ? 'user:'.$id : 'ip:'.$request->ip()
            ));
        }

        if ($this->app->routesAreCached()) {
            return;
        }

        Route::get('/tallkit/tallkit.js', [AssetController::class, 'script'])->name('tallkit.script');

        if ($uploads) {
            Route::middleware(config('tallkit.upload.middleware', ['web', 'throttle:tallkit.uploads']))
                ->post(config('tallkit.upload.route', '/tallkit/upload'), [UploadController::class, 'store'])
                ->name('tallkit.upload');
        }
    }
}
