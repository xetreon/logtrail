<?php

namespace Xetreon\LaravelLog\Hooks;

use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Throwable;
use Xetreon\LaravelLog\Core\CoreHandler;
use Xetreon\LaravelLog\Reporting\ExceptionReporter;

class QueueHook
{
    public function register(): void
    {
        try {
            Event::listen(JobFailed::class, function (JobFailed $event) {
                try {
                    $extra = [
                        'queue' => [
                            'connection' => $event->connectionName ?? null,
                            'queue' => $event->job?->getQueue(),
                            'name' => $event->job?->resolveName(),
                            'uuid' => method_exists($event->job, 'uuid') ? $event->job->uuid() : null,
                        ],
                    ];

                    app(ExceptionReporter::class)->report($event->exception, $extra);
                } catch (Throwable $inner) {
                    (new CoreHandler())->logFailure($inner);
                }
            });
        } catch (Throwable $e) {
            (new CoreHandler())->logFailure($e);
        }
    }
}
