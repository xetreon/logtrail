<?php

namespace Xetreon\LaravelLog;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;
use Throwable;
use Xetreon\LaravelLog\Core\CoreHandler;
use Xetreon\LaravelLog\Hooks\BladeSourcemapHook;
use Xetreon\LaravelLog\Hooks\LivewireHook;
use Xetreon\LaravelLog\Hooks\LoggingHook;
use Xetreon\LaravelLog\Hooks\QueueHook;
use Xetreon\LaravelLog\Logging\LogtrailLogger;
use Xetreon\LaravelLog\Reporting\ExceptionReporter;

class LogtrailServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/logtrail.php', 'logtrail');

        $this->app->singleton(ExceptionReporter::class, fn ($app) => new ExceptionReporter($app));
        $this->app->singleton(LogtrailLogger::class, fn ($app) => new LogtrailLogger());

        $this->app->singleton(QueueHook::class, fn ($app) => new QueueHook());
        $this->app->singleton(LivewireHook::class, fn ($app) => new LivewireHook($app));
        $this->app->singleton(LoggingHook::class, fn ($app) => new LoggingHook());

        $this->app->singleton(
            BladeSourcemapHook::class,
            fn ($app) => new BladeSourcemapHook($app->make(BladeCompiler::class))
        );
    }

    /**
     * @throws BindingResolutionException
     * @noinspection PhpUndefinedClassInspection
     * @noinspection PhpUndefinedNamespaceInspection
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/logtrail.php' => config_path('logtrail.php'),
        ], 'logtrail-config');

        if (!config('logtrail.enabled', true)) {
            return;
        }

        $this->app->make(LoggingHook::class)->register();
        $this->registerLaravelExceptionHandlerHook();
        $this->app->make(QueueHook::class)->register();

        if (class_exists(\Livewire\Livewire::class)) {
            $this->app->make(LivewireHook::class)->register();
        }

        if (config('logtrail.blade_sourcemap', true)) {
            $this->app->make(BladeSourcemapHook::class)->register();
        }
    }

    protected function registerLaravelExceptionHandlerHook(): void
    {
        $this->app->afterResolving(ExceptionHandler::class, function ($handler) {
            try {
                if (!is_object($handler) || !method_exists($handler, 'reportable')) {
                    return;
                }

                $reporter = $this->app->make(ExceptionReporter::class);

                $handler->reportable(function (Throwable $e) use ($reporter) {
                    try {
                        $reporter->report($e);
                    } catch (Throwable $inner) {
                        (new CoreHandler())->logFailure($inner);
                    }
                });
            } catch (Throwable $e) {
                (new CoreHandler())->logFailure($e);
            }
        });
    }
}
