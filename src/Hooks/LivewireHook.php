<?php

namespace Xetreon\LaravelLog\Hooks;

use Illuminate\Contracts\Foundation\Application;
use Throwable;
use Xetreon\LaravelLog\Core\CoreHandler;
use Xetreon\LaravelLog\Reporting\ExceptionReporter;

class LivewireHook
{
    public function __construct(private readonly Application $app)
    {
    }

    public function register(): void
    {
        try {
            if (!class_exists(\Livewire\Livewire::class)) {
                return;
            }

            \Livewire\Livewire::listen('exception', function ($exception, $component = null) {
                try {
                    if (!$exception instanceof Throwable) {
                        return;
                    }

                    if ($this->app->runningInConsole()) {
                        return;
                    }

                    if (!function_exists('request') || request() === null) {
                        return;
                    }

                    $extra = [];

                    if (is_object($component)) {
                        $name = null;
                        $id = null;

                        if (method_exists($component, 'getName')) {
                            $name = $component->getName();
                        } elseif (property_exists($component, 'name')) {
                            $name = $component->name;
                        } elseif (property_exists($component, 'componentName')) {
                            $name = $component->componentName;
                        }

                        if (method_exists($component, 'getId')) {
                            $id = $component->getId();
                        } elseif (property_exists($component, 'id')) {
                            $id = $component->id;
                        }

                        $extra['livewire'] = array_filter([
                            'component' => $name,
                            'id' => $id,
                        ], fn ($v) => $v !== null);
                    }

                    (new ExceptionReporter($this->app))->report($exception, $extra);
                } catch (Throwable $e) {
                    (new CoreHandler())->logFailure($e);
                }
            });
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
        }
    }
}
