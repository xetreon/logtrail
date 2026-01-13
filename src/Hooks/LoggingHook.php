<?php

namespace Xetreon\LaravelLog\Hooks;

use Illuminate\Support\Facades\Log;
use Throwable;
use Xetreon\LaravelLog\Core\CoreHandler;
use Xetreon\LaravelLog\Logging\LogtrailLogger;

class LoggingHook
{
    public function __construct()
    {
    }

    public function register(): void
    {
        try {
            Log::extend('logtrail', function ($app, array $config) {
                return $app->make(LogtrailLogger::class)->make($config);
            });
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
        }
    }
}
