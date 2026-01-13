<?php

namespace Xetreon\LaravelLog\Core;

use Illuminate\Support\Facades\Log;
use Throwable;

class CoreHandler
{
    private static bool $guard = false;

    public function logFailure(Throwable $e, array $context = []): void
    {
        if (self::$guard) {
            return;
        }

        self::$guard = true;

        try {
            $channel = config('logtrail.backup_log_channel', 'daily');
            if (!is_string($channel) || $channel === '' || $channel === 'logtrail') {
                $channel = 'daily';
            }

            Log::channel($channel)->error('[xetreon/laravel-log] internal failure', array_merge([
                'exception_class' => $e::class,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ], $context));
        } catch (Throwable) {
        } finally {
            self::$guard = false;
        }
    }
}
